<?php

namespace App\Services\Assistant;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobOffer;
use App\Models\Recruiter;
use App\Models\User;
use App\Services\MatchingService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Outils de l'assistant recrutement.
 *
 * Seules les offres du recruteur connecté sont accessibles. Un candidat n'est
 * transmis que s'il a accepté l'analyse de son profil par l'assistant
 * (candidates.ai_assistant_consent), et sous une référence (« C-42 ») : jamais
 * de nom ni de coordonnées. Les autres sont seulement comptés.
 */
class RecruiterTools extends Toolbox
{
    public function __construct(
        User $user,
        ProfileDigest $digest,
        private readonly MatchingService $matching,
    ) {
        parent::__construct($user, $digest);
    }

    public function definitions(): array
    {
        $offerId = ['type' => 'integer', 'description' => "Identifiant de l'offre (offer_id)."];

        return [
            self::tool('list_my_job_offers',
                'Liste les offres du recruteur avec leur statut et leur nombre de candidatures.',
                ['status' => self::nullable('string', 'Filtre de statut, ou null pour toutes.', ['enum' => ['draft', 'pending', 'published', 'expired', 'archived', null]])]),
            self::tool('get_job_offer',
                "Détail d'une offre du recruteur : description, exigences, compétences obligatoires et souhaitées.",
                ['offer_id' => $offerId]),
            self::tool('list_applications',
                "Candidatures reçues pour une offre du recruteur, avec statut et score de compatibilité. Seuls les candidats ayant accepté l'analyse par l'assistant sont détaillés, sous une référence ; les autres sont comptés.",
                [
                    'offer_id' => $offerId,
                    'status' => self::nullable('string', 'Filtre de statut, ou null.', ['enum' => array_merge(array_keys(Application::STATUSES), [null])]),
                ]),
            self::tool('top_profiles_for_offer',
                "Profils visibles des recruteurs les plus compatibles avec une offre (candidats ayant accepté l'analyse par l'assistant), avec le détail de la compatibilité.",
                [
                    'offer_id' => $offerId,
                    'limit' => self::nullable('integer', 'Nombre de profils (1 à 10, 5 par défaut).'),
                ]),
            self::tool('get_candidate_profile',
                "Profil professionnel d'un candidat désigné par sa référence (ex. « C-42 »), sans identité ni coordonnées. Avec offer_id, ajoute le rapport de compatibilité avec cette offre.",
                [
                    'candidate_ref' => ['type' => 'string', 'description' => 'Référence du candidat, ex. « C-42 ».'],
                    'offer_id' => self::nullable('integer', "Offre du recruteur à comparer, ou null."),
                ]),
        ];
    }

    public static function ref(Candidate $candidate): string
    {
        return 'C-'.$candidate->id;
    }

    private function recruiter(): Recruiter
    {
        return $this->user->recruiter ?? throw new ToolInputException('Aucun compte recruteur.');
    }

    private function ownOffer(?int $id): JobOffer
    {
        return $this->recruiter()->jobOffers()->find($id)
            ?? throw new ToolInputException("Offre introuvable parmi les offres de ce recruteur.");
    }

    protected function toolListMyJobOffers(array $input): array
    {
        $offers = $this->recruiter()->jobOffers()
            ->when(self::string($input, 'status'), fn ($q, $status) => $q->where('status', $status))
            ->withCount('applications')
            ->latest()->limit(50)->get();

        return ['offers' => $offers->map(fn (JobOffer $o) => [
            'offer_id' => $o->id,
            'title' => $o->title,
            'status' => $o->status,
            'city' => $o->city,
            'published_at' => $o->published_at?->toDateString(),
            'applications' => $o->applications_count,
            'url' => route('recruiter.offres.show', $o),
        ])->all()];
    }

    protected function toolGetJobOffer(array $input): array
    {
        $offer = $this->ownOffer(self::integer($input, 'offer_id'));

        return $this->digest->offer($offer) + ['url' => route('recruiter.offres.show', $offer)];
    }

    protected function toolListApplications(array $input): array
    {
        $offer = $this->ownOffer(self::integer($input, 'offer_id'));

        $applications = $offer->applications()
            ->when(self::string($input, 'status'), fn ($q, $status) => $q->where('status', $status))
            ->with('candidate')
            ->latest()->limit(100)->get();

        [$shared, $withheld] = $applications->partition(fn (Application $a) => $a->candidate?->ai_assistant_consent);

        return [
            'offer' => ['offer_id' => $offer->id, 'title' => $offer->title],
            'applications' => $shared->map(fn (Application $a) => [
                'candidate_ref' => self::ref($a->candidate),
                'status' => $a->status,
                'applied_at' => $a->created_at?->toDateString(),
                'compatibility_score' => $a->matching_score,
                'url' => route('recruiter.applications.show', $a),
            ])->values()->all(),
            'not_shared_with_assistant' => $withheld->count(),
            'note' => $withheld->isNotEmpty()
                ? "Candidatures non transmises (pas de consentement à l'analyse par l'assistant) : à examiner directement dans l'application."
                : null,
        ];
    }

    protected function toolTopProfilesForOffer(array $input): array
    {
        $offer = $this->ownOffer(self::integer($input, 'offer_id'));
        $limit = self::limit($input, 5, 10);

        $items = $this->matching->getTopCandidatesForJob($offer, $limit,
            fn (Builder $q) => $q->where('ai_assistant_consent', true));

        return [
            'offer' => ['offer_id' => $offer->id, 'title' => $offer->title],
            'profiles' => $items->map(fn ($item) => [
                'candidate_ref' => self::ref($item['candidate']),
                'headline' => $item['candidate']->headline,
                'compatibility' => $this->digest->matching($item['candidate'], $offer),
                'url' => route('recruiter.candidates.show', $item['candidate']),
            ])->all(),
            'note' => "Seuls les profils visibles dont le candidat a accepté l'analyse par l'assistant sont proposés ; la recherche de candidats de l'application couvre tous les profils visibles.",
        ];
    }

    protected function toolGetCandidateProfile(array $input): array
    {
        $ref = (string) ($input['candidate_ref'] ?? '');
        if (! preg_match('/^C-(\d+)$/i', trim($ref), $m)) {
            throw new ToolInputException('Référence invalide (format attendu : C-42).');
        }

        $recruiterId = $this->recruiter()->id;
        $candidate = Candidate::query()
            ->whereKey((int) $m[1])
            ->where('ai_assistant_consent', true)
            ->where(fn (Builder $q) => $q
                ->whereIn('privacy_level', MatchingService::VISIBLE_PRIVACY_LEVELS)
                ->orWhereHas('applications.jobOffer', fn (Builder $q) => $q->where('recruiter_id', $recruiterId)))
            ->first() ?? throw new ToolInputException("Profil introuvable ou non partagé avec l'assistant.");

        $result = [
            'candidate_ref' => self::ref($candidate),
            'profile' => $this->digest->candidate($candidate),
            'url' => route('recruiter.candidates.show', $candidate),
        ];

        if (($input['offer_id'] ?? null) !== null) {
            $result['compatibility'] = $this->digest->matching($candidate, $this->ownOffer(self::integer($input, 'offer_id')));
        }

        return $result;
    }
}
