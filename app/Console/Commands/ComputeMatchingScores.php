<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Models\JobOffer;
use App\Services\MatchingService;
use Illuminate\Console\Command;

class ComputeMatchingScores extends Command
{
    protected $signature = 'matching:compute {--job_id= : Calculer uniquement pour une offre}';
    protected $description = 'Calcule les scores de matching entre candidats et offres';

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

        $candidates = Candidate::with(['skills', 'experiences', 'languages'])
            ->whereIn('privacy_level', ['public', 'restricted'])
            ->get();

        $total = 0;
        foreach ($jobs as $job) {
            foreach ($candidates as $candidate) {
                $this->service->computeScore($candidate, $job);
                $total++;
            }
            $this->output->write('.');
        }

        $this->newLine();
        $this->info("✅ {$total} scores calculés.");
        return Command::SUCCESS;
    }
}
