<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Services\ElasticsearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobOfferController extends Controller
{
    public function __construct(private readonly ElasticsearchService $elasticsearch) {}

    public function index(Request $request): View
    {
        $jobs = JobOffer::with(['company', 'recruiter.user'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);
        return view('admin.jobs.index', compact('jobs'));
    }

    public function validate(JobOffer $jobOffer): RedirectResponse
    {
        $jobOffer->update(['status' => 'published', 'published_at' => now()]);
        $this->elasticsearch->indexJob($jobOffer);
        return back()->with('success', 'Offre validée et publiée.');
    }
}
