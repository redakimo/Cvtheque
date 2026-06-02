<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function show(Company $company): View
    {
        abort_unless($company->status === 'active', 404);

        $company->loadMissing(['activeJobs.skills']);
        $activeJobs = $company->activeJobs()->with(['skills'])->paginate(10);

        return view('companies.show', compact('company', 'activeJobs'));
    }
}
