<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\JobOffer;
use App\Models\MatchingScore;

class MatchingService
{
    private const WEIGHTS = [
        'skills' => 40,
        'experience' => 25,
        'location' => 15,
        'availability' => 10,
        'salary' => 10,
    ];

    public function computeScore(Candidate $candidate, JobOffer $job): array
    {
        $scores = [
            'skills' => $this->scoreSkills($candidate, $job),
            'experience' => $this->scoreExperience($candidate, $job),
            'location' => $this->scoreLocation($candidate, $job),
            'availability' => $this->scoreAvailability($candidate, $job),
            'salary' => $this->scoreSalary($candidate, $job),
        ];

        $total = 0;
        foreach ($scores as $key => $score) {
            $total += $score * (self::WEIGHTS[$key] / 100);
        }

        $result = [
            'score' => (int) round($total),
            'details' => [
                'skills' => ['score' => $scores['skills'], 'weight' => self::WEIGHTS['skills']],
                'experience' => ['score' => $scores['experience'], 'weight' => self::WEIGHTS['experience']],
                'location' => ['score' => $scores['location'], 'weight' => self::WEIGHTS['location']],
                'availability' => ['score' => $scores['availability'], 'weight' => self::WEIGHTS['availability']],
                'salary' => ['score' => $scores['salary'], 'weight' => self::WEIGHTS['salary']],
            ],
        ];

        // Un score ne se conserve que pour un candidat et une offre enregistrés
        if ($candidate->exists && $job->exists) {
            $this->persistScore($candidate, $job, $result, $scores);
        }

        return $result;
    }

    private function scoreSkills(Candidate $candidate, JobOffer $job): int
    {
        $jobSkills = $job->skills()->pluck('skills.id')->toArray();
        if (empty($jobSkills)) return 100;

        $candidateSkills = $candidate->skills()->pluck('skills.id')->toArray();
        $requiredSkills = $job->skills()->wherePivot('required', true)->pluck('skills.id')->toArray();

        $matchedAll = count(array_intersect($candidateSkills, $jobSkills));
        $matchedRequired = count(array_intersect($candidateSkills, $requiredSkills));

        $requiredScore = empty($requiredSkills) ? 100 : (int) (($matchedRequired / count($requiredSkills)) * 100);
        $optionalScore = count($jobSkills) > count($requiredSkills)
            ? (int) (($matchedAll / count($jobSkills)) * 100)
            : 100;

        return (int) round(($requiredScore * 0.7) + ($optionalScore * 0.3));
    }

    private function scoreExperience(Candidate $candidate, JobOffer $job): int
    {
        $totalMonths = $candidate->experiences->sum('duration_months');
        $totalYears = $totalMonths / 12;

        if ($job->experience_years_min === null) return 80;

        if ($totalYears >= ($job->experience_years_max ?? $job->experience_years_min)) return 100;
        if ($totalYears >= $job->experience_years_min) return 85;
        if ($totalYears >= ($job->experience_years_min - 1)) return 60;
        if ($totalYears >= ($job->experience_years_min - 2)) return 40;

        return max(0, (int) (($totalYears / max(1, $job->experience_years_min)) * 50));
    }

    private function scoreLocation(Candidate $candidate, JobOffer $job): int
    {
        if ($job->remote === true) return 100;

        if ($candidate->city && $job->city &&
            strtolower($candidate->city) === strtolower($job->city)) {
            return 100;
        }

        if ($candidate->open_to_relocation) return 70;

        if ($candidate->country === $job->country) return 50;

        return 0;
    }

    private function scoreAvailability(Candidate $candidate, JobOffer $job): int
    {
        if ($candidate->availability === 'immediate') return 100;
        if ($candidate->availability === '1_month') return 85;
        if ($candidate->availability === '2_months') return 70;
        if ($candidate->availability === '3_months') return 50;
        return 10;
    }

    private function scoreSalary(Candidate $candidate, JobOffer $job): int
    {
        if (!$candidate->salary_min && !$candidate->salary_max) return 80;
        if (!$job->salary_min && !$job->salary_max) return 80;

        $candidateMin = $candidate->salary_min ?? 0;
        $candidateMax = $candidate->salary_max ?? $candidateMin * 1.5;
        $jobMin = $job->salary_min ?? 0;
        $jobMax = $job->salary_max ?? $jobMin * 1.5;

        // Overlap check
        if ($jobMax >= $candidateMin && $jobMin <= $candidateMax) {
            $overlap = min($jobMax, $candidateMax) - max($jobMin, $candidateMin);
            $range = max($candidateMax - $candidateMin, 1);
            return min(100, (int) (50 + ($overlap / $range) * 50));
        }

        // Candidate expects more than job offers
        if ($candidateMin > $jobMax) {
            $gap = ($candidateMin - $jobMax) / max(1, $jobMax);
            return max(0, (int) (50 - $gap * 100));
        }

        return 60;
    }

    private function persistScore(Candidate $candidate, JobOffer $job, array $result, array $scores): MatchingScore
    {
        return MatchingScore::updateOrCreate(
            ['candidate_id' => $candidate->id, 'job_offer_id' => $job->id],
            [
                'total_score' => $result['score'],
                'skills_score' => $scores['skills'],
                'experience_score' => $scores['experience'],
                'location_score' => $scores['location'],
                'availability_score' => $scores['availability'],
                'salary_score' => $scores['salary'],
                'details' => $result['details'],
                'computed_at' => now(),
            ]
        );
    }

    public function getTopCandidatesForJob(JobOffer $job, int $limit = 20): \Illuminate\Support\Collection
    {
        return Candidate::with(['user', 'skills', 'experiences', 'languages'])
            ->where('privacy_level', '!=', 'hidden')
            ->get()
            ->map(fn ($candidate) => [
                'candidate' => $candidate,
                'result' => $this->computeScore($candidate, $job),
            ])
            ->sortByDesc(fn ($item) => $item['result']['score'])
            ->take($limit)
            ->values();
    }

    public function getTopJobsForCandidate(Candidate $candidate, int $limit = 20): \Illuminate\Support\Collection
    {
        return JobOffer::published()
            ->with(['company', 'skills'])
            ->get()
            ->map(fn ($job) => [
                'job' => $job,
                'result' => $this->computeScore($candidate, $job),
            ])
            ->sortByDesc(fn ($item) => $item['result']['score'])
            ->take($limit)
            ->values();
    }
}
