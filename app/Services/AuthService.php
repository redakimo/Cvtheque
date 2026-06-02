<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthService
{
    public function register(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'candidate',
            'status' => 'pending',
            'gdpr_consent' => $data['gdpr_consent'] ?? false,
            'gdpr_consent_at' => now(),
        ]);

        event(new Registered($user));

        AuditLog::record('user.registered', $user, [], ['email' => $user->email, 'role' => $user->role]);

        // Auto-create profile based on role
        if ($user->role === 'candidate') {
            $user->candidate()->create(['privacy_level' => 'public']);
        }

        return $user;
    }

    public function attempt(array $credentials, bool $remember = false): User
    {
        $user = User::where('email', $credentials['email'])->first();

        if (!$user) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => $user->locked_until->diffInSeconds(now())]),
            ]);
        }

        if (!Hash::check($credentials['password'], $user->password)) {
            $user->incrementLoginAttempts();
            $this->recordLogin($user, false, 'Invalid password');
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->status === 'suspended') {
            throw ValidationException::withMessages(['email' => __('auth.suspended')]);
        }

        $user->resetLoginAttempts();
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ]);

        $this->recordLogin($user, true);
        AuditLog::record('user.login', $user);

        Auth::login($user, $remember);

        return $user;
    }

    public function handleOAuthCallback(string $provider): User
    {
        $socialUser = Socialite::driver($provider)->user();

        $field = $provider . '_id';
        $user = User::where($field, $socialUser->getId())
            ->orWhere('email', $socialUser->getEmail())
            ->first();

        if (!$user) {
            $nameParts = explode(' ', $socialUser->getName(), 2);
            $user = User::create([
                'name' => $socialUser->getName(),
                'first_name' => $nameParts[0] ?? null,
                'last_name' => $nameParts[1] ?? null,
                'email' => $socialUser->getEmail(),
                $field => $socialUser->getId(),
                'oauth_provider' => $provider,
                'avatar' => $socialUser->getAvatar(),
                'email_verified_at' => now(),
                'status' => 'active',
                'gdpr_consent' => true,
                'gdpr_consent_at' => now(),
            ]);

            if ($user->role === 'candidate') {
                $user->candidate()->create(['privacy_level' => 'public']);
            }

            event(new Registered($user));
        } else {
            $user->update([
                $field => $socialUser->getId(),
                'oauth_provider' => $provider,
            ]);
        }

        Auth::login($user);
        AuditLog::record('user.oauth_login', $user, [], ['provider' => $provider]);

        return $user;
    }

    public function logout(): void
    {
        if ($user = Auth::user()) {
            AuditLog::record('user.logout', $user);
        }
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }

    private function recordLogin(User $user, bool $success, ?string $reason = null): void
    {
        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'success' => $success,
            'failure_reason' => $reason,
        ]);
    }
}
