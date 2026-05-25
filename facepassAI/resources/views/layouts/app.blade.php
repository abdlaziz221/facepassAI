<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- PWA --}}
        <meta name="theme-color" content="#6366f1">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="FacePass AI">
        <link rel="manifest" href="/manifest.json">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">

        <title>{{ config('app.name', 'FacePass AI') }} — {{ $title ?? 'Espace de travail' }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @stack('styles')

        <style>
            html, body {
                background: #050609;
                color: #e5e7eb;
                min-height: 100vh;
                font-family: 'Figtree', system-ui, -apple-system, sans-serif;
                margin: 0;
            }

            /* === Backgrounds === */
            .bg-aurora {
                background:
                    radial-gradient(circle at 20% 0%, rgba(99, 102, 241, 0.18), transparent 50%),
                    radial-gradient(circle at 80% 100%, rgba(34, 211, 238, 0.10), transparent 50%),
                    #050609;
            }
            .bg-grid {
                background-image:
                    linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
                background-size: 48px 48px;
            }

            /* === Logo glow === */
            .logo-glow {
                filter: drop-shadow(0 0 14px rgba(99, 102, 241, 0.55))
                        drop-shadow(0 0 28px rgba(99, 102, 241, 0.25));
            }
            .scan-line { animation: scan 2.4s ease-in-out infinite; }
            @keyframes scan {
                0%, 100% { transform: translateY(-12px); opacity: 0.3; }
                50%      { transform: translateY(12px);  opacity: 0.95; }
            }
            .logo-eyes-pulse {
                animation: eyesPulse 1.8s ease-in-out infinite;
                transform-origin: center;
                transform-box: fill-box;
            }
            @keyframes eyesPulse {
                0%, 100% { opacity: 0.85; filter: brightness(1); }
                50%      { opacity: 1; filter: brightness(1.6) drop-shadow(0 0 6px #67e8f9); }
            }

            /* === Cartes glassmorphism === */
            .card {
                background: rgba(255, 255, 255, 0.025);
                border: 1px solid rgba(255, 255, 255, 0.06);
                border-radius: 16px;
                backdrop-filter: blur(12px);
                transition: border-color .2s, transform .15s;
            }
            .card:hover {
                border-color: rgba(99, 102, 241, 0.25);
            }
            .card-stat {
                padding: 24px;
            }
            .card-stat .label {
                font-size: 12px;
                color: #9ca3af;
                text-transform: uppercase;
                letter-spacing: 0.08em;
                font-weight: 600;
            }
            .card-stat .value {
                font-size: 32px;
                font-weight: 800;
                color: white;
                line-height: 1.1;
                margin-top: 8px;
                background: linear-gradient(135deg, #fff, #c7d2fe);
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
            }
            .card-stat .delta {
                font-size: 12px;
                margin-top: 8px;
                color: #6ee7b7;
            }

            /* === Inputs (formulaires sombres) === */
            .input-dark {
                background: rgba(0, 0, 0, 0.35);
                border: 1px solid rgba(255, 255, 255, 0.1);
                color: #ffffff;
                width: 100%;
                padding: 14px 16px;
                border-radius: 10px;
                font-size: 14px;
                font-family: inherit;
                outline: none;
                transition: all .2s;
            }
            .input-dark::placeholder { color: #6b7280; }
            .input-dark:hover {
                border-color: rgba(255, 255, 255, 0.16);
            }
            .input-dark:focus {
                border-color: rgba(129, 140, 248, 0.6);
                box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.14);
                background: rgba(0, 0, 0, 0.5);
            }
            .error-text { color: #fca5a5; font-size: 13px; margin-top: 6px; }

            /* === Bouton primaire === */
            .btn-primary {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 11px 20px;
                border-radius: 10px;
                background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
                color: white;
                font-weight: 600;
                font-size: 14px;
                border: none;
                cursor: pointer;
                box-shadow: 0 8px 24px rgba(99, 102, 241, 0.3);
                transition: transform .15s, box-shadow .2s;
                text-decoration: none;
            }
            .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 12px 32px rgba(99, 102, 241, 0.45); }
            .btn-secondary {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 11px 20px;
                border-radius: 10px;
                background: rgba(255, 255, 255, 0.04);
                border: 1px solid rgba(255, 255, 255, 0.08);
                color: #e5e7eb;
                font-weight: 500;
                font-size: 14px;
                text-decoration: none;
                transition: all .15s;
            }
            .btn-secondary:hover {
                background: rgba(255, 255, 255, 0.07);
                border-color: rgba(99, 102, 241, 0.3);
                color: white;
            }

            /* === Pill / badge === */
            .pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 10px;
                border-radius: 999px;
                background: rgba(99, 102, 241, 0.12);
                border: 1px solid rgba(99, 102, 241, 0.25);
                color: #c7d2fe;
                font-size: 11px;
                font-weight: 600;
                letter-spacing: 0.08em;
                text-transform: uppercase;
            }
            .pill-success {
                background: rgba(34, 197, 94, 0.12);
                border-color: rgba(34, 197, 94, 0.25);
                color: #86efac;
            }
            .pill-warning {
                background: rgba(234, 179, 8, 0.12);
                border-color: rgba(234, 179, 8, 0.25);
                color: #fde68a;
            }
            .pill-danger {
                background: rgba(239, 68, 68, 0.12);
                border-color: rgba(239, 68, 68, 0.25);
                color: #fca5a5;
            }

            /* === Liens & textes === */
            .link-muted { color: #9ca3af; text-decoration: none; transition: color .2s; }
            .link-muted:hover { color: #a5b4fc; }
            .text-muted { color: #6b7280; }
            .text-soft { color: #9ca3af; }

            /* === Section heading === */
            .section-title {
                font-size: 14px;
                font-weight: 600;
                color: #9ca3af;
                text-transform: uppercase;
                letter-spacing: 0.1em;
                margin: 32px 0 16px;
            }

            /* === Quick action === */
            .quick-action {
                display: flex;
                align-items: center;
                gap: 14px;
                padding: 16px;
                background: rgba(255,255,255,0.025);
                border: 1px solid rgba(255,255,255,0.06);
                border-radius: 12px;
                color: #e5e7eb;
                text-decoration: none;
                transition: all .15s;
            }
            .quick-action:hover {
                border-color: rgba(99, 102, 241, 0.4);
                background: rgba(99, 102, 241, 0.06);
                transform: translateY(-1px);
            }
            .quick-action .icon {
                width: 40px; height: 40px;
                border-radius: 10px;
                background: rgba(99, 102, 241, 0.15);
                display: flex; align-items: center; justify-content: center;
                color: #a5b4fc;
                flex-shrink: 0;
            }
            .quick-action .title { font-weight: 600; color: white; font-size: 14px; }
            .quick-action .subtitle { font-size: 12px; color: #6b7280; margin-top: 2px; }

            /* === Glass panel === */
            .glass {
                background: rgba(255, 255, 255, 0.03);
                border: 1px solid rgba(255, 255, 255, 0.07);
                backdrop-filter: blur(12px);
            }

            /* === CURSEUR FACE-TRACKER (suit la souris, style face detection) === */
            .cursor-tracker {
                position: fixed;
                top: 0; left: 0;
                width: 56px; height: 56px;
                pointer-events: none;
                z-index: 9999;
                transform: translate(-100px, -100px);
                opacity: 0;
                transition: opacity .25s ease;
                will-change: transform;
                filter: drop-shadow(0 0 10px rgba(99, 102, 241, 0.5));
            }
            .cursor-tracker.active { opacity: 1; }
            .cursor-tracker svg { width: 100%; height: 100%; overflow: visible; }
            .cursor-tracker .frame {
                animation: tracker-rotate 6s linear infinite;
                transform-origin: 28px 28px;
                transform-box: fill-box;
            }
            .cursor-tracker .pulse-ring {
                animation: tracker-pulse 1.6s ease-in-out infinite;
                transform-origin: 28px 28px;
                transform-box: fill-box;
            }
            @keyframes tracker-rotate {
                from { transform: rotate(0deg); }
                to   { transform: rotate(360deg); }
            }
            @keyframes tracker-pulse {
                0%, 100% { opacity: 0.25; transform: scale(1); }
                50%      { opacity: 0.6; transform: scale(1.18); }
            }
            @media (pointer: coarse) {
                .cursor-tracker { display: none !important; }
            }
        </style>
    </head>
    <body class="bg-aurora">

        {{-- Bannière hors-ligne --}}
        <div id="offline-banner" style="display:none; position:fixed; top:0; left:0; right:0; z-index:9998;
             background: linear-gradient(90deg,#b45309,#92400e); color:#fef3c7;
             font-size:13px; font-weight:600; text-align:center; padding:10px 16px;
             box-shadow: 0 2px 12px rgba(0,0,0,0.4);">
            ⚠️ Vous êtes hors ligne. Les actions seront disponibles au retour de la connexion.
        </div>

        {{-- Conteneur de toasts --}}
        <div id="toast-container" style="position:fixed; bottom:24px; right:24px; z-index:9999;
             display:flex; flex-direction:column; gap:10px; pointer-events:none;"></div>

        @include('layouts.navigation')

        <main style="max-width: 1280px; margin: 0 auto; padding: 32px;" class="bg-grid">
            @isset($header)
                <header style="margin-bottom: 32px;">
                    {{ $header }}
                </header>
            @endisset

            {{ $slot }}
        </main>

        {{-- Curseur face-tracker --}}
        <div class="cursor-tracker" id="cursor-tracker" aria-hidden="true">
            <svg viewBox="0 0 56 56" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="cur-grad-app" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%"  stop-color="#a5b4fc"/>
                        <stop offset="100%" stop-color="#67e8f9"/>
                    </linearGradient>
                </defs>
                <g class="frame">
                    <g fill="none" stroke="url(#cur-grad-app)" stroke-width="1.8" stroke-linecap="round">
                        <path d="M4 14 V4 H14" />
                        <path d="M42 4 H52 V14" />
                        <path d="M4 42 V52 H14" />
                        <path d="M42 52 H52 V42" />
                    </g>
                </g>
                <circle class="pulse-ring" cx="28" cy="28" r="14"
                        fill="none" stroke="url(#cur-grad-app)"
                        stroke-width="1" opacity="0.4"/>
                <circle cx="28" cy="28" r="2.2" fill="#67e8f9" opacity="0.95"/>
            </svg>
        </div>

        <script>
        /* ── Hors ligne / en ligne ─────────────────────────────────────── */
        (function () {
            const banner = document.getElementById('offline-banner');
            function sync() {
                const offline = !navigator.onLine;
                banner.style.display = offline ? 'block' : 'none';
                document.body.style.paddingTop = offline ? '40px' : '';
            }
            window.addEventListener('online',  sync);
            window.addEventListener('offline', sync);
            sync();
        })();

        /* ── Système de toasts ──────────────────────────────────────────── */
        window.showToast = function (message, type) {
            type = type || 'success';
            const colors = {
                success: { bg: 'rgba(16,185,129,0.15)', border: 'rgba(16,185,129,0.4)', text: '#6ee7b7', icon: '✓' },
                error:   { bg: 'rgba(239,68,68,0.15)',  border: 'rgba(239,68,68,0.4)',  text: '#fca5a5', icon: '✕' },
                info:    { bg: 'rgba(99,102,241,0.15)', border: 'rgba(99,102,241,0.4)', text: '#a5b4fc', icon: 'ℹ' },
                warning: { bg: 'rgba(245,158,11,0.15)', border: 'rgba(245,158,11,0.4)', text: '#fde68a', icon: '⚠' },
            };
            const c = colors[type] || colors.success;
            const el = document.createElement('div');
            el.style.cssText = `
                pointer-events: auto;
                background: ${c.bg}; border: 1px solid ${c.border}; color: ${c.text};
                padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 500;
                display: flex; align-items: flex-start; gap: 10px; max-width: 360px;
                box-shadow: 0 8px 24px rgba(0,0,0,0.4);
                backdrop-filter: blur(12px);
                animation: toastIn .25s ease-out;
                cursor: pointer;
            `;
            el.innerHTML = `<span style="flex-shrink:0;font-size:16px">${c.icon}</span><span>${message}</span>`;
            el.addEventListener('click', () => el.remove());
            document.getElementById('toast-container').appendChild(el);
            setTimeout(() => {
                el.style.animation = 'toastOut .3s ease-in forwards';
                setTimeout(() => el.remove(), 300);
            }, 5000);
        };

        /* Affiche les messages flash Laravel comme toasts */
        @if (session('success'))
            document.addEventListener('DOMContentLoaded', () => showToast(@json(session('success')), 'success'));
        @endif
        @if (session('error'))
            document.addEventListener('DOMContentLoaded', () => showToast(@json(session('error')), 'error'));
        @endif
        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', () =>
                showToast(@json($errors->first()), 'error')
            );
        @endif
        </script>
        <style>
        @keyframes toastIn  { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
        @keyframes toastOut { to   { opacity:0; transform:translateY(8px); } }
        </style>

        <script>
        /* ── Protection double-submit globale ───────────────────────────── */
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form').forEach(function (form) {
                // Ignorer les formulaires qui ont leur propre gestion (absence-form)
                if (form.id === 'absence-form') return;
                form.addEventListener('submit', function () {
                    const btn = form.querySelector('button[type=submit]');
                    if (!btn || btn.dataset.protecting) return;
                    btn.dataset.protecting = '1';
                    const orig = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" style="display:inline;animation:spin .75s linear infinite;vertical-align:middle;margin-right:4px"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M4 9a9 9 0 0115-4.5M20 15a9 9 0 01-15 4.5"/></svg>Envoi…';
                    // Ré-activer après 8 s (cas d'erreur de validation)
                    setTimeout(function () {
                        btn.disabled = false;
                        btn.innerHTML = orig;
                        delete btn.dataset.protecting;
                    }, 8000);
                });
            });
        });
        </script>

        <script>
        (function () {
            if (window.matchMedia('(pointer: coarse)').matches) return;
            const cursor = document.getElementById('cursor-tracker');
            if (!cursor) return;

            let mouseX = -100, mouseY = -100;
            let cursorX = -100, cursorY = -100;

            document.addEventListener('mousemove', (e) => {
                mouseX = e.clientX;
                mouseY = e.clientY;
                cursor.classList.add('active');
            }, { passive: true });

            document.addEventListener('mouseleave', () => {
                cursor.classList.remove('active');
            });

            function animate() {
                cursorX += (mouseX - cursorX) * 0.18;
                cursorY += (mouseY - cursorY) * 0.18;
                cursor.style.transform = `translate(${cursorX - 28}px, ${cursorY - 28}px)`;
                requestAnimationFrame(animate);
            }
            animate();
        })();
        </script>

        @stack('scripts')

        {{-- Service Worker PWA --}}
        <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js', { scope: '/' })
                    .then(reg => {
                        // Écouter les messages du SW (ex : sync pointages)
                        navigator.serviceWorker.addEventListener('message', e => {
                            if (e.data && e.data.type === 'SYNC_POINTAGES') {
                                if (window.syncQueue) window.syncQueue();
                            }
                        });
                    })
                    .catch(err => console.warn('SW registration failed:', err));
            });
        }
        </script>
    </body>
</html>
