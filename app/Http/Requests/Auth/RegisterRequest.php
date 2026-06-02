<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
            'role' => ['required', 'in:candidate,recruiter'],
            'gdpr_consent' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'gdpr_consent.accepted' => __('validation.gdpr_required'),
            'password.confirmed' => __('validation.password_confirmed'),
        ];
    }
}
