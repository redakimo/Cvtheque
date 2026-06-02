<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::query()
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->withCount('jobOffers')
            ->latest()
            ->paginate(20);
        return view('admin.companies.index', compact('companies'));
    }

    public function create(): View
    {
        return view('admin.companies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'status' => 'required|in:pending,active,suspended,rejected',
        ]);
        Company::create(array_merge($data, ['slug' => \Str::slug($data['name']) . '-' . \Str::random(4)]));
        return redirect()->route('admin.entreprises.index')->with('success', 'Entreprise créée.');
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function show(Company $company): View
    {
        $company->load(['recruiters.user', 'jobOffers']);
        return view('admin.companies.show', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($request->validate([
            'status' => 'required|in:pending,active,suspended,rejected',
        ]));

        if ($request->status === 'active' && !$company->is_verified) {
            $company->update(['is_verified' => true, 'verified_at' => now(), 'verified_by' => auth()->id()]);
        }

        return back()->with('success', 'Entreprise mise à jour.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $company->delete();
        return redirect()->route('admin.entreprises.index')->with('success', 'Entreprise supprimée.');
    }
}
