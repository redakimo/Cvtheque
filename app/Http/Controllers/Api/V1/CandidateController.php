<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CandidateController extends Controller
{
    public function profile(): JsonResponse
    {
        $candidate = auth()->user()->candidate->load([
            'user', 'skills', 'experiences', 'educations', 'languages', 'certifications',
        ]);
        return response()->json($candidate);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $candidate = auth()->user()->candidate;
        $candidate->update($request->only([
            'headline', 'summary', 'city', 'availability', 'contract_type',
            'salary_min', 'salary_max', 'privacy_level', 'remote_work',
        ]));
        return response()->json($candidate->fresh());
    }
}
