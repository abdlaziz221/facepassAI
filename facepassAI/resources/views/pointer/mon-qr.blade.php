<x-app-layout>
    <x-slot name="header">
        <h1 style="font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.02em; margin: 0;">
            Mon QR Code de pointage
        </h1>
        <p class="text-soft" style="margin: 6px 0 0;">
            Présentez ce code au kiosque pour pointer rapidement.
        </p>
    </x-slot>

    <div style="max-width: 420px; margin: 0 auto; text-align: center;">
        <div class="card" style="padding: 36px;">

            <div style="font-weight: 700; color: white; font-size: 18px; margin-bottom: 4px;">
                {{ $profile->user->name ?? '—' }}
            </div>
            <div style="color: #64748b; font-size: 13px; margin-bottom: 24px;">
                {{ $profile->matricule ?? '—' }} · {{ $profile->poste ?? '—' }}
            </div>

            {{-- QR code --}}
            <div style="background: white; border-radius: 16px; padding: 20px; display: inline-block; margin-bottom: 24px;">
                {!! QrCode::size(200)->generate($qrData) !!}
            </div>

            <p style="color: #94a3b8; font-size: 12px; margin: 0 0 20px;">
                Ce QR code est personnel et unique. Ne le partagez pas.
            </p>

            {{-- Lien direct vers le kiosque QR --}}
            <a href="{{ route('pointages.qr.create') }}?token={{ $token }}"
               target="_blank" class="btn-primary" style="justify-content: center; width: 100%;">
                Pointer avec ce QR
            </a>

        </div>
    </div>
</x-app-layout>
