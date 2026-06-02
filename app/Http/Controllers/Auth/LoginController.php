<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->attempt(
            $request->only('email', 'password'),
            $request->boolean('remember')
        );

        if ($user->two_factor_enabled) {
            session(['2fa_user_id' => $user->id]);
            auth()->logout();
            return redirect()->route('2fa.challenge');
        }

        return redirect()->intended($this->redirectTo($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout();
        return redirect()->route('login');
    }

    private function redirectTo($user): string
    {
        return match($user->role) {
            'candidate' => route('candidate.dashboard'),
            'recruiter' => route('recruiter.dashboard'),
            'admin', 'super_admin' => route('admin.dashboard'),
            default => route('home'),
        };
    }
}
