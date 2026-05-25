<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('dashboard') }}" class="link-muted" style="font-size: 13px;">← Retour au tableau de bord</a>
        <h1 style="font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.02em; margin: 8px 0 4px;">
            Nouvelle demande d'absence
        </h1>
        <p class="text-soft" style="margin: 0;">
            Indiquez la période souhaitée et le motif de votre absence. Votre demande sera transmise à un gestionnaire.
        </p>
    </x-slot>

    <div class="glass" style="padding: 32px; border-radius: 16px; max-width: 640px;">

        @if ($errors->has('profile'))
            <div style="margin-bottom: 20px; padding: 12px 16px; background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); border-radius: 8px; color: #fca5a5; font-size: 14px;">
                {{ $errors->first('profile') }}
            </div>
        @endif

        {{-- Alerte hors-ligne --}}
        <div id="offline-form-alert" style="display:none; margin-bottom:16px; padding:12px 16px;
             background:rgba(180,83,9,0.12); border:1px solid rgba(180,83,9,0.35);
             border-radius:8px; color:#fde68a; font-size:13px;">
            ⚠️ Vous semblez être hors ligne. Votre saisie est sauvegardée localement — soumettez dès que la connexion revient.
        </div>

        <form id="absence-form" method="POST" action="{{ route('demandes-absence.store') }}"
              style="display: flex; flex-direction: column; gap: 18px;">
            @csrf

            {{-- Période --}}
            <div>
                <label style="display: block; font-size: 14px; font-weight: 600; color: white; margin-bottom: 12px;">
                    Période demandée
                </label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div>
                        <label style="display: block; font-size: 13px; color: #9ca3af; margin-bottom: 6px;">
                            Date de début
                        </label>
                        <input type="date" name="date_debut" id="f-date-debut"
                               value="{{ old('date_debut') }}"
                               min="{{ now()->format('Y-m-d') }}"
                               required class="input-dark">
                        @error('date_debut') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; color: #9ca3af; margin-bottom: 6px;">
                            Date de fin
                        </label>
                        <input type="date" name="date_fin" id="f-date-fin"
                               value="{{ old('date_fin') }}"
                               min="{{ now()->format('Y-m-d') }}"
                               required class="input-dark">
                        @error('date_fin') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>
                {{-- Durée calculée dynamiquement --}}
                <p id="duree-label" style="font-size: 12px; color: #6b7280; margin-top: 8px;">
                    La date de fin doit être égale ou postérieure à la date de début.
                </p>
            </div>

            {{-- Motif --}}
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <label style="font-size: 14px; font-weight: 600; color: white;">
                        Motif <span style="color: #ef4444;">*</span>
                    </label>
                    <span id="motif-counter" style="font-size:12px; color:#6b7280;">0 / 500</span>
                </div>
                <textarea name="motif" id="f-motif" rows="4" required minlength="5" maxlength="500"
                          class="input-dark"
                          placeholder="Exemple : Congé annuel, événement familial, formation externe…">{{ old('motif') }}</textarea>
                <p style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                    Entre 5 et 500 caractères. Soyez précis(e) pour faciliter la validation.
                </p>
                @error('motif') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            {{-- Info statut --}}
            <div style="padding: 12px 14px; background: rgba(34,211,238,0.08); border: 1px solid rgba(34,211,238,0.25); border-radius: 8px; color: #67e8f9; font-size: 13px;">
                ℹ️ Votre demande sera enregistrée avec le statut <strong>« en attente »</strong>. Un gestionnaire la validera ou la refusera et vous serez notifié(e) par la suite.
            </div>

            {{-- Boutons --}}
            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 8px;">
                <a href="{{ route('dashboard') }}" class="btn-secondary">Annuler</a>
                <button type="submit" id="submit-btn" class="btn-primary">
                    <span id="submit-text">Envoyer la demande</span>
                    <span id="submit-spinner" style="display:none">
                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"
                             style="animation: spin .75s linear infinite">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M4 9a9 9 0 0115-4.5M20 15a9 9 0 01-15 4.5"/>
                        </svg>
                        Envoi…
                    </span>
                </button>
            </div>
        </form>

        <script>
        (function () {
            const STORE_KEY = 'facepass_absence_draft';
            const form      = document.getElementById('absence-form');
            const motif     = document.getElementById('f-motif');
            const counter   = document.getElementById('motif-counter');
            const debut     = document.getElementById('f-date-debut');
            const fin       = document.getElementById('f-date-fin');
            const dureeLabel = document.getElementById('duree-label');
            const offlineAlert = document.getElementById('offline-form-alert');
            const submitBtn    = document.getElementById('submit-btn');
            const submitText   = document.getElementById('submit-text');
            const submitSpinner = document.getElementById('submit-spinner');

            // ── Compteur motif ───────────────────────────────────────────
            function updateCounter() {
                const len = motif.value.length;
                counter.textContent = len + ' / 500';
                counter.style.color = len >= 490 ? '#fca5a5' : len >= 450 ? '#fde68a' : '#6b7280';
            }
            motif.addEventListener('input', updateCounter);
            updateCounter();

            // ── Calcul durée ─────────────────────────────────────────────
            function updateDuree() {
                if (!debut.value || !fin.value) {
                    dureeLabel.textContent = 'La date de fin doit être égale ou postérieure à la date de début.';
                    dureeLabel.style.color = '#6b7280';
                    return;
                }
                const d1 = new Date(debut.value), d2 = new Date(fin.value);
                const diff = Math.round((d2 - d1) / 86400000) + 1;
                if (diff < 1) {
                    dureeLabel.textContent = '⚠ La date de fin doit être après la date de début.';
                    dureeLabel.style.color = '#fca5a5';
                } else {
                    dureeLabel.textContent = `Durée : ${diff} jour(s) calendaire(s)`;
                    dureeLabel.style.color = '#6ee7b7';
                }
            }
            debut.addEventListener('change', updateDuree);
            fin.addEventListener('change', updateDuree);
            updateDuree();

            // ── Sauvegarde locale ─────────────────────────────────────────
            function saveDraft() {
                try {
                    localStorage.setItem(STORE_KEY, JSON.stringify({
                        date_debut: debut.value, date_fin: fin.value, motif: motif.value
                    }));
                } catch (_) {}
            }
            [debut, fin, motif].forEach(el => el.addEventListener('input', saveDraft));

            // Restaurer le brouillon si disponible et que les champs sont vides
            @if (!old('motif'))
            try {
                const draft = JSON.parse(localStorage.getItem(STORE_KEY) || 'null');
                if (draft) {
                    if (draft.date_debut) debut.value = draft.date_debut;
                    if (draft.date_fin)   fin.value   = draft.date_fin;
                    if (draft.motif)      motif.value = draft.motif;
                    updateCounter();
                    updateDuree();
                }
            } catch (_) {}
            @endif

            // ── Indicateur hors-ligne ─────────────────────────────────────
            function syncOffline() {
                offlineAlert.style.display = navigator.onLine ? 'none' : 'block';
            }
            window.addEventListener('online',  syncOffline);
            window.addEventListener('offline', syncOffline);
            syncOffline();

            // ── Protection double-submit ──────────────────────────────────
            form.addEventListener('submit', function (e) {
                if (!navigator.onLine) {
                    e.preventDefault();
                    offlineAlert.style.display = 'block';
                    offlineAlert.textContent = '❌ Impossible d\'envoyer : vous êtes hors ligne. Votre saisie est sauvegardée.';
                    return;
                }
                submitBtn.disabled = true;
                submitText.style.display = 'none';
                submitSpinner.style.display = 'inline-flex';
                // Nettoyer le brouillon dès la soumission
                try { localStorage.removeItem(STORE_KEY); } catch (_) {}
            });
        })();
        </script>
        <style>
        @keyframes spin { to { transform: rotate(360deg); } }
        </style>
    </div>
</x-app-layout>
