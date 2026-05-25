# Profiling avec Laravel Debugbar — Sprint 7

## Installation

Debugbar est déjà installé (`barryvdh/laravel-debugbar ^4.2`, dépendance `require-dev`).  
Il s'active **automatiquement** quand `APP_DEBUG=true` dans le `.env`.

```bash
# Si la barre n'apparaît pas, forcer la publication
php artisan vendor:publish --provider="Barryvdh\Debugbar\ServiceProvider"
```

## Pages à profiler (checklist)

Ouvrir chaque page avec le navigateur, relever dans la barre Debugbar :
- **Queries** : nombre et temps total de requêtes SQL
- **Timeline** : temps de rendu (boot, routing, rendering)
- **Memory** : consommation mémoire

| Page | Route | Queries attendues | Status |
|---|---|---|---|
| Dashboard employé | `/dashboard` | ≤ 10 | ☐ |
| Dashboard gestionnaire | `/dashboard` (role gest.) | ≤ 15 | ☐ |
| Dashboard administrateur | `/dashboard` (role admin) | ≤ 15 | ☐ |
| Historique pointages | `/pointages/historique` | ≤ 5 (eager load) | ☐ |
| Vue retards | `/pointages/retards` | ≤ 5 | ☐ |
| Liste employés | `/employes` | ≤ 5 | ☐ |
| Profil employé | `/employes/{id}` | ≤ 5 | ☐ |
| Mon salaire | `/mon-salaire` | ≤ 8 | ☐ |
| Mes demandes d'absence | `/absences` | ≤ 5 | ☐ |
| Logs système | `/admin/logs` | ≤ 10 | ☐ |

## Requêtes potentiellement lentes

### N+1 identifiés et corrigés (Sprint 7)

| Endroit | Problème | Correction |
|---|---|---|
| `PointageQueryService::query()` | ✅ Déjà corrigé | `->with('employe.user')` |
| `EmployeController::index()` | ✅ Déjà corrigé | `->with('user')` |
| `PointageController::findBestMatch()` | ✅ Déjà corrigé | `->with('user')` sur les candidats |

### Index ajoutés (migration `2026_05_25_000001`)

| Index | Table | Colonnes | Impact |
|---|---|---|---|
| `pointages_created_at_idx` | `pointages` | `created_at` | Filtres par date (historique, paie) |
| `pointages_type_idx` | `pointages` | `type` | Filtres par type de pointage |
| `pointages_employe_date_idx` | `pointages` | `employe_id, created_at` | Requêtes combinées (dashboard KPI, paie) |

## Benchmark avant/après

Après avoir appliqué la migration (`php artisan migrate`) et profilé :

| Page | Queries avant | Queries après | Gain |
|---|---|---|---|
| *(à remplir après profiling)* | - | - | - |

## Commandes de cache (production)

```bash
php artisan config:cache    # ~50 ms → quelques ms
php artisan route:cache     # Évite le parsing des routes à chaque requête
php artisan view:cache      # Pré-compile les Blade templates
php artisan optimize        # Équivalent des 3 commandes ci-dessus

# Désactiver Debugbar en production
# .env : APP_DEBUG=false → Debugbar se désactive automatiquement
```
