<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─── Tâches planifiées ───────────────────────────────────────────────────────
Schedule::command('jobs:expire')->daily()->at('01:00');
Schedule::command('matching:compute')->daily()->at('02:00');
Schedule::command('elasticsearch:reindex --type=candidates')->weekly()->sundays()->at('03:00');
// Imports de CV non confirmés : effacés après 24 h (loi 09-08, minimisation)
Schedule::command('model:prune', ['--model' => [\App\Models\CvImport::class]])->hourly();
// Offres externes : flux importés 4 fois par jour au plus (conditions Remotive), purge après 30 jours
Schedule::command('external-jobs:import')->everySixHours();
Schedule::command('model:prune', ['--model' => [\App\Models\ExternalJob::class]])->daily()->at('04:00');

// Conversations avec l'assistant IA : supprimées après la durée de conservation
Schedule::command('model:prune', ['--model' => [\App\Models\AssistantConversation::class]])->daily()->at('04:15');
