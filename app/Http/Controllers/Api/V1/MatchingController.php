<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Services\MatchingService;
use Illuminate\Http\JsonResponse;

class MatchingController extends Controller
{
    public function __construct(private readonly MatchingService $service) {}

    public function recommendations(): JsonResponse
    {
        $candidate = auth()->user()->candidate->load(['skills', 'experiences', 'languages']);
        $recommendations = $this->service->getTopJobsForCandidate($candidate, 10);
        return response()->json($recommendations);
    }

    public function scoreForJob(JobOffer $jobOffer): JsonResponse
    {
        $candidate = auth()->user()->candidate->load(['skills', 'experiences', 'languages']);
        $result = $this->service->computeScore($candidate, $jobOffer->load('skills'));
        return response()->json($result);
    }
}
