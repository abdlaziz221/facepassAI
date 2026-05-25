# Audit Sécurité — Sprint 7

Date : 2026-05-25  
Auditeur : Souleymane Sirima Mbodj  
Application : FacePass AI (Laravel 12, PHP 8.2+)

---

## 1. Protection CSRF

| Point de vérification | Résultat | Note |
|---|---|---|
| Formulaire login (`/login`) | ✅ PASS | Token CSRF présent via `@csrf` |
| Formulaire enregistrement (`/register`) | ✅ PASS | `@csrf` présent |
| Formulaire pointage manuel (`/pointages/manuel`) | ✅ PASS | `@csrf` présent |
| Formulaire demande d'absence | ✅ PASS | `@csrf` présent |
| Formulaire gestion horaires | ✅ PASS | `@csrf` présent |
| Route AJAX `/pointages` (kiosque) | ✅ PASS | Header `X-CSRF-TOKEN` depuis `<meta name="csrf-token">` |
| Middleware `VerifyCsrfToken` actif | ✅ PASS | Activé par défaut dans Laravel 12 web middleware group |

**Conclusion** : Tous les formulaires POST/PUT/DELETE intègrent la protection CSRF. Aucune route n'est exclue sans justification.

---

## 2. Échappement XSS (Blade)

| Point de vérification | Résultat | Note |
|---|---|---|
| Affichage des noms utilisateurs | ✅ PASS | `{{ $user->name }}` — double-accolades = auto-escape |
| Affichage des matricules | ✅ PASS | `{{ $profil->matricule }}` |
| Affichage des motifs manuels | ✅ PASS | `{{ $pointage->motif_manuel }}` |
| Messages flash (`session('success')`) | ✅ PASS | Affichés avec `{{ }}` |
| Contenu dynamique Alpine.js | ✅ PASS | `x-text` = échappe automatiquement le HTML |
| Utilisation de `{!! !!}` (raw) | ✅ PASS | Aucune utilisation non justifiée dans les vues métier |

**Conclusion** : Aucune surface XSS identifiée. La directive `{{ }}` de Blade appelle `htmlspecialchars()` automatiquement.

---

## 3. Injection SQL

| Point de vérification | Résultat | Note |
|---|---|---|
| Requêtes Eloquent (ORM) | ✅ PASS | Toutes les requêtes passent par Eloquent/QueryBuilder avec paramètres liés |
| `whereRaw()` dans `PointageController` | ✅ PASS | `->whereRaw('1 = 0')` — valeur littérale, pas d'entrée utilisateur |
| `selectRaw()` dans `PointageQueryService` | ✅ PASS | `selectRaw('type, COUNT(*) as n')` — pas d'entrée utilisateur |
| `selectRaw()` dans `DashboardController` | ✅ PASS | `selectRaw('COUNT(DISTINCT DATE(created_at)) as n')` — pas d'entrée |
| Filtres GET (employe_id, date, type) | ✅ PASS | Passés via `->where('employe_id', (int) $filters['employe_id'])` — cast explicite |
| Whitelist tri (`SORTABLE_COLUMNS`) | ✅ PASS | `PointageQueryService` valide la colonne avant usage dans `orderBy` |
| `LIKE` dans `EmployeController` | ✅ PASS | `->where('matricule', 'like', "%{$search}%")` — paramètre lié par PDO |

**Conclusion** : Aucune injection SQL possible. L'ORM Eloquent utilise des prepared statements PDO.

---

## 4. Headers de sécurité HTTP

Headers ajoutés via le middleware `SecurityHeaders` (Sprint 7) :

| Header | Valeur | Protection |
|---|---|---|
| `X-Frame-Options` | `SAMEORIGIN` | Clickjacking |
| `X-Content-Type-Options` | `nosniff` | Sniffing MIME |
| `X-XSS-Protection` | `1; mode=block` | Anciens navigateurs |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Fuite d'URL |
| `Permissions-Policy` | `camera=(self), microphone=(), geolocation=()` | API sensibles |
| `Content-Security-Policy` | Voir middleware | Injection de scripts |

---

## 5. Autres contrôles

| Point | Résultat | Note |
|---|---|---|
| Mots de passe hashés (bcrypt) | ✅ PASS | Laravel Breeze utilise `Hash::make()` |
| Rate limiting login | ✅ PASS | `LoginRequest` : throttle 5 tentatives / minute |
| Rate limiting pointage | ✅ PASS | `PointageController` : max 3 tentatives session, puis 429 |
| Validation des uploads photo | ✅ PASS | `'image', 'max:5120'` dans `PointageController::store()` |
| Embeddings faciaux non stockés en clair | ✅ PASS | BNF-06 : uniquement l'embedding 128D (cast JSON, pas de photo) |
| `.env` hors du dépôt Git | ✅ PASS | `.gitignore` contient `.env` |
| Variables sensibles dans `.env` | ✅ PASS | Clés API, DB, mail — jamais en dur dans le code |
| `APP_DEBUG=false` en production | ⚠️ À VÉRIFIER | S'assurer que `.env` de prod a `APP_DEBUG=false` |

---

## 6. Recommandations restantes

1. **Production** : Activer `APP_DEBUG=false` et `APP_ENV=production` dans le `.env` de prod.
2. **HTTPS** : Forcer le redirect HTTP → HTTPS (Sprint 8, tâche mkcert).
3. **Rotation des clés** : Régénérer `APP_KEY` lors du déploiement initial en production.
4. **Logs sensibles** : Vérifier que les logs n'exposent pas d'embeddings ou de tokens.
