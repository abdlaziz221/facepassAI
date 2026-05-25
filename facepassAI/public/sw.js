/**
 * FacePass AI — Service Worker
 * Sprint 7 — PWA
 *
 * Stratégie :
 *   - Fichiers statiques (CSS/JS/fonts) : Cache First
 *   - Pages HTML / API  : Network First (avec fallback cache)
 *   - Le kiosque /pointer est pré-caché pour fonctionner offline
 */

const CACHE_NAME = 'facepass-v1';
const OFFLINE_URL = '/pointer';

// Ressources à pré-cacher au moment de l'installation
const PRECACHE_URLS = [
    '/',
    '/dashboard',
    '/pointer',
    '/manifest.json',
];

// ─── Installation ──────────────────────────────────────────────────────────
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(PRECACHE_URLS))
    );
    self.skipWaiting();
});

// ─── Activation ───────────────────────────────────────────────────────────
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

// ─── Fetch ────────────────────────────────────────────────────────────────
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Ne pas intercepter les API tierces ni les ws://
    if (request.method !== 'GET') return;
    if (!url.origin.includes(self.location.origin)) return;
    // Ne pas mettre en cache le stream SSE
    if (url.pathname.includes('/notifications/stream')) return;

    // Fichiers statiques (build assets) → Cache First
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(request).then(cached => cached || fetch(request).then(response => {
                const clone = response.clone();
                caches.open(CACHE_NAME).then(cache => cache.put(request, clone));
                return response;
            }))
        );
        return;
    }

    // Pages HTML → Network First, fallback vers /pointer si offline
    event.respondWith(
        fetch(request)
            .then(response => {
                // Mettre en cache les réponses OK
                if (response.ok) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(request, clone));
                }
                return response;
            })
            .catch(() =>
                caches.match(request).then(cached =>
                    cached || caches.match(OFFLINE_URL)
                )
            )
    );
});

// ─── Background Sync — rejouer la queue offline ───────────────────────────
self.addEventListener('sync', (event) => {
    if (event.tag === 'sync-pointages') {
        // La logique de sync est dans le JS du kiosque (localStorage)
        // Ici on notifie juste le client
        self.clients.matchAll().then(clients =>
            clients.forEach(client => client.postMessage({ type: 'SYNC_POINTAGES' }))
        );
    }
});
