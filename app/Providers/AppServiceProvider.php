<?php

namespace App\Providers;

use App\Models\Candidate;
use App\Models\Cv;
use App\Models\JobOffer;
use App\Policies\CandidatePolicy;
use App\Policies\CvPolicy;
use App\Policies\JobOfferPolicy;
use App\Repositories\CandidateRepository;
use App\Repositories\Contracts\CandidateRepositoryInterface;
use App\Repositories\JobOfferRepository;
use App\Services\AuthService;
use App\Services\CVGeneratorService;
use App\Services\CVParserService;
use App\Services\CandidateService;
use App\Services\ElasticsearchService;
use App\Services\MatchingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Services (singletons)
        $this->app->singleton(ElasticsearchService::class);
        $this->app->singleton(MatchingService::class);
        $this->app->singleton(AuthService::class);
        $this->app->singleton(CVGeneratorService::class);
        $this->app->singleton(CVParserService::class);
        $this->app->bind(\App\Services\AiCvExtractor::class, fn () => \App\Services\AiCvExtractor::fromConfig());
        $this->app->singleton(CandidateService::class);
        // Sources d'offres externes, dans l'ordre d'affichage
        $this->app->bind(\App\Services\ExternalJobs\ExternalJobService::class, fn ($app) => new \App\Services\ExternalJobs\ExternalJobService([
            $app->make(\App\Services\ExternalJobs\JoobleSource::class),
            $app->make(\App\Services\ExternalJobs\RemotiveSource::class),
        ]));
        // Assistant IA : client remplaçable dans les tests
        $assistantConfig = fn () => config('services.anthropic.assistant', []) + ['api_key' => config('services.anthropic.api_key')];
        $this->app->bind(\App\Services\Assistant\AssistantClient::class, fn () => new \App\Services\Assistant\AnthropicAssistantClient($assistantConfig()));
        $this->app->bind(\App\Services\Assistant\AssistantService::class, fn ($app) => new \App\Services\Assistant\AssistantService(
            $app->make(\App\Services\Assistant\AssistantClient::class), $assistantConfig(),
        ));

        // Repository bindings
        $this->app->bind(CandidateRepositoryInterface::class, CandidateRepository::class);
        $this->app->singleton(CandidateRepository::class);
        $this->app->singleton(JobOfferRepository::class);
    }

    public function boot(): void
    {
        // Assistant IA : questions par utilisateur et par heure (coût des appels)
        \Illuminate\Support\Facades\RateLimiter::for('assistant', fn (\Illuminate\Http\Request $request) => \Illuminate\Cache\RateLimiting\Limit::perHour(20)->by($request->user()?->id ?: $request->ip()));

        // API de la skill Agensi : 60 requêtes par minute et par compte
        \Illuminate\Support\Facades\RateLimiter::for('skill-api', fn (\Illuminate\Http\Request $request) => \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Policies
        Gate::policy(JobOffer::class, JobOfferPolicy::class);
        Gate::policy(Candidate::class, CandidatePolicy::class);
        Gate::policy(Cv::class, CvPolicy::class);

        // Default password rules
        Password::defaults(function () {
            return app()->isProduction()
                ? Password::min(8)->mixedCase()->numbers()->symbols()
                : Password::min(6);
        });

        // Eloquent macro for French pagination
        \Illuminate\Pagination\Paginator::useBootstrapFive();
    }
}
