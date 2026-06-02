<?php

namespace App\Console\Commands;

use App\Models\JobOffer;
use App\Services\ElasticsearchService;
use Illuminate\Console\Command;

class ExpireJobOffers extends Command
{
    protected $signature = 'jobs:expire';
    protected $description = 'Expire les offres d\'emploi dépassées';

    public function __construct(private readonly ElasticsearchService $elasticsearch)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $expired = JobOffer::published()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $job) {
            $job->update(['status' => 'expired']);
            $this->elasticsearch->deleteJob($job->id);
        }

        $this->info("✅ {$expired->count()} offre(s) expirée(s).");
        return Command::SUCCESS;
    }
}
