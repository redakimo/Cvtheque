<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Services\MatchingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService) {}

    public function index(): View
    {
        $user = auth()->user();
        $candidate = $user->candidate->load(['applications', 'cvs', 'skills']);

        $stats = [
            'cv_views' => $candidate->cv_views,
            'profile_views' => $candidate->profile_views,
            'total_applications' => $candidate->applications()->count(),
            'pending_applications' => $candidate->applications()->whereIn('status', ['received', 'pre_selected'])->count(),
            'interviews' => $candidate->applications()->where('status', 'interview_scheduled')->count(),
            'profile_completion' => $candidate->profile_completion,
        ];

        $recentApplications = $candidate->applications()
            ->with(['jobOffer.company'])
            ->latest()
            ->take(5)
            ->get();

        $recommendedJobs = $this->matchingService->getTopJobsForCandidate($candidate, 6);

        return view('candidate.dashboard', compact('candidate', 'stats', 'recentApplications', 'recommendedJobs'));
    }
}
