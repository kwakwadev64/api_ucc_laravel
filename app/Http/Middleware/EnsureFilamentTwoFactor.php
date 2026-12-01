<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFilamentTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $request->routeIs(
            'filament.admin.pages.two-factor-authentication',
            'filament.admin.auth.logout'
        )) {
            return $next($request);
        }

        $twoFactorEnabled = !empty($user->google2fa_secret)
            && !empty($user->google2fa_enabled_at);

        $sessionKey = 'filament_2fa_verified_' . $user->getKey();

        $verified = $request->session()->get($sessionKey, false);

        if (!$twoFactorEnabled || !$verified) {
            return redirect()->route(
                'filament.admin.pages.two-factor-authentication'
            );
        }

        return $next($request);
    }
}
