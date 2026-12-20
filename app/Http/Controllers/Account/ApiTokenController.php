<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Jetons personnels pour l'API de la skill (capacité skill:use uniquement).
 * Le jeton n'est affiché qu'une fois, à sa création ; seule son empreinte
 * est conservée (Sanctum).
 */
class ApiTokenController extends Controller
{
    public const ABILITY = 'skill:use';

    public const MAX_TOKENS = 5;

    public function index(Request $request): View
    {
        return view('account.api-tokens', [
            'tokens' => $request->user()->tokens()->latest()->get(),
            'newToken' => session('new_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $user = $request->user();

        if ($user->tokens()->count() >= self::MAX_TOKENS) {
            return back()->withErrors(['name' => __('api_tokens.too_many', ['max' => self::MAX_TOKENS])]);
        }

        $token = $user->createToken($data['name'], [self::ABILITY], now()->addYear());

        return redirect()->route('account.api-tokens.index')
            ->with('new_token', $token->plainTextToken)
            ->with('success', __('api_tokens.created'));
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->firstOrFail()->delete();

        return back()->with('success', __('api_tokens.revoked'));
    }
}
