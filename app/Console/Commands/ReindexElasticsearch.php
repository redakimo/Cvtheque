<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Models\JobOffer;
use App\Services\ElasticsearchService;
use Illuminate\Console\Command;

class ReindexElasticsearch extends Command
{
    protected $signature = 'elasticsearch:reindex {--type=all : candidates|jobs|all}';
    protected $description = 'Réindexe toutes les données dans Elasticsearch';

    public function __construct(private readonly ElasticsearchService $service) {
        parent::__construct();
    }

    public function handle(): int
    {
        $type = $this->option('type');

        if (in_array($type, ['all', 'candidates'])) {
            $this->info('Réindexation des candidats...');
            $count = 0;
            Candidate::with(['user', 'skills', 'languages', 'experiences'])
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->chunk(100, function ($candidates) use (&$count) {
                    foreach ($candidates as $candidate) {
                        $this->service->indexCandidate($candidate);
                        $count++;
                    }
                    $this->output->write('.');
                });
            $this->newLine();
            $this->info("✅ {$count} candidats réindexés.");
        }

        if (in_array($type, ['all', 'jobs'])) {
            $this->info('Réindexation des offres...');
            $count = 0;
            JobOffer::with(['company', 'skills'])
                ->where('status', 'published')
                ->chunk(100, function ($jobs) use (&$count) {
                    foreach ($jobs as $job) {
                        $this->service->indexJob($job);
                        $count++;
                    }
                    $this->output->write('.');
                });
            $this->newLine();
            $this->info("✅ {$count} offres réindexées.");
        }

        return Command::SUCCESS;
    }
}
