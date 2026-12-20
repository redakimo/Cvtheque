<?php

namespace App\Console\Commands;

use App\Models\JobOffer;
use App\Services\MatchingService;
use Illuminate\Console\Command;

class ComputeMatchingScores extends Command
{
    protected $signature = 'matching:compute {--job_id= : Calculer uniquement pour une offre}';
    protected $description = 'Calcule les scores de matching entre candidats visibles et offres publiées';

    public function __construct(private readonly MatchingService $service)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $jobs = JobOffer::published()->with('skills');

        if ($jobId = $this->option('job_id')) {
            $jobs->where('id', $jobId);
        }

        $jobs = $jobs->get();

        $this->info("Calcul des scores pour {$jobs->count()} offre(s)...");

        $total = 0;
        $this->service->visibleCandidates()
            ->with(['skills', 'experiences'])
            ->chunkById(200, function ($candidates) use ($jobs, &$total) {
                foreach ($candidates as $candidate) {
                    foreach ($jobs as $job) {
                        $this->service->store($candidate, $job, $this->service->computeScore($candidate, $job));
                        $total++;
                    }
                }
                $this->output->write('.');
            });

        $this->newLine();
        $this->info("✅ {$total} scores calculés.");

        return Command::SUCCESS;
    }
}
