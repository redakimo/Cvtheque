<?php

namespace App\Exports;

use App\Models\JobOffer;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class JobOffersExport implements FromQuery, WithHeadings, WithMapping
{
    public function query()
    {
        return JobOffer::with('company')->latest();
    }

    public function headings(): array
    {
        return ['ID', 'Titre', 'Entreprise', 'Ville', 'Contrat', 'Statut', 'Candidatures', 'Publiée le'];
    }

    public function map($job): array
    {
        return [
            $job->id,
            $job->title,
            $job->company?->name,
            $job->city,
            $job->contract_type,
            $job->status,
            $job->applications_count,
            $job->published_at?->format('d/m/Y'),
        ];
    }
}
