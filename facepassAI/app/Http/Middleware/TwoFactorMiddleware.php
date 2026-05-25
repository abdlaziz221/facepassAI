<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sprint 7 — Middleware 2FA.
 *
 * Pour les administrateurs et gestionnaires dont le 2FA est activé,
 * redirige vers la page de vérification TOTP si la session ne porte
 * pas encore le marqueur `two_factor_verified`.
 *
 * À appliquer après le middleware `auth`.
 */
class TwoFactorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Seuls admin et gestionnaire ont le 2FA obligatoire
        $rolesRequis = [Role::Administrateur->value, Role::Gestionnaire->value];

        if (
            in_array($user->role?->value, $rolesRequis, true)
            && $user->google2fa_enabled
            && $user->google2fa_confirmed
            && ! $request->session()->get('two_factor_verified', false)
        ) {
            // Évite la boucle infinie sur la page de vérification elle-même
            if (! $request->routeIs('two-factor.verify', 'two-factor.verify.show', 'logout')) {
                return redirect()->route('two-factor.verify.show');
            }
        }

        return $next($request);
    }
}
