<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_candidates' => Candidate::count(),
            'total_companies' => Company::count(),
            'total_jobs' => JobOffer::count(),
            'active_jobs' => JobOffer::where('status', 'published')->count(),
            'total_applications' => Application::count(),
            'new_users_today' => User::whereDate('created_at', today())->count(),
            'new_applications_today' => Application::whereDate('created_at', today())->count(),
        ];

        $recentUsers = User::latest()->take(10)->get();
        $recentJobs = JobOffer::with('company')->latest()->take(10)->get();
        $pendingCompanies = Company::where('status', 'pending')->take(5)->get();

        // Monthly stats for chart
        $monthlyStats = $this->getMonthlyStats();

        return view('admin.dashboard', compact('stats', 'recentUsers', 'recentJobs', 'pendingCompanies', 'monthlyStats'));
    }

    private function getMonthlyStats(): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $months[] = [
                'month' => $date->format('M'),
                'users' => User::whereYear('created_at', $date->year)->whereMonth('created_at', $date->month)->count(),
                'jobs' => JobOffer::whereYear('created_at', $date->year)->whereMonth('created_at', $date->month)->count(),
                'applications' => Application::whereYear('created_at', $date->year)->whereMonth('created_at', $date->month)->count(),
            ];
        }
        return $months;
    }
}
