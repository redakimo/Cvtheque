<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobOffer;
use App\Notifications\NewApplicationReceived;
use App\Services\MatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService) {}

    public function index(): View
    {
        $applications = auth()->user()->candidate
            ->applications()
            ->with(['jobOffer.company', 'interviews'])
            ->latest()
            ->paginate(15);

        return view('candidate.applications.index', compact('applications'));
    }

    public function show(Application $application): View
    {
        $this->authorizeOwnership($application);
        $application->loadMissing(['jobOffer.company', 'statusHistory', 'interviews']);
        return view('candidate.applications.show', compact('application'));
    }

    public function apply(Request $request, JobOffer $jobOffer): RedirectResponse
    {
        $request->validate([
            'cover_letter' => 'nullable|string|max:5000',
            'cv_id' => 'nullable|exists:cvs,id',
        ]);

        $candidate = auth()->user()->candidate;

        if (!$jobOffer->isPublished()) {
            return back()->with('error', __('applications.job_not_available'));
        }

        if ($candidate->applications()->where('job_offer_id', $jobOffer->id)->exists()) {
            return back()->with('error', __('applications.already_applied'));
        }

        // Compute matching score
        $matchResult = $this->matchingService->computeScore(
            $candidate->load(['skills', 'experiences', 'languages']),
            $jobOffer->load(['skills'])
        );

        $application = Application::create([
            'candidate_id' => $candidate->id,
            'job_offer_id' => $jobOffer->id,
            'cv_id' => $request->cv_id ?? $candidate->primaryCv?->id,
            'cover_letter' => $request->cover_letter,
            'status' => 'received',
            'matching_score' => $matchResult['score'],
            'matching_details' => $matchResult['details'],
            'status_changed_at' => now(),
        ]);

        $jobOffer->increment('applications_count');

        // Notify recruiter
        $jobOffer->recruiter->user->notify(new NewApplicationReceived($application));

        return redirect()->route('candidate.applications.show', $application)
            ->with('success', __('applications.applied_success'));
    }

    public function withdraw(Application $application): RedirectResponse
    {
        $this->authorizeOwnership($application);

        if (!in_array($application->status, ['received', 'pre_selected'])) {
            return back()->with('error', __('applications.cannot_withdraw'));
        }

        $application->updateStatus('withdrawn', 'Retirée par le candidat', auth()->id());
        return redirect()->route('candidate.applications.index')
            ->with('success', __('applications.withdrawn'));
    }

    private function authorizeOwnership(Application $application): void
    {
        abort_unless(
            $application->candidate_id === auth()->user()->candidate?->id,
            403
        );
    }
}
