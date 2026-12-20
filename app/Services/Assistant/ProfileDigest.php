<?php

namespace App\Services\Assistant;

use App\Models\Candidate;
use App\Models\JobOffer;
use App\Services\AiCvExtractor;
use App\Services\MatchingService;
use Illuminate\Support\Str;

/**
 * Données transmises à l'assistant (minimisation, loi 09-08).
 *
 * Jamais d'identité ni de coordonnées : nom, email, téléphone, photo, date de
 * naissance, adresse, nationalité et liens restent dans l'application. Les
 * textes libres sont en plus passés au masque d'AiCvExtractor (emails,
 * téléphones, liens, nom) au cas où le candidat les y aurait écrits.
 */
class ProfileDigest
{
    public function __construct(
        private readonly MatchingService $matching,
        private readonly AiCvExtractor $masker = new AiCvExtractor,
    ) {
    }

    public function candidate(Candidate $candidate): array
    {
        $candidate->loadMissing(['user', 'skills', 'experiences', 'educations', 'certifications', 'languages', 'projects']);
        $text = fn (?string $value, int $limit = 1200) => $this->text($candidate, $value, $limit);

        return [
            'headline' => $text($candidate->headline, 200),
            'summary' => $text($candidate->summary),
            'city' => $candidate->city,
            'country' => $candidate->country,
            'experience_years' => $this->matching->experienceYears($candidate),
            'availability' => $candidate->availability,
            'contract_type_wanted' => $candidate->contract_type,
            'remote_work' => (bool) $candidate->remote_work,
            'open_to_relocation' => (bool) $candidate->open_to_relocation,
            'salary_expectation' => $candidate->salary_min || $candidate->salary_max ? [
                'min' => $candidate->salary_min !== null ? (float) $candidate->salary_min : null,
                'max' => $candidate->salary_max !== null ? (float) $candidate->salary_max : null,
                'currency' => $candidate->salary_currency,
            ] : null,
            'skills' => $candidate->skills->map(fn ($skill) => array_filter([
                'name' => $skill->name,
                'level' => $skill->pivot->level,
                'years' => $skill->pivot->years,
            ], fn ($v) => $v !== null))->values()->all(),
            'languages' => $candidate->languages->map(fn ($l) => ['name' => $l->name, 'level' => $l->level])->all(),
            'experiences' => $candidate->experiences->map(fn ($e) => [
                'position' => $e->position,
                'company' => $e->company_name,
                'sector' => $e->sector,
                'type' => $e->employment_type,
                'internship' => $e->isInternship(),
                'start' => $e->start_date?->format('Y-m'),
                'end' => $e->current ? 'en cours' : $e->end_date?->format('Y-m'),
                'description' => $text($e->description, 800),
                'achievements' => collect($e->achievements ?? [])->map(fn ($a) => $text((string) $a, 300))->filter()->values()->all(),
            ])->all(),
            'educations' => $candidate->educations->map(fn ($e) => [
                'degree' => $e->degree,
                'level' => $e->level,
                'field' => $e->field_of_study,
                'school' => $e->school,
                'start_year' => $e->start_year,
                'end_year' => $e->current ? 'en cours' : $e->end_year,
            ])->all(),
            'trainings_and_certifications' => $candidate->certifications->map(fn ($c) => [
                'kind' => $c->kind,
                'name' => $c->name,
                'issuer' => $c->issuer,
                'year' => $c->issued_at?->format('Y'),
                'duration_hours' => $c->duration_hours,
            ])->all(),
            'projects' => $candidate->projects->map(fn ($p) => [
                'name' => $p->name,
                'technologies' => $p->technologies,
                'description' => $text($p->description, 500),
            ])->all(),
        ];
    }

    public function offer(JobOffer $offer, bool $withDescription = true): array
    {
        $offer->loadMissing(['company', 'skills']);

        return array_filter([
            'offer_id' => $offer->id,
            'title' => $offer->title,
            'company' => $offer->company?->name,
            'city' => $offer->city,
            'remote' => $offer->remote_type ?? (bool) $offer->remote,
            'contract_type' => $offer->contract_type,
            'experience_years' => [$offer->experience_years_min, $offer->experience_years_max],
            'education_level' => $offer->education_level,
            'salary' => $offer->salary_visible && ($offer->salary_min || $offer->salary_max)
                ? trim(($offer->salary_min ?? '').' – '.($offer->salary_max ?? '').' '.$offer->salary_currency) : null,
            'status' => $offer->status,
            'published_at' => $offer->published_at?->toDateString(),
            'required_skills' => $offer->skills->filter(fn ($s) => $s->pivot->required)->pluck('name')->values()->all(),
            'optional_skills' => $offer->skills->reject(fn ($s) => $s->pivot->required)->pluck('name')->values()->all(),
            'description' => $withDescription ? Str::limit($this->plain($offer->description), 3000) : null,
            'requirements' => $withDescription ? Str::limit($this->plain($offer->requirements), 1500) : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** Rapport de compatibilité lisible (critères, raisons, compétences). */
    public function matching(Candidate $candidate, JobOffer $offer): array
    {
        $result = $this->matching->computeScore($candidate, $offer);

        $criteria = [];
        foreach ($result['details']['criteria'] as $key => $criterion) {
            $criteria[$key] = array_filter([
                'label' => __("matching.criteria.{$key}"),
                'score' => $criterion['score'],
                'weight' => $criterion['weight'],
                'explanation' => __($criterion['reason']['key'], $criterion['reason']['params'] ?? []),
                'matched_skills' => $criterion['matched'] ?? null,
                'implied_skills' => isset($criterion['implied'])
                    ? array_map(fn ($i) => "{$i['skill']} (déduite de {$i['via']}, compte pour moitié)", $criterion['implied']) : null,
                'missing_required_skills' => $criterion['missing_required'] ?? null,
                'missing_optional_skills' => $criterion['missing_optional'] ?? null,
            ], fn ($v) => $v !== null);
        }

        return ['score' => $result['score'], 'criteria' => $criteria];
    }

    private function text(Candidate $candidate, ?string $value, int $limit): ?string
    {
        $value = $this->plain($value);
        if ($value === '') {
            return null;
        }

        $masked = $this->masker->mask($value, ['name' => $candidate->user?->full_name]);
        $user = $candidate->user;
        foreach (array_filter([$user?->name, $user?->first_name, $user?->last_name]) as $part) {
            if (mb_strlen($part) >= 3) {
                $masked = preg_replace('/\b'.preg_quote($part, '/').'\b/iu', '[NOM]', $masked) ?? $masked;
            }
        }

        return Str::limit($masked, $limit);
    }

    private function plain(?string $value): string
    {
        $value = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }
}
