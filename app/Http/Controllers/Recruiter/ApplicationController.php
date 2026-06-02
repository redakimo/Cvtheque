<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Interview;
use App\Notifications\ApplicationStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $recruiter = auth()->user()->recruiter;

        $applications = Application::with(['candidate.user', 'jobOffer', 'interviews'])
            ->whereHas('jobOffer', fn ($q) => $q->where('recruiter_id', $recruiter->id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->job_id, fn ($q) => $q->where('job_offer_id', $request->job_id))
            ->latest()
            ->paginate(20);

        $jobOffers = $recruiter->jobOffers()->select('id', 'title')->get();

        return view('recruiter.applications.index', compact('applications', 'jobOffers'));
    }

    public function show(Application $application): View
    {
        $this->authorizeApplicationAccess($application);

        $application->loadMissing([
            'candidate.user', 'candidate.skills', 'candidate.experiences',
            'candidate.educations', 'candidate.languages',
            'jobOffer', 'notes.user', 'statusHistory.user', 'interviews',
        ]);

        if (!$application->viewed_at) {
            $application->update(['viewed_at' => now()]);
        }

        return view('recruiter.applications.show', compact('application'));
    }

    public function updateStatus(Request $request, Application $application): RedirectResponse
    {
        $this->authorizeApplicationAccess($application);

        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Application::STATUSES)),
            'comment' => 'nullable|string|max:500',
        ]);

        $application->updateStatus($request->status, $request->comment, auth()->id());

        // Notify candidate
        $application->candidate->user->notify(new ApplicationStatusChanged($application));

        return back()->with('success', __('applications.status_updated'));
    }

    public function addNote(Request $request, Application $application): RedirectResponse
    {
        $this->authorizeApplicationAccess($application);

        $request->validate(['content' => 'required|string|max:2000']);

        $application->notes()->create([
            'user_id' => auth()->id(),
            'content' => $request->content,
            'is_internal' => true,
        ]);

        return back()->with('success', __('applications.note_added'));
    }

    public function scheduleInterview(Request $request, Application $application): RedirectResponse
    {
        $this->authorizeApplicationAccess($application);

        $request->validate([
            'type' => 'required|in:phone,video,on_site,technical',
            'scheduled_at' => 'required|date|after:now',
            'duration_minutes' => 'required|integer|min:15|max:480',
            'location' => 'nullable|string',
            'video_link' => 'nullable|url',
            'notes' => 'nullable|string',
        ]);

        Interview::create(array_merge(
            $request->validated(),
            ['application_id' => $application->id, 'recruiter_id' => auth()->user()->recruiter->id]
        ));

        $application->updateStatus('interview_scheduled', null, auth()->id());

        return back()->with('success', __('applications.interview_scheduled'));
    }

    private function authorizeApplicationAccess(Application $application): void
    {
        $recruiter = auth()->user()->recruiter;
        abort_unless(
            $application->jobOffer->recruiter_id === $recruiter->id,
            403
        );
    }
}
