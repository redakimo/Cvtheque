<?php

namespace App\Services\Assistant;

use App\Models\Candidate;
use App\Models\ExternalJob;
use App\Models\JobOffer;
use App\Models\User;
use App\Services\ExternalJobs\ExternalJobService;
use App\Services\MatchingService;
use Illuminate\Support\Str;

/** Outils du conseiller carrière : le profil du candidat connecté et les offres publiées. */
class CandidateTools extends Toolbox
{
    public function __construct(
        User $user,
        ProfileDigest $digest,
        private readonly MatchingService $matching,
        private readonly ExternalJobService $externalJobs,
    ) {
        parent::__construct($user, $digest);
    }

    public function definitions(): array
    {
        return [
            self::tool('get_my_profile',
                "Profil professionnel du candidat : titre, résumé, compétences, langues, expériences et stages, diplômes, formations et certifications, projets, préférences (contrat, disponibilité, télétravail, salaire). Ne contient ni nom ni coordonnées."),
            self::tool('search_job_offers',
                "Cherche parmi les offres publiées sur la plateforme et donne pour chacune le score de compatibilité avec le profil du candidat. Sans mot-clé ni ville, renvoie les offres les plus compatibles.",
                [
                    'keywords' => self::nullable('string', "Mots-clés cherchés dans l'intitulé et la description, ou null."),
                    'city' => self::nullable('string', 'Ville, ou null pour toutes les villes.'),
                    'limit' => self::nullable('integer', 'Nombre d\'offres (1 à 10, 5 par défaut).'),
                ]),
            self::tool('get_job_offer',
                "Détail d'une offre publiée et rapport de compatibilité explicable avec le profil du candidat : note par critère, compétences présentes, déduites et manquantes.",
                ['offer_id' => ['type' => 'integer', 'description' => "Identifiant de l'offre (offer_id)."]]),
            self::tool('search_external_jobs',
                "Cherche des offres publiées sur des sites partenaires (Remotive, Jooble) et compare leurs compétences au profil. Ces offres ne sont pas gérées par la plateforme : le candidat postule sur le site d'origine.",
                [
                    'keywords' => ['type' => 'string', 'description' => 'Mots-clés (intitulé de poste ou compétence).'],
                    'location' => self::nullable('string', 'Lieu, ou null.'),
                ]),
        ];
    }

    private function candidate(): Candidate
    {
        return $this->user->candidate ?? throw new ToolInputException('Aucun profil candidat.');
    }

    protected function toolGetMyProfile(array $input): array
    {
        $candidate = $this->candidate();

        return $this->digest->candidate($candidate) + [
            'profile_completion_percent' => $candidate->profile_completion,
            'applications' => $candidate->applications()->with('jobOffer:id,title')->latest()->limit(10)->get()
                ->map(fn ($a) => [
                    'offer_id' => $a->job_offer_id,
                    'title' => $a->jobOffer?->title,
                    'status' => $a->status,
                    'applied_at' => $a->created_at?->toDateString(),
                ])->all(),
        ];
    }

    protected function toolSearchJobOffers(array $input): array
    {
        $candidate = $this->candidate();
        $limit = self::limit($input, 5, 10);
        $keywords = self::string($input, 'keywords');
        $city = self::string($input, 'city');

        if (! $keywords && ! $city) {
            $items = $this->matching->getTopJobsForCandidate($candidate, $limit);
        } else {
            $query = JobOffer::published()->with(['company', 'skills'])->latest('published_at');
            foreach ($keywords ? preg_split('/\s+/', $keywords) : [] as $word) {
                $query->where(fn ($q) => $q->whereRaw('lower(title) like ?', [self::like($word)])
                    ->orWhereRaw('lower(description) like ?', [self::like($word)]));
            }
            if ($city) {
                $query->whereRaw('lower(city) like ?', [self::like($city)]);
            }
            $items = $query->limit(50)->get()
                ->map(fn (JobOffer $job) => ['job' => $job, 'result' => $this->matching->computeScore($candidate, $job)])
                ->sortByDesc(fn ($item) => $item['result']['score'])
                ->take($limit)->values();
        }

        return [
            'offers' => $items->map(fn ($item) => $this->digest->offer($item['job'], false) + [
                'compatibility_score' => $item['result']['score'],
                'url' => route('jobs.show', $item['job']->slug),
            ])->all(),
            'note' => 'Score de compatibilité de 0 à 100 calculé par la plateforme ; get_job_offer en donne le détail.',
        ];
    }

    protected function toolGetJobOffer(array $input): array
    {
        $offer = JobOffer::published()->find(self::integer($input, 'offer_id'))
            ?? throw new ToolInputException('Offre introuvable ou non publiée.');

        return [
            'offer' => $this->digest->offer($offer) + ['url' => route('jobs.show', $offer->slug)],
            'compatibility' => $this->digest->matching($this->candidate(), $offer),
        ];
    }

    protected function toolSearchExternalJobs(array $input): array
    {
        $candidate = $this->candidate()->loadMissing('skills');
        $keywords = self::string($input, 'keywords') ?? throw new ToolInputException('Mots-clés requis.');

        $result = $this->externalJobs->search($keywords, self::string($input, 'location'), 8);
        $jobs = $result['jobs']->getCollection();
        $names = $this->externalJobs->skillNames($jobs);

        return [
            'offers' => $jobs->map(fn (ExternalJob $job) => [
                'source' => $job->sourceLabel(),
                'title' => $job->title,
                'company' => $job->company,
                'location' => $job->location,
                'remote' => (bool) $job->remote,
                'contract_type' => $job->contract_type,
                'published_at' => $job->published_at?->toDateString(),
                'excerpt' => Str::limit((string) $job->excerpt, 300),
                'skills' => $this->externalJobs->compareSkills($job, $candidate, $names),
                'url' => $job->url,
            ])->all(),
            'unavailable_sources' => $result['errors'],
        ];
    }
}
