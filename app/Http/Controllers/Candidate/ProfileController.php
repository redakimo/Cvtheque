<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\UpdateProfileRequest;
use App\Services\CandidateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly CandidateService $candidateService) {}

    public function show(): View
    {
        $candidate = auth()->user()->candidate->load([
            'educations', 'experiences', 'skills', 'languages',
            'certifications', 'projects', 'documents', 'cvs',
        ]);
        return view('candidate.profile.show', compact('candidate'));
    }

    public function edit(): View
    {
        $candidate = auth()->user()->candidate->load([
            'educations', 'experiences', 'skills', 'languages',
            'certifications', 'projects',
        ]);
        // Suggestions pour la saisie des compétences (noms canoniques)
        $skillSuggestions = \App\Models\Skill::orderBy('name')->limit(500)->pluck('name');

        return view('candidate.profile.edit', compact('candidate', 'skillSuggestions'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $candidate = auth()->user()->candidate;
        $this->candidateService->updateProfile($candidate, $request->validated());

        return back()->with('success', __('profile.updated'));
    }

    public function uploadPhoto(\Illuminate\Http\Request $request): RedirectResponse
    {
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $candidate = auth()->user()->candidate;
        $this->candidateService->uploadPhoto($candidate, $request->file('photo'));

        return back()->with('success', __('profile.photo_updated'));
    }
}
