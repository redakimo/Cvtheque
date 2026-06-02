<?php

namespace App\Exports;

use App\Models\Application;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ApplicationsExport implements FromQuery, WithHeadings, WithMapping
{
    public function query()
    {
        return Application::with(['candidate.user', 'jobOffer'])->latest();
    }

    public function headings(): array
    {
        return ['ID', 'Candidat', 'Offre', 'Statut', 'Score matching', 'Date candidature'];
    }

    public function map($app): array
    {
        return [
            $app->id,
            $app->candidate->user->full_name,
            $app->jobOffer->title,
            Application::STATUSES[$app->status] ?? $app->status,
            $app->matching_score,
            $app->created_at->format('d/m/Y'),
        ];
    }
}
