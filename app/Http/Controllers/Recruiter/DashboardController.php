<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $recruiter = auth()->user()->recruiter->load('company');

        $stats = [
            'active_jobs' => $recruiter->jobOffers()->where('status', 'published')->count(),
            'total_applications' => $recruiter->applications()->count(),
            'new_applications' => $recruiter->applications()->where('applications.status', 'received')->count(),
            'interviews_scheduled' => $recruiter->applications()->where('applications.status', 'interview_scheduled')->count(),
            'saved_candidates' => $recruiter->savedCandidates()->count(),
        ];

        $recentApplications = $recruiter->applications()
            ->with(['candidate.user', 'jobOffer'])
            ->where('applications.status', 'received')
            ->latest('applications.created_at')
            ->take(10)
            ->get();

        $recentJobs = $recruiter->jobOffers()
            ->with(['applications'])
            ->latest()
            ->take(5)
            ->get();

        $avgProcessingTime = $this->computeAvgProcessingTime($recruiter);

        return view('recruiter.dashboard', compact(
            'recruiter', 'stats', 'recentApplications', 'recentJobs', 'avgProcessingTime'
        ));
    }

    private function computeAvgProcessingTime($recruiter): ?float
    {
        $processed = $recruiter->applications()
            ->whereNotNull('status_changed_at')
            ->whereIn('applications.status', ['retained', 'rejected'])
            ->get();

        if ($processed->isEmpty()) return null;

        $totalDays = $processed->sum(fn ($app) =>
            $app->created_at->diffInDays($app->status_changed_at)
        );

        return round($totalDays / $processed->count(), 1);
    }
}
