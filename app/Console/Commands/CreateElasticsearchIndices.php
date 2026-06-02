<?php

namespace App\Console\Commands;

use App\Services\ElasticsearchService;
use Illuminate\Console\Command;

class CreateElasticsearchIndices extends Command
{
    protected $signature = 'elasticsearch:create-indices {--force : Supprimer et recréer les indices}';
    protected $description = 'Crée les indices Elasticsearch pour CVthèque';

    public function __construct(private readonly ElasticsearchService $service) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (!$this->service->ping()) {
            $this->error('❌ Elasticsearch n\'est pas accessible.');
            return Command::FAILURE;
        }

        $this->info('Création des indices Elasticsearch...');
        $this->service->createIndices();
        $this->info('✅ Indices créés avec succès.');

        return Command::SUCCESS;
    }
}
