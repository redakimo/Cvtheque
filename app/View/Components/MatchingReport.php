<?php

namespace App\View\Components;

use App\Services\MatchingService;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Rapport de compatibilité explicable (résultat de MatchingService).
 *
 * Accepte le format actuel (details.version = 2) comme l'ancien format
 * ['skills' => ['score' => .., 'weight' => ..], ...] des candidatures déjà
 * enregistrées, pour lequel aucune raison n'est disponible.
 */
class MatchingReport extends Component
{
    /** @var array<string, array{score: ?int, weight: int, reason: ?array}> */
    public array $criteria = [];

    public bool $legacy = false;

    public function __construct(
        public ?int $score,
        ?array $details = null,
        public bool $compact = false,
        public bool $hideSalary = false,
    ) {
        $details ??= [];

        if (isset($details['criteria'])) {
            $this->criteria = $details['criteria'];
        } else {
            $this->legacy = $details !== [];
            foreach (MatchingService::WEIGHTS as $key => $weight) {
                if (isset($details[$key])) {
                    $this->criteria[$key] = [
                        'score' => $details[$key]['score'] ?? null,
                        'weight' => $details[$key]['weight'] ?? $weight,
                        'reason' => null,
                    ];
                }
            }
        }

        // Rémunération non publiée par le recruteur : ne pas la révéler au candidat.
        if ($hideSalary && isset($this->criteria['salary'])) {
            $this->criteria['salary'] = [
                'score' => null,
                'weight' => $this->criteria['salary']['weight'],
                'reason' => ['key' => 'matching.salary.hidden', 'params' => []],
                'hidden' => true,
            ];
        }
    }

    public function shouldRender(): bool
    {
        return $this->score !== null;
    }

    public function render(): View
    {
        return view('components.matching-report');
    }
}
