<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UsersExport implements FromQuery, WithHeadings, WithMapping
{
    public function query()
    {
        return User::query()->latest();
    }

    public function headings(): array
    {
        return ['ID', 'Nom', 'Email', 'Rôle', 'Statut', 'Inscription', 'Dernière connexion'];
    }

    public function map($user): array
    {
        return [
            $user->id,
            $user->full_name,
            $user->email,
            $user->role,
            $user->status,
            $user->created_at->format('d/m/Y'),
            $user->last_login_at?->format('d/m/Y H:i'),
        ];
    }
}
