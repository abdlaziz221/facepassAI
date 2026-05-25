<x-app-layout>
    <x-slot name="header">
        <h1 style="font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.02em; margin: 0;">
            Activer l'authentification à 2 facteurs
        </h1>
        <p class="text-soft" style="margin: 6px 0 0;">
            Sécurisez votre compte avec une application TOTP (Google Authenticator, Authy…)
        </p>
    </x-slot>

    <div style="max-width: 480px; margin: 0 auto;">
        <div class="card" style="padding: 32px;">

            {{-- Étape 1 --}}
            <div style="margin-bottom: 28px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <span style="background: rgba(99,102,241,0.2); border: 1px solid rgba(99,102,241,0.4);
                                 color: #a5b4fc; border-radius: 999px; width: 28px; height: 28px;
                                 display: flex; align-items: center; justify-content: center;
                                 font-size: 13px; font-weight: 700; flex-shrink: 0;">1</span>
                    <span style="font-weight: 600; color: white; font-size: 15px;">
                        Scannez ce QR code
                    </span>
                </div>
                <p style="color: #94a3b8; font-size: 13px; margin: 0 0 20px;">
                    Ouvrez votre application d'authentification et scannez ce code.
                </p>
                <div style="background: white; border-radius: 12px; padding: 16px; display: inline-block;">
                    {!! QrCode::size(180)->generate($qrUrl) !!}
                </div>
            </div>

            <hr style="border: none; border-top: 1px solid rgba(255,255,255,0.07); margin: 0 0 28px;">

            {{-- Étape 2 --}}
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <span style="background: rgba(99,102,241,0.2); border: 1px solid rgba(99,102,241,0.4);
                                 color: #a5b4fc; border-radius: 999px; width: 28px; height: 28px;
                                 display: flex; align-items: center; justify-content: center;
                                 font-size: 13px; font-weight: 700; flex-shrink: 0;">2</span>
                    <span style="font-weight: 600; color: white; font-size: 15px;">
                        Entrez le code à 6 chiffres
                    </span>
                </div>
                <form method="POST" action="{{ route('two-factor.confirm') }}">
                    @csrf
                    <input type="text" name="code" inputmode="numeric" maxlength="6"
                           placeholder="000000" autocomplete="one-time-code"
                           class="input-dark" style="letter-spacing: 0.3em; text-align: center;
                                  font-size: 20px; font-weight: 700;"
                           value="{{ old('code') }}">
                    @error('code')
                        <p class="error-text">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 16px;">
                        Confirmer et activer
                    </button>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
