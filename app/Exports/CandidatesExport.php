<?php

namespace App\Exports;

use App\Models\Candidate;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CandidatesExport implements FromQuery, WithHeadings, WithMapping
{
    public function query()
    {
        return Candidate::with('user')->latest();
    }

    public function headings(): array
    {
        return ['ID', 'Nom', 'Email', 'Ville', 'Disponibilité', 'Contrat', 'Salaire min', 'Profil completé'];
    }

    public function map($candidate): array
    {
        return [
            $candidate->id,
            $candidate->user->full_name,
            $candidate->user->email,
            $candidate->city,
            $candidate->availability,
            $candidate->contract_type,
            $candidate->salary_min,
            $candidate->profile_completion . '%',
        ];
    }
}
