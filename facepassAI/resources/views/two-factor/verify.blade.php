<x-app-layout>
    <x-slot name="header">
        <h1 style="font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.02em; margin: 0;">
            Vérification en deux étapes
        </h1>
        <p class="text-soft" style="margin: 6px 0 0;">
            Entrez le code généré par votre application d'authentification.
        </p>
    </x-slot>

    <div style="max-width: 420px; margin: 0 auto;">
        <div class="card" style="padding: 32px;">

            <div style="text-align: center; margin-bottom: 28px;">
                <div style="width: 64px; height: 64px; border-radius: 16px;
                            background: rgba(99,102,241,0.15); border: 1px solid rgba(99,102,241,0.3);
                            display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <svg width="28" height="28" fill="none" stroke="#a5b4fc" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                    </svg>
                </div>
                <p style="color: #94a3b8; font-size: 14px; margin: 0;">
                    Ouvrez <strong style="color: #e2e8f0;">Google Authenticator</strong> ou <strong style="color: #e2e8f0;">Authy</strong>
                    et entrez le code à 6 chiffres pour <strong style="color: #e2e8f0;">FacePass AI</strong>.
                </p>
            </div>

            <form method="POST" action="{{ route('two-factor.verify') }}">
                @csrf
                <input type="text" name="code" inputmode="numeric" maxlength="6"
                       placeholder="000000" autocomplete="one-time-code"
                       class="input-dark" style="letter-spacing: 0.3em; text-align: center;
                              font-size: 24px; font-weight: 700;"
                       autofocus value="{{ old('code') }}">
                @error('code')
                    <p class="error-text">{{ $message }}</p>
                @enderror

                <button type="submit" class="btn-primary"
                        style="width: 100%; justify-content: center; margin-top: 20px;">
                    Vérifier
                </button>
            </form>

        </div>
    </div>
</x-app-layout>
