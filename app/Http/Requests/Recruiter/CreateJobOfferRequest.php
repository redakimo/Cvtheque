<?php

namespace App\Http\Requests\Recruiter;

use Illuminate\Foundation\Http\FormRequest;

class CreateJobOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isRecruiter();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'job_category_id' => ['nullable', 'exists:job_categories,id'],
            'description' => ['required', 'string', 'min:100'],
            'requirements' => ['nullable', 'string'],
            'benefits' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'remote' => ['boolean'],
            'remote_type' => ['nullable', 'in:full_remote,hybrid,on_site'],
            'contract_type' => ['required', 'in:cdi,cdd,freelance,stage,alternance'],
            'experience_level' => ['nullable', 'in:junior,mid,senior,lead,any'],
            'experience_years_min' => ['nullable', 'integer', 'min:0'],
            'experience_years_max' => ['nullable', 'integer', 'gte:experience_years_min'],
            'education_level' => ['nullable', 'string'],
            'salary_min' => ['nullable', 'numeric', 'min:0'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min'],
            'salary_currency' => ['nullable', 'string', 'size:3'],
            'salary_visible' => ['boolean'],
            'positions' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'is_urgent' => ['boolean'],
            'skills' => ['nullable', 'array'],
            'skills.*.name' => ['required', 'string', 'max:100'],
            'skills.*.required' => ['boolean'],
        ];
    }
}
