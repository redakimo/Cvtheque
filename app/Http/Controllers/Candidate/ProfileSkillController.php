<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Services\CandidateService;
use App\Support\SkillCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Compétences du profil : la saisie libre est ramenée au nom canonique (SkillCatalog). */
class ProfileSkillController extends Controller
{
    private const LEVELS = ['beginner', 'intermediate', 'advanced', 'expert'];

    public function __construct(private readonly CandidateService $candidateService) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('skills-new', [
            'name' => ['required', 'string', 'max:100'],
            'level' => ['required', Rule::in(self::LEVELS)],
            'years' => ['nullable', 'integer', 'between:0,50'],
        ], [], $this->attributeNames());

        $candidate = auth()->user()->candidate;
        $skill = SkillCatalog::resolve($data['name']);
        $pivot = ['level' => $data['level'], 'years' => $data['years'] ?? null];

        if ($candidate->skills()->whereKey($skill->id)->exists()) {
            $candidate->skills()->updateExistingPivot($skill->id, $pivot);
            $message = __('profile.skill_exists');
        } else {
            $candidate->skills()->attach($skill->id, $pivot);
            $message = __('profile.item_added');
        }

        $this->candidateService->refreshProfile($candidate);

        return $this->back($message);
    }

    public function update(Request $request, Skill $skill): RedirectResponse
    {
        $candidate = auth()->user()->candidate;
        abort_unless($candidate->skills()->whereKey($skill->id)->exists(), 404);

        $data = $request->validateWithBag("skills-{$skill->id}", [
            'level' => ['required', Rule::in(self::LEVELS)],
            'years' => ['nullable', 'integer', 'between:0,50'],
        ], [], $this->attributeNames());

        $candidate->skills()->updateExistingPivot($skill->id, ['level' => $data['level'], 'years' => $data['years'] ?? null]);
        $this->candidateService->refreshProfile($candidate);

        return $this->back(__('profile.item_updated'));
    }

    public function destroy(Skill $skill): RedirectResponse
    {
        $candidate = auth()->user()->candidate;
        abort_unless($candidate->skills()->detach($skill->id) > 0, 404);
        $this->candidateService->refreshProfile($candidate);

        return $this->back(__('profile.item_deleted'));
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->to(route('candidate.profile.edit').'#skills')->with('success', $message);
    }

    private function attributeNames(): array
    {
        $f = fn (string $key) => mb_strtolower(mb_substr(__("profile.fields.{$key}"), 0, 1)).mb_substr(__("profile.fields.{$key}"), 1);

        return ['name' => $f('skill'), 'level' => $f('skill_level'), 'years' => $f('years')];
    }
}
