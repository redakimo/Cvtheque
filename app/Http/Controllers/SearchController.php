<?php

namespace App\Http\Controllers;

use App\Repositories\CandidateRepository;
use App\Repositories\JobOfferRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private readonly JobOfferRepository $jobRepository,
        private readonly CandidateRepository $candidateRepository,
    ) {}

    public function index(Request $request): View
    {
        $type = $request->input('type', 'jobs');
        $filters = $request->only(['query', 'city', 'contract_type', 'remote', 'skills', 'availability', 'salary_min']);

        $data = null;
        $unavailable = false;

        // Elasticsearch indisponible : page sans résultats plutôt qu'une erreur 500
        try {
            if ($type === 'jobs') {
                $data = $this->jobRepository->search($filters);
            } elseif ($type === 'candidates' && auth()->user()?->isRecruiter()) {
                $data = $this->candidateRepository->search($filters);
            }
        } catch (\Throwable $e) {
            Log::error('Recherche Elasticsearch impossible : '.$e->getMessage());
            $unavailable = true;
        }

        $results = $data['hits'] ?? [];
        $total = $data['total'] ?? 0;

        return view('search.index', compact('results', 'total', 'type', 'filters', 'unavailable'));
    }
}
