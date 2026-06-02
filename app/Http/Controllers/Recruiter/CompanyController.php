<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function edit(): View
    {
        $company = auth()->user()->recruiter->company;
        return view('recruiter.company.edit', compact('company'));
    }

    public function update(Request $request): RedirectResponse
    {
        $company = auth()->user()->recruiter->company;
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'website' => 'nullable|url',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'size' => 'nullable|in:1-10,11-50,51-200,201-500,501-1000,1000+',
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store("companies/{$company->id}/logo", 'minio');
        }

        $company->update($data);
        return back()->with('success', 'Profil entreprise mis à jour.');
    }
}
