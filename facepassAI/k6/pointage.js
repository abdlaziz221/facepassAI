/**
 * Sprint 7 US-114 — Test de charge : pointage simultané
 *
 * Objectif : valider >= 50 requêtes de pointage simultanées sans erreur.
 *
 * Usage :
 *   k6 run k6/pointage.js
 *   k6 run --vus 50 --duration 30s k6/pointage.js
 *
 * Pré-requis : k6 installé (https://grafana.com/docs/k6/latest/set-up/install-k6/)
 * Le serveur Laravel doit tourner sur BASE_URL (voir variable d'env ci-dessous).
 */

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

// ── Métriques personnalisées ──────────────────────────────────────────────────
const errorRate   = new Rate('errors');
const pointageDuration = new Trend('pointage_duration_ms', true);

// ── Configuration du test ─────────────────────────────────────────────────────
export const options = {
    scenarios: {
        // Scénario 1 : montée en charge progressive
        ramping: {
            executor: 'ramping-vus',
            startVUs: 1,
            stages: [
                { duration: '30s', target: 25 },  // montée à 25 VUs
                { duration: '30s', target: 50 },  // pic à 50 VUs simultanés
                { duration: '30s', target: 50 },  // maintien
                { duration: '15s', target: 0  },  // descente
            ],
            gracefulRampDown: '10s',
        },
    },
    thresholds: {
        // 95e percentile < 2 s
        http_req_duration: ['p(95)<2000'],
        // Moins de 1 % d'erreurs
        errors: ['rate<0.01'],
        // Durée du pointage < 3 s
        pointage_duration_ms: ['p(95)<3000'],
    },
};

// ── Variables d'environnement ─────────────────────────────────────────────────
const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';

// ── Scénario principal ────────────────────────────────────────────────────────
export default function () {
    // 1. GET page kiosque (charge HTML + assets)
    const kioskRes = http.get(`${BASE_URL}/pointer`, {
        tags: { name: 'kiosque' },
    });

    check(kioskRes, {
        'kiosque status 200': (r) => r.status === 200,
        'kiosque contient camera': (r) => r.body.includes('camera') || r.body.includes('pointer'),
    });

    errorRate.add(kioskRes.status !== 200);
    sleep(0.5);

    // 2. POST pointage biométrique (simulation : envoi d'une image fictive)
    //    En environnement réel, remplacer par une vraie photo base64.
    const payload = {
        type: 'arrivee',
        // Image 1x1 pixel PNG valide (base64) pour déclencher le pipeline
        photo: http.file(
            new Uint8Array([
                0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a,
                0x00, 0x00, 0x00, 0x0d, 0x49, 0x48, 0x44, 0x52,
                0x00, 0x00, 0x00, 0x01, 0x00, 0x00, 0x00, 0x01,
                0x08, 0x02, 0x00, 0x00, 0x00, 0x90, 0x77, 0x53,
                0xde, 0x00, 0x00, 0x00, 0x0c, 0x49, 0x44, 0x41,
                0x54, 0x08, 0xd7, 0x63, 0xf8, 0xcf, 0xc0, 0x00,
                0x00, 0x00, 0x02, 0x00, 0x01, 0xe2, 0x21, 0xbc,
                0x33, 0x00, 0x00, 0x00, 0x00, 0x49, 0x45, 0x4e,
                0x44, 0xae, 0x42, 0x60, 0x82,
            ]),
            'test.png',
            'image/png'
        ),
    };

    // Récupérer le CSRF token depuis la page kiosque
    const csrfToken = kioskRes.html().find('meta[name="csrf-token"]').attr('content') || '';

    const startTs = Date.now();
    const postRes = http.post(
        `${BASE_URL}/pointages`,
        payload,
        {
            headers: { 'X-CSRF-TOKEN': csrfToken },
            tags: { name: 'pointage_store' },
        }
    );
    pointageDuration.add(Date.now() - startTs);

    // On accepte 422 (pas de visage) et 429 (trop de tentatives) comme attendus
    // car on n'envoie pas une vraie photo — seul un 500 serait un vrai problème.
    check(postRes, {
        'pointage pas de 500': (r) => r.status !== 500,
        'pointage pas de 503': (r) => r.status !== 503,
    });

    errorRate.add(postRes.status === 500 || postRes.status === 503);
    sleep(1);
}

// ── Résumé de fin de test ─────────────────────────────────────────────────────
export function handleSummary(data) {
    return {
        'k6/rapport-charge.json': JSON.stringify(data, null, 2),
        stdout: textSummary(data, { indent: ' ', enableColors: true }),
    };
}

function textSummary(data, opts) {
    const indent = opts.indent || '';
    const lines = [
        `\n${indent}=== Rapport de charge FacePass AI ===`,
        `${indent}VUs max         : ${data.options?.scenarios?.ramping?.stages?.[2]?.target ?? 50}`,
        `${indent}Requêtes totales: ${data.metrics?.http_reqs?.values?.count ?? 'n/a'}`,
        `${indent}Durée p95       : ${Math.round(data.metrics?.http_req_duration?.values?.['p(95)'] ?? 0)} ms`,
        `${indent}Taux d'erreur   : ${((data.metrics?.errors?.values?.rate ?? 0) * 100).toFixed(2)} %`,
        `${indent}=====================================\n`,
    ];
    return lines.join('\n');
}
