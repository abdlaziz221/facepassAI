<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;

/**
 * Sprint 7 — Authentification à deux facteurs (TOTP).
 *
 * Flux :
 *   1. setup()   → génère la clé secrète, affiche le QR
 *   2. confirm() → vérifie le code, active le 2FA
 *   3. verify()  → POST du code après connexion (middleware 2fa.check)
 *   4. disable() → désactive le 2FA
 */
class TwoFactorController extends Controller
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA;
    }

    // ─── Activation ──────────────────────────────────────────────────────────

    /**
     * Page de configuration : génère un QR si pas encore de clé.
     */
    public function setup(Request $request): View
    {
        $user = $request->user();

        if (! $user->google2fa_secret) {
            $secret = $this->google2fa->generateSecretKey();
            $user->update(['google2fa_secret' => $secret]);
        }

        $qrUrl = $this->google2fa->getQRCodeUrl(
            config('app.name', 'FacePass AI'),
            $user->email,
            $user->google2fa_secret
        );

        return view('two-factor.setup', compact('qrUrl'));
    }

    /**
     * Confirmation du code TOTP → activation définitive.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $user  = $request->user();
        $valid = $this->google2fa->verifyKey($user->google2fa_secret, $request->input('code'));

        if (! $valid) {
            return back()->withErrors(['code' => 'Code incorrect. Réessayez.']);
        }

        $user->update([
            'google2fa_enabled'   => true,
            'google2fa_confirmed' => true,
        ]);

        return redirect()->route('profile.edit')
            ->with('success', 'Authentification à deux facteurs activée avec succès.');
    }

    /**
     * Désactivation du 2FA (avec confirmation du mot de passe).
     */
    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $request->user()->update([
            'google2fa_secret'    => null,
            'google2fa_enabled'   => false,
            'google2fa_confirmed' => false,
        ]);

        return redirect()->route('profile.edit')
            ->with('success', 'Authentification à deux facteurs désactivée.');
    }

    // ─── Vérification post-login ──────────────────────────────────────────────

    /**
     * Formulaire de saisie du code TOTP après connexion.
     */
    public function showVerify(): View
    {
        return view('two-factor.verify');
    }

    /**
     * Vérification du code TOTP → accès autorisé ou refus.
     */
    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $user  = $request->user();
        $valid = $this->google2fa->verifyKey($user->google2fa_secret, $request->input('code'));

        if (! $valid) {
            return back()->withErrors(['code' => 'Code incorrect. Vérifiez votre application TOTP.']);
        }

        // Marque la session comme 2FA validée
        $request->session()->put('two_factor_verified', true);

        return redirect()->intended(route('dashboard'));
    }
}
