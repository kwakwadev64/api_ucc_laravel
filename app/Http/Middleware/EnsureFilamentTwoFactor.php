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

        if (!$user) {
            return $next($request);
        }

        // Adresse personnalisée du panel Filament.
        $panelPath = '/fc-b8239c_5239-06f1_1ac4-5244_f9c9-e765';

        // Identifier les requêtes classiques du panel.
        $isFilamentRoute = $request->routeIs('filament.admin.*');

        // Identifier les requêtes Livewire provenant du panel.
        $refererPath = parse_url(
            (string) $request->headers->get('referer'),
            PHP_URL_PATH
        ) ?: '';

        $isFilamentLivewire = $request->routeIs('livewire.update')
            && str_starts_with($refererPath, $panelPath);

        if (!$isFilamentRoute && !$isFilamentLivewire) {
            return $next($request);
        }

        // Autoriser la page de configuration et de vérification 2FA.
        $isTwoFactorPage = $request->routeIs(
            'filament.admin.pages.two-factor-authentication'
        ) || (
            $isFilamentLivewire
            && str_ends_with(
                rtrim($refererPath, '/'),
                '/two-factor-authentication'
            )
        );

        if ($isTwoFactorPage) {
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
