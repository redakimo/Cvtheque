<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;

class SocialAuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'linkedin-openid']), 404);
        return \Laravel\Socialite\Facades\Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        try {
            $user = $this->authService->handleOAuthCallback($provider);
            return redirect()->intended($this->redirectTo($user));
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->with('error', __('auth.oauth_failed'));
        }
    }

    private function redirectTo($user): string
    {
        return match($user->role) {
            'recruiter' => route('recruiter.dashboard'),
            'admin', 'super_admin' => route('admin.dashboard'),
            default => route('candidate.dashboard'),
        };
    }
}
