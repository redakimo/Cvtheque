<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function export(string $type): Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return match($type) {
            'users' => Excel::download(new \App\Exports\UsersExport(), 'utilisateurs.xlsx'),
            'candidates' => Excel::download(new \App\Exports\CandidatesExport(), 'candidats.xlsx'),
            'jobs' => Excel::download(new \App\Exports\JobOffersExport(), 'offres.xlsx'),
            'applications' => Excel::download(new \App\Exports\ApplicationsExport(), 'candidatures.xlsx'),
            default => abort(404),
        };
    }
}
