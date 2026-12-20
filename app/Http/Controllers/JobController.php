<?php

namespace App\Http\Controllers;

use App\Models\JobCategory;
use App\Models\JobOffer;
use App\Repositories\JobOfferRepository;
use App\Services\MatchingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobController extends Controller
{
    public function __construct(private readonly JobOfferRepository $repository) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['query', 'city', 'contract_type', 'remote', 'skills', 'salary_min', 'category']);

        $jobs = $this->repository->paginate($filters, 20);
        $categories = JobCategory::where('active', true)->withCount('jobOffers')->orderByDesc('job_offers_count')->take(15)->get();

        $cities = JobOffer::published()->whereNotNull('city')->distinct()->pluck('city')->sort()->values();

        return view('jobs.index', compact('jobs', 'filters', 'categories', 'cities'));
    }

    public function show(JobOffer $jobOffer, MatchingService $matching): View
    {
        $this->authorize('view', $jobOffer);

        $jobOffer->increment('views');
        $jobOffer->loadMissing(['company', 'skills', 'category', 'recruiter.user']);

        $similarJobs = JobOffer::published()
            ->where('id', '!=', $jobOffer->id)
            ->where('job_category_id', $jobOffer->job_category_id)
            ->with(['company'])
            ->limit(4)
            ->get();

        $hasApplied = auth()->check() && auth()->user()->isCandidate()
            ? $jobOffer->applications()->where('candidate_id', auth()->user()->candidate?->id)->exists()
            : false;

        $isSaved = auth()->check() && auth()->user()->isCandidate()
            ? auth()->user()->candidate?->savedJobs()->where('job_offer_id', $jobOffer->id)->exists()
            : false;

        // Compatibilité expliquée au candidat connecté (calculée à la volée, non enregistrée)
        $candidate = auth()->user()?->isCandidate() ? auth()->user()->candidate : null;
        $match = $candidate ? $matching->computeScore($candidate, $jobOffer) : null;

        return view('jobs.show', compact('jobOffer', 'similarJobs', 'hasApplied', 'isSaved', 'match'));
    }
}
