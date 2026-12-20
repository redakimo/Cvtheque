<?php

namespace App\Services\ExternalJobs;

/**
 * Source d'offres externes.
 *
 * Deux modes, selon ce que permettent les conditions de la source :
 * - « feed » : un flux importé périodiquement (commande external-jobs:import) ;
 * - « search » : une recherche à la demande, par mots-clés et lieu.
 */
interface JobSource
{
    public const FEED = 'feed';
    public const SEARCH = 'search';

    /** Identifiant court, stocké dans external_jobs.source. */
    public function key(): string;

    public function mode(): string;

    /** Configurée et activée. */
    public function isEnabled(): bool;

    /**
     * @return list<ExternalJobData>
     *
     * @throws ExternalJobsException
     */
    public function fetch(?string $keywords = null, ?string $location = null): array;
}
