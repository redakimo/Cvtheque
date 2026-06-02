<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Services\MatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService) {}

    public function index(): JsonResponse
    {
        $applications = auth()->user()->candidate->applications()
            ->with(['jobOffer.company'])
            ->latest()
            ->paginate(15);
        return response()->json($applications);
    }

    public function apply(Request $request, JobOffer $jobOffer): JsonResponse
    {
        $candidate = auth()->user()->candidate;

        if ($candidate->applications()->where('job_offer_id', $jobOffer->id)->exists()) {
            return response()->json(['message' => 'Vous avez déjà postulé.'], 422);
        }

        $matchResult = $this->matchingService->computeScore(
            $candidate->load(['skills', 'experiences']),
            $jobOffer->load('skills')
        );

        $application = $candidate->applications()->create([
            'job_offer_id' => $jobOffer->id,
            'cover_letter' => $request->cover_letter,
            'status' => 'received',
            'matching_score' => $matchResult['score'],
            'matching_details' => $matchResult['details'],
        ]);

        return response()->json($application, 201);
    }
}
