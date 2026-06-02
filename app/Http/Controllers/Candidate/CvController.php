<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Services\CandidateService;
use App\Services\CVParserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $candidate = auth()->user()->candidate;
        $data = $request->validated();

        if (!empty($data['skills'])) {
            $this->candidateService->syncSkills($candidate, $data['skills']);
        }

        if (!empty($data['educations'])) {
            foreach ($data['educations'] as $edu) {
                $candidate->educations()->create($edu);
            }
        }

        session()->forget('parsed_cv');
        return redirect()->route('candidate.profile.edit')
            ->with('success', __('cv.imported'));
    }
}
