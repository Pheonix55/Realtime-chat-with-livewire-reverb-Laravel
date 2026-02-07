<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class UpdateLastOnline
{
    public function handle($request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (
                ! $user->last_online_at ||
                $user->last_online_at->lt(now()->subMinutes(2))
            ) {
                $user->forceFill([
                    'last_online_at' => now(),
                ])->saveQuietly();
            }
        }

        return $next($request);
    }
}
