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

        {{-- Bannière offline + file d'attente --}}
        <div id="offline-form-alert" style="display:none; margin-bottom:16px; padding:12px 16px;
             background:rgba(180,83,9,0.12); border:1px solid rgba(180,83,9,0.35);
             border-radius:8px; color:#fde68a; font-size:13px; line-height:1.5;">
            📶 <strong>Hors ligne</strong> — votre demande sera mise en file d'attente et envoyée automatiquement dès le retour de la connexion.
        </div>

        {{-- Badge file d'attente --}}
        <div id="queue-banner" style="display:none; margin-bottom:16px; padding:12px 16px;
             background:rgba(99,102,241,0.12); border:1px solid rgba(99,102,241,0.35);
             border-radius:8px; color:#a5b4fc; font-size:13px; display:none;
             align-items:center; justify-content:space-between; gap:8px;">
            <span id="queue-text">📋 1 demande en attente de synchronisation</span>
            <button type="button" id="sync-now-btn" onclick="window.syncAbsenceQueue()"
                    style="background:rgba(99,102,241,0.3); border:none; color:#c7d2fe;
                           padding:4px 12px; border-radius:6px; font-size:12px; cursor:pointer;">
                Envoyer maintenant
            </button>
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
            const DRAFT_KEY = 'facepass_absence_draft';
            const QUEUE_KEY = 'facepass_absence_queue';
            const ACTION    = '{{ route('demandes-absence.store') }}';

            const form          = document.getElementById('absence-form');
            const motif         = document.getElementById('f-motif');
            const counter       = document.getElementById('motif-counter');
            const debut         = document.getElementById('f-date-debut');
            const fin           = document.getElementById('f-date-fin');
            const dureeLabel    = document.getElementById('duree-label');
            const offlineAlert  = document.getElementById('offline-form-alert');
            const queueBanner   = document.getElementById('queue-banner');
            const queueText     = document.getElementById('queue-text');
            const submitBtn     = document.getElementById('submit-btn');
            const submitText    = document.getElementById('submit-text');
            const submitSpinner = document.getElementById('submit-spinner');

            // ── Compteur motif ─────────────────────────────────────────────
            function updateCounter() {
                const len = motif.value.length;
                counter.textContent = len + ' / 500';
                counter.style.color = len >= 490 ? '#fca5a5' : len >= 450 ? '#fde68a' : '#6b7280';
            }
            motif.addEventListener('input', updateCounter);
            updateCounter();

            // ── Calcul durée ───────────────────────────────────────────────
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

            // ── Brouillon localStorage ─────────────────────────────────────
            function saveDraft() {
                try {
                    localStorage.setItem(DRAFT_KEY, JSON.stringify({
                        date_debut: debut.value, date_fin: fin.value, motif: motif.value
                    }));
                } catch (_) {}
            }
            [debut, fin, motif].forEach(el => el.addEventListener('input', saveDraft));

            @if (!old('motif'))
            try {
                const draft = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
                if (draft) {
                    if (draft.date_debut) debut.value = draft.date_debut;
                    if (draft.date_fin)   fin.value   = draft.date_fin;
                    if (draft.motif)      motif.value = draft.motif;
                    updateCounter(); updateDuree();
                }
            } catch (_) {}
            @endif

            // ── File d'attente offline ─────────────────────────────────────
            function getQueue()       { try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); } catch (_) { return []; } }
            function saveQueue(q)     { try { localStorage.setItem(QUEUE_KEY, JSON.stringify(q)); } catch (_) {} }
            function getCsrf()        { const m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }

            function updateQueueBanner() {
                const q = getQueue();
                if (q.length === 0) {
                    queueBanner.style.display = 'none';
                } else {
                    queueBanner.style.display = 'flex';
                    queueText.textContent = `📋 ${q.length} demande(s) en attente de synchronisation`;
                }
            }

            function enqueue(item) {
                const q = getQueue();
                q.push({ ...item, queued_at: new Date().toISOString() });
                saveQueue(q);
                updateQueueBanner();
            }

            // Envoi d'un item de la file vers le serveur (JSON)
            async function sendItem(item) {
                const csrf = getCsrf();
                const resp = await fetch(ACTION, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        _token:     csrf,
                        date_debut: item.date_debut,
                        date_fin:   item.date_fin,
                        motif:      item.motif,
                    }),
                });
                if (resp.status === 419) throw new Error('csrf_expired');
                if (!resp.ok)           throw new Error('http_' + resp.status);
                return resp.json();
            }

            // Synchronise toute la file
            window.syncAbsenceQueue = async function () {
                const q = getQueue();
                if (!q.length || !navigator.onLine) return;

                let ok = 0, fail = 0, csrfExpired = false;
                const remaining = [];

                for (const item of q) {
                    try {
                        await sendItem(item);
                        ok++;
                    } catch (e) {
                        if (e.message === 'csrf_expired') { csrfExpired = true; remaining.push(item); }
                        else { fail++; remaining.push(item); }
                    }
                }

                saveQueue(remaining);
                updateQueueBanner();

                if (ok > 0) {
                    try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
                    if (typeof window.showToast === 'function')
                        window.showToast(`✅ ${ok} demande(s) envoyée(s) avec succès !`, 'success');
                }
                if (csrfExpired) {
                    if (typeof window.showToast === 'function')
                        window.showToast('⚠️ Session expirée — rechargez la page et réessayez.', 'warning');
                } else if (fail > 0) {
                    if (typeof window.showToast === 'function')
                        window.showToast(`❌ ${fail} demande(s) non envoyée(s) — réessai au prochain retour réseau.`, 'error');
                }
            };

            // Lancer la sync automatiquement au retour en ligne
            window.addEventListener('online', function () {
                offlineAlert.style.display = 'none';
                window.syncAbsenceQueue();
            });
            window.addEventListener('offline', function () {
                offlineAlert.style.display = 'block';
            });
            offlineAlert.style.display = navigator.onLine ? 'none' : 'block';

            // Tentative de sync au chargement si en ligne et file non vide
            if (navigator.onLine && getQueue().length > 0) {
                window.syncAbsenceQueue();
            }
            updateQueueBanner();

            // ── Soumission ─────────────────────────────────────────────────
            form.addEventListener('submit', function (e) {
                if (!navigator.onLine) {
                    e.preventDefault();
                    // Validation basique côté client avant mise en file
                    const d1 = debut.value, d2 = fin.value, m = motif.value.trim();
                    if (!d1 || !d2 || !m || m.length < 5) {
                        offlineAlert.innerHTML = '⚠️ Remplissez tous les champs (motif ≥ 5 caractères) avant de continuer hors ligne.';
                        offlineAlert.style.display = 'block';
                        return;
                    }
                    enqueue({ date_debut: d1, date_fin: d2, motif: m });
                    offlineAlert.innerHTML = '✅ <strong>Demande mise en file d\'attente</strong> — elle sera envoyée automatiquement dès le retour de la connexion.';
                    offlineAlert.style.background = 'rgba(16,185,129,0.12)';
                    offlineAlert.style.borderColor = 'rgba(16,185,129,0.35)';
                    offlineAlert.style.color = '#6ee7b7';
                    offlineAlert.style.display = 'block';
                    // Réinitialiser le formulaire
                    form.reset();
                    try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
                    updateCounter(); updateDuree();
                    return;
                }
                // En ligne : soumission normale
                submitBtn.disabled = true;
                submitText.style.display = 'none';
                submitSpinner.style.display = 'inline-flex';
                try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
            });
        })();
        </script>
        <style>
        @keyframes spin { to { transform: rotate(360deg); } }
        </style>
    </div>
</x-app-layout>
