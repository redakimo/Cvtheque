<?php

namespace App\Services\ExternalJobs;

use Carbon\CarbonImmutable;

/** Offre telle que renvoyée par une source, avant enregistrement. */
final readonly class ExternalJobData
{
    public function __construct(
        public string $externalId,
        public string $title,
        public string $url,
        public ?string $company = null,
        public ?string $location = null,
        public bool $remote = false,
        public ?string $contractType = null,
        public ?string $salary = null,
        /** Texte de l'annonce (brut ou HTML) : sert à l'extrait et aux compétences, pas stocké en entier */
        public ?string $text = null,
        public ?CarbonImmutable $publishedAt = null,
    ) {}
}
