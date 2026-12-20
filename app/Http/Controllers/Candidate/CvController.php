<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Services\CandidateService;
use App\Jobs\ParseCvImport;
use App\Models\CvImport;
use App\Services\AiCvExtractor;
use App\Services\CVParserService;
use App\Services\CvExtraction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CvController extends Controller
{
    public function __construct(
        private readonly CandidateService $candidateService,
    ) {}

    public function index(): View
    {
        $candidate = auth()->user()->candidate;
        $cvs = $candidate->cvs()->latest()->get();
        return view('candidate.cv.index', compact('cvs', 'candidate'));
    }

    public function generate(Request $request): RedirectResponse
    {
        $request->validate([
            'template' => 'required|in:modern,classic,professional',
            'language' => 'required|in:fr,en,ar',
        ]);

        $candidate = auth()->user()->candidate->load([
            'user', 'educations', 'experiences', 'skills',
            'languages', 'certifications', 'projects',
        ]);

        $cv = $this->candidateService->generateCv(
            $candidate,
            $request->template,
            $request->language
        );

        return redirect()->route('candidate.cv.download', $cv)
            ->with('success', __('cv.generated'));
    }

    public function download(\App\Models\Cv $cv)
    {
        $this->authorize('view', $cv);

        $cv->increment('downloads');

        return \Storage::disk('minio')->download($cv->file_path, "{$cv->title}.pdf");
    }

    public function importForm(): View
    {
        return view('candidate.cv.import', [
            'aiAvailable' => app(AiCvExtractor::class)->isAvailable(),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'cv_file' => 'required|file|max:10240',
            'ai_consent' => 'nullable|boolean',
        ]);

        // Type déterminé d'après le contenu réel : les anciens .doc (binaires) ne sont pas lisibles
        $file = $request->file('cv_file');
        $mime = CVParserService::detectMimeType($file->getRealPath());
        if ($mime === null) {
            return back()->withErrors(['cv_file' => __('cv.unsupported_format')]);
        }

        $candidate = auth()->user()->candidate;
        $path = Storage::disk('minio')->putFile("cv-imports/{$candidate->id}", $file);
        if ($path === false) {
            return back()->with('error', __('cv.parse_failed'));
        }

        $import = $candidate->cvImports()->create([
            'status' => 'pending',
            'ai_consent' => $request->boolean('ai_consent'),
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mime,
            'file_path' => $path,
        ]);

        ParseCvImport::dispatch($import);

        return redirect()->route('candidate.cv.import.review', $import);
    }

    public function importReview(CvImport $cvImport): View
    {
        $this->ensureOwnImport($cvImport);

        return view('candidate.cv.import-review', [
            'import' => $cvImport,
            'parsed' => $cvImport->result ?? [],
            'languageLevels' => CvExtraction::LANGUAGE_LEVELS,
        ]);
    }

    public function importConfirm(Request $request, CvImport $cvImport): RedirectResponse
    {
        $this->ensureOwnImport($cvImport);
        abort_unless($cvImport->status === 'done', 409);

        $parsed = $cvImport->result ?? [];

        // Le formulaire ne transmet que des choix (index) et les champs corrigés
        // par le candidat ; le contenu vient de l'import enregistré.
        $data = $request->validate([
            'skills' => 'array',
            'skills.*' => 'integer|min:0',
            'educations' => 'array',
            'educations.*' => 'integer|min:0',
            'languages' => 'array',
            'languages.*.selected' => 'nullable|boolean',
            'languages.*.level' => 'nullable|in:'.implode(',', CvExtraction::LANGUAGE_LEVELS),
            'experiences' => 'array',
            'experiences.*.selected' => 'nullable|boolean',
            'experiences.*.start_date' => 'nullable|date_format:Y-m',
            'experiences.*.end_date' => 'nullable|date_format:Y-m',
            'experiences.*.current' => 'nullable|boolean',
            'apply_headline' => 'nullable|boolean',
            'apply_summary' => 'nullable|boolean',
        ]);

        $picked = fn (string $key) => array_values(array_intersect_key(
            $parsed[$key] ?? [],
            array_flip($data[$key] ?? [])
        ));

        $errors = [];
        $languages = [];
        foreach ($data['languages'] ?? [] as $i => $choice) {
            if (empty($choice['selected']) || ! isset($parsed['languages'][$i])) {
                continue;
            }
            if (empty($choice['level'])) {
                $errors["languages.{$i}.level"] = __('cv.language_level_required', ['language' => $parsed['languages'][$i]['name']]);
                continue;
            }
            $languages[] = ['name' => $parsed['languages'][$i]['name'], 'level' => $choice['level']];
        }

        $experiences = [];
        foreach ($data['experiences'] ?? [] as $i => $choice) {
            if (empty($choice['selected']) || ! isset($parsed['experiences'][$i])) {
                continue;
            }
            $exp = $parsed['experiences'][$i];
            if (empty($choice['start_date'])) {
                $errors["experiences.{$i}.start_date"] = __('cv.experience_start_required', ['position' => $exp['position']]);
                continue;
            }
            $current = ! empty($choice['current']);
            $start = $choice['start_date'].'-01';
            $end = $current || empty($choice['end_date']) ? null : $choice['end_date'].'-01';
            if ($end !== null && $end < $start) {
                $errors["experiences.{$i}.end_date"] = __('cv.experience_dates_invalid', ['position' => $exp['position']]);
                continue;
            }
            $experiences[] = [
                'company_name' => $exp['company_name'],
                'position' => $exp['position'],
                'location' => $exp['location'] ?? null,
                'description' => $exp['description'] ?? null,
                'start_date' => $start,
                'end_date' => $end,
                'current' => $current,
            ];
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $candidate = auth()->user()->candidate;

        DB::transaction(function () use ($candidate, $picked, $languages, $experiences, $parsed, $request) {
            $skills = array_map(fn ($skill) => [
                'name' => $skill['name'],
                'level' => $skill['level'] ?? null ?: 'intermediate',
            ], $picked('skills'));
            if ($skills) {
                // Ajout sans supprimer les compétences déjà présentes dans le profil
                $this->candidateService->syncSkills($candidate, $skills, detach: false);
            }

            foreach ($languages as $lang) {
                $candidate->languages()->updateOrCreate(['name' => $lang['name']], ['level' => $lang['level']]);
            }

            foreach ($picked('educations') as $edu) {
                $candidate->educations()->firstOrCreate(
                    ['school' => $edu['school'], 'start_year' => $edu['start_year']],
                    [
                        'end_year' => $edu['end_year'] ?? null,
                        'degree' => $edu['degree'] ?? null,
                        'field_of_study' => $edu['field_of_study'] ?? null,
                    ]
                );
            }

            foreach ($experiences as $exp) {
                $candidate->experiences()->firstOrCreate(
                    ['company_name' => $exp['company_name'], 'position' => $exp['position'], 'start_date' => $exp['start_date']],
                    $exp
                );
            }

            $profile = [];
            if ($request->boolean('apply_headline') && ! empty($parsed['headline'])) {
                $profile['headline'] = $parsed['headline'];
            }
            if ($request->boolean('apply_summary') && ! empty($parsed['summary'])) {
                $profile['summary'] = $parsed['summary'];
            }
            if ($profile) {
                $candidate->update($profile);
            }
        });

        // Données temporaires : supprimées dès la confirmation
        $cvImport->delete();

        return redirect()->route('candidate.profile.edit')
            ->with('success', __('cv.imported'));
    }

    private function ensureOwnImport(CvImport $cvImport): void
    {
        // 404 plutôt que 403 : ne pas révéler l'existence de l'import d'un autre candidat
        abort_unless($cvImport->candidate_id === auth()->user()->candidate?->id, 404);
    }
}
