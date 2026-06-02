<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SavedJobController extends Controller
{
    public function index(): View
    {
        $savedJobs = auth()->user()->candidate->savedJobs()->with(['company', 'skills'])->paginate(15);
        return view('candidate.saved-jobs', compact('savedJobs'));
    }

    public function toggle(JobOffer $jobOffer): RedirectResponse|JsonResponse
    {
        $candidate = auth()->user()->candidate;
        $existing = $candidate->savedJobs()->where('job_offer_id', $jobOffer->id)->exists();

        if ($existing) {
            $candidate->savedJobs()->detach($jobOffer->id);
            $saved = false;
        } else {
            $candidate->savedJobs()->attach($jobOffer->id);
            $saved = true;
        }

        if (request()->expectsJson()) {
            return response()->json(['saved' => $saved]);
        }

        return back()->with('success', $saved ? 'Offre sauvegardée.' : 'Offre retirée des favoris.');
    }
}
