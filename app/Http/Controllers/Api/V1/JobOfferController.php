<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Repositories\JobOfferRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobOfferController extends Controller
{
    public function __construct(private readonly JobOfferRepository $repository) {}

    public function index(Request $request): JsonResponse
    {
        $jobs = $this->repository->paginate($request->only(['query', 'city', 'contract_type', 'remote', 'skills']));
        return response()->json($jobs);
    }

    public function show(JobOffer $jobOffer): JsonResponse
    {
        $this->authorize('view', $jobOffer);
        $jobOffer->loadMissing(['company', 'skills', 'category']);
        return response()->json($jobOffer);
    }
}
