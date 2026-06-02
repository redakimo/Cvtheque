<?php

namespace App\Http\Controllers;

use App\Repositories\CandidateRepository;
use App\Repositories\JobOfferRepository;
use Illuminate\Http\Request;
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

        $results = [];
        $total = 0;

        if ($type === 'jobs') {
            $data = $this->jobRepository->search($filters);
            $results = $data['hits'];
            $total = $data['total'];
        } elseif ($type === 'candidates' && auth()->user()?->isRecruiter()) {
            $data = $this->candidateRepository->search($filters);
            $results = $data['hits'];
            $total = $data['total'];
        }

        return view('search.index', compact('results', 'total', 'type', 'filters'));
    }
}
