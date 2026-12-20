<?php

namespace App\Console\Commands;

use App\Services\ExternalJobs\ExternalJobService;
use App\Services\ExternalJobs\ExternalJobsException;
use App\Services\ExternalJobs\JobSource;
use Illuminate\Console\Command;

class ImportExternalJobs extends Command
{
    protected $signature = 'external-jobs:import {source? : Clé de la source (ex. remotive) ; toutes les sources « flux » par défaut}';
    protected $description = 'Importe les offres des sources externes en flux (planifiée toutes les 6 heures)';

    public function handle(ExternalJobService $service): int
    {
        if ($key = $this->argument('source')) {
            $source = $service->source($key);
            if (! $source || ! $source->isEnabled() || $source->mode() !== JobSource::FEED) {
                $this->error("Source « {$key} » inconnue, désactivée ou interrogée seulement à la demande.");

                return self::FAILURE;
            }
            $sources = [$source];
        } else {
            $sources = $service->enabledSources(JobSource::FEED);
        }

        if (! $sources) {
            $this->warn('Aucune source en flux activée (voir config/external_jobs.php).');

            return self::SUCCESS;
        }

        $status = self::SUCCESS;
        foreach ($sources as $source) {
            try {
                $count = $service->import($source);
                $this->info("{$source->key()} : {$count} offre(s) importée(s).");
            } catch (ExternalJobsException $e) {
                $this->error("{$source->key()} : {$e->getMessage()}");
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
