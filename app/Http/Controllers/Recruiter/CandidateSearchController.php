<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Repositories\CandidateRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CandidateSearchController extends Controller
{
    public function __construct(private readonly CandidateRepository $repository) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['query', 'skills', 'city', 'availability', 'contract_type', 'remote']);
        $candidates = $this->repository->paginate($filters, 20);
        return view('recruiter.candidates.index', compact('candidates', 'filters'));
    }

    public function show(Candidate $candidate): View
    {
        $this->authorize('view', $candidate);
        $candidate->load(['user', 'skills', 'experiences', 'educations', 'languages', 'certifications', 'projects', 'cvs']);
        $candidate->increment('profile_views');
        return view('recruiter.candidates.show', compact('candidate'));
    }

    public function save(Request $request, Candidate $candidate): RedirectResponse
    {
        $recruiter = auth()->user()->recruiter;
        $exists = $recruiter->savedCandidates()->where('candidate_id', $candidate->id)->exists();

        if ($exists) {
            $recruiter->savedCandidates()->detach($candidate->id);
            return back()->with('success', 'Candidat retiré des favoris.');
        }

        $recruiter->savedCandidates()->attach($candidate->id, ['notes' => $request->notes]);
        return back()->with('success', 'Candidat sauvegardé.');
    }
}
