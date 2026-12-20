<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recruiter\CreateJobOfferRequest;
use App\Http\Requests\Recruiter\UpdateJobOfferRequest;
use App\Models\JobCategory;
use App\Models\JobOffer;
use App\Models\Skill;
use App\Repositories\JobOfferRepository;
use App\Services\ElasticsearchService;
use App\Services\MatchingService;
use App\Support\SkillCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobOfferController extends Controller
{
    public function __construct(
        private readonly JobOfferRepository $repository,
        private readonly ElasticsearchService $elasticsearch,
        private readonly MatchingService $matchingService,
    ) {}

    public function index(Request $request): View
    {
        $recruiter = auth()->user()->recruiter;
        $jobs = $this->repository->getForRecruiter($recruiter->id, $request->only('status'));
        return view('recruiter.jobs.index', compact('jobs'));
    }

    public function create(): View
    {
        $categories = JobCategory::where('active', true)->orderBy('name')->get();
        $skills = Skill::orderBy('name')->pluck('name', 'id');
        return view('recruiter.jobs.create', compact('categories', 'skills'));
    }

    public function store(CreateJobOfferRequest $request): RedirectResponse
    {
        $recruiter = auth()->user()->recruiter;
        $data = $request->validated();
        $data['recruiter_id'] = $recruiter->id;
        $data['company_id'] = $recruiter->company_id;

        $job = $this->repository->create($data);

        if (!empty($data['skills'])) {
            $skillsSync = [];
            foreach ($data['skills'] as $skillData) {
                $skill = SkillCatalog::resolve($skillData['name']);
                $skillsSync[$skill->id] = ['required' => $skillData['required'] ?? true];
            }
            $job->skills()->sync($skillsSync);
        }

        return redirect()->route('recruiter.offres.show', $job)
            ->with('success', __('jobs.created'));
    }

    public function show(JobOffer $jobOffer): View
    {
        $this->authorize('view', $jobOffer);
        $jobOffer->load(['company', 'skills', 'applications.candidate.user']);

        $topCandidates = $this->matchingService->getTopCandidatesForJob($jobOffer, 10);

        return view('recruiter.jobs.show', compact('jobOffer', 'topCandidates'));
    }

    public function edit(JobOffer $jobOffer): View
    {
        $this->authorize('update', $jobOffer);
        $categories = JobCategory::where('active', true)->get();
        $skills = Skill::orderBy('name')->pluck('name', 'id');
        return view('recruiter.jobs.edit', compact('jobOffer', 'categories', 'skills'));
    }

    public function update(UpdateJobOfferRequest $request, JobOffer $jobOffer): RedirectResponse
    {
        $this->authorize('update', $jobOffer);
        $data = $request->validated();

        $this->repository->update($jobOffer, $data);

        if (isset($data['skills'])) {
            $skillsSync = [];
            foreach ($data['skills'] as $skillData) {
                $skill = SkillCatalog::resolve($skillData['name']);
                $skillsSync[$skill->id] = ['required' => $skillData['required'] ?? true];
            }
            $jobOffer->skills()->sync($skillsSync);
        }

        if ($jobOffer->status === 'published') {
            $this->elasticsearch->indexJob($jobOffer);
        }

        return redirect()->route('recruiter.offres.show', $jobOffer)
            ->with('success', __('jobs.updated'));
    }

    public function publish(JobOffer $jobOffer): RedirectResponse
    {
        $this->authorize('update', $jobOffer);
        $this->repository->publish($jobOffer);

        return back()->with('success', __('jobs.published'));
    }

    public function archive(JobOffer $jobOffer): RedirectResponse
    {
        $this->authorize('update', $jobOffer);
        $this->repository->archive($jobOffer);

        return back()->with('success', __('jobs.archived'));
    }

    public function destroy(JobOffer $jobOffer): RedirectResponse
    {
        $this->authorize('delete', $jobOffer);
        $this->elasticsearch->deleteJob($jobOffer->id);
        $jobOffer->delete();

        return redirect()->route('recruiter.offres.index')
            ->with('success', __('jobs.deleted'));
    }
}
