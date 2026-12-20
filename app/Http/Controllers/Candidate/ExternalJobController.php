<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Services\ExternalJobs\ExternalJobService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExternalJobController extends Controller
{
    public function __construct(private readonly ExternalJobService $service) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:100',
            'lieu' => 'nullable|string|max:100',
        ]);

        $candidate = auth()->user()->candidate->load('skills');

        // Sans recherche explicite, aucun appel aux API : on affiche les offres déjà importées
        $searched = $request->has('q');
        $keywords = $searched ? ($validated['q'] ?? null) : null;
        $location = $searched ? ($validated['lieu'] ?? null) : null;

        ['jobs' => $jobs, 'errors' => $sourceErrors] = $this->service->search($keywords, $location);

        $names = $this->service->skillNames($jobs->items());
        $comparisons = [];
        foreach ($jobs as $job) {
            $comparisons[$job->id] = $this->service->compareSkills($job, $candidate, $names);
        }

        return view('candidate.external-jobs.index', [
            'jobs' => $jobs,
            'comparisons' => $comparisons,
            'sourceErrors' => $sourceErrors,
            'searched' => $searched,
            'keywords' => $searched ? $keywords : $candidate->headline,
            'location' => $searched ? $location : $candidate->city,
            'sources' => $this->service->enabledSources(),
        ]);
    }
}
