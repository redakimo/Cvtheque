<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Services\CandidateService;
use App\Services\CVParserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CvController extends Controller
{
    public function __construct(
        private readonly CandidateService $candidateService,
        private readonly CVParserService $cvParser,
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

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'cv_file' => 'required|file|mimes:pdf,doc,docx|max:10240',
        ]);

        try {
            $parsed = $this->cvParser->parse($request->file('cv_file'));
            session(['parsed_cv' => $parsed]);
            return redirect()->route('candidate.cv.import.review')
                ->with('success', __('cv.parsed_success'));
        } catch (\Exception $e) {
            return back()->with('error', __('cv.parse_failed'));
        }
    }

    public function importReview(): View
    {
        $parsed = session('parsed_cv', []);
        return view('candidate.cv.import-review', compact('parsed'));
    }

    public function importConfirm(Request $request): RedirectResponse
    {
        $parsed = session('parsed_cv');
        if (empty($parsed)) {
            return redirect()->route('candidate.cv.import')
                ->with('error', __('cv.parse_failed'));
        }

        // Le candidat choisit, par index, les éléments extraits à conserver.
        // Les valeurs viennent de la session, pas du formulaire.
        $data = $request->validate([
            'skills' => 'array',
            'skills.*' => 'integer|min:0',
            'languages' => 'array',
            'languages.*' => 'integer|min:0',
            'educations' => 'array',
            'educations.*' => 'integer|min:0',
        ]);

        $pick = fn (string $key) => array_values(array_intersect_key(
            $parsed[$key] ?? [],
            array_flip($data[$key] ?? [])
        ));

        $candidate = auth()->user()->candidate;

        DB::transaction(function () use ($candidate, $pick) {
            $skills = array_map(fn ($name) => ['name' => $name], $pick('skills'));
            if ($skills) {
                // Ajout sans supprimer les compétences déjà présentes dans le profil
                $this->candidateService->syncSkills($candidate, $skills, detach: false);
            }

            foreach ($pick('languages') as $lang) {
                $candidate->languages()->firstOrCreate(
                    ['name' => $lang['name']],
                    ['level' => $lang['level'] ?? 'b2']
                );
            }

            foreach ($pick('educations') as $edu) {
                $candidate->educations()->firstOrCreate(
                    ['school' => $edu['school'], 'start_year' => $edu['start_year']],
                    ['end_year' => $edu['end_year'] ?? null]
                );
            }
        });

        session()->forget('parsed_cv');
        return redirect()->route('candidate.profile.edit')
            ->with('success', __('cv.imported'));
    }
}
