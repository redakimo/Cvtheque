<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackLastActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            $cacheKey = "user_last_activity_{$user->id}";
            if (!Cache::has($cacheKey)) {
                Cache::put($cacheKey, now(), 60);
                if ($user->isCandidate() && $user->candidate) {
                    $user->candidate->update(['last_active_at' => now()]);
                }
            }
        }
        return $next($request);
    }
}
