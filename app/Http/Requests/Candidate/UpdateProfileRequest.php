<?php

namespace App\Http\Requests\Candidate;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isCandidate();
    }

    public function rules(): array
    {
        return [
            'headline' => ['nullable', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'birth_date' => ['nullable', 'date', 'before:-18 years'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'availability' => ['nullable', 'in:immediate,1_month,2_months,3_months,not_available'],
            'contract_type' => ['nullable', 'in:cdi,cdd,freelance,stage,alternance,any'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'salary_currency' => ['nullable', 'string', 'size:3'],
            'salary_negotiable' => ['boolean'],
            'open_to_relocation' => ['boolean'],
            'remote_work' => ['boolean'],
            'privacy_level' => ['nullable', 'in:public,restricted,hidden,anonymous'],
            'ai_assistant_consent' => ['sometimes', 'boolean'],
        ];
    }
}
