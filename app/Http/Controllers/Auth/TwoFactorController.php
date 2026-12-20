<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function showSetup(): \Illuminate\View\View
    {
        $user = Auth::user();
        $secret = $this->google2fa->generateSecretKey();
        session(['2fa_secret' => $secret]);

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        return view('auth.2fa-setup', compact('secret', 'qrCodeUrl'));
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|size:6']);

        $secret = session('2fa_secret');
        $valid = $this->google2fa->verifyKey($secret, $request->code);

        if (!$valid) {
            return back()->with('error', __('2fa.invalid_code'));
        }

        $user = Auth::user();
        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ]);

        session()->forget('2fa_secret');

        return redirect()->to($this->dashboardUrl($user))
            ->with('success', __('2fa.enabled'))
            ->with('recovery_codes', $recoveryCodes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => 'required|current_password']);

        Auth::user()->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
        ]);

        return back()->with('success', __('2fa.disabled'));
    }

    public function challenge(): \Illuminate\View\View
    {
        abort_unless(session()->has('2fa_user_id'), 403);
        return view('auth.2fa-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string']);

        $userId = session('2fa_user_id');
        $user = User::findOrFail($userId);
        $secret = decrypt($user->two_factor_secret);

        $valid = $this->google2fa->verifyKey($secret, $request->code);

        if (!$valid) {
            // Check recovery codes
            $codes = $user->two_factor_recovery_codes ?? [];
            if (!in_array($request->code, $codes)) {
                return back()->with('error', __('2fa.invalid_code'));
            }
            // Invalidate used recovery code
            $user->update([
                'two_factor_recovery_codes' => array_values(array_diff($codes, [$request->code])),
            ]);
        }

        session()->forget('2fa_user_id');
        Auth::login($user);

        return redirect()->intended($this->dashboardUrl($user));
    }

    private function dashboardUrl(User $user): string
    {
        return match ($user->role) {
            'recruiter' => route('recruiter.dashboard'),
            'admin', 'super_admin' => route('admin.dashboard'),
            default => route('candidate.dashboard'),
        };
    }

    private function generateRecoveryCodes(): array
    {
        return array_map(fn () => \Str::upper(\Str::random(4)) . '-' . \Str::upper(\Str::random(4)), range(1, 8));
    }
}
