<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Repositories\CandidateRepository;
use App\Repositories\JobOfferRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private readonly JobOfferRepository $jobRepo,
        private readonly CandidateRepository $candidateRepo,
    ) {}

    public function jobs(Request $request): JsonResponse
    {
        return response()->json($this->jobRepo->search($request->all()));
    }

    public function candidates(Request $request): JsonResponse
    {
        return response()->json($this->candidateRepo->search($request->all()));
    }
}
