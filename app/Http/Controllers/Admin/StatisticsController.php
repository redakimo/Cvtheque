<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users_by_role' => User::selectRaw('role, count(*) as count')->groupBy('role')->pluck('count', 'role'),
            'applications_by_status' => Application::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status'),
            'jobs_by_contract' => JobOffer::selectRaw('contract_type, count(*) as count')->groupBy('contract_type')->pluck('count', 'contract_type'),
            'top_cities' => Candidate::selectRaw('city, count(*) as count')->whereNotNull('city')->groupBy('city')->orderByDesc('count')->limit(10)->pluck('count', 'city'),
        ];

        return view('admin.statistics', compact('stats'));
    }
}
