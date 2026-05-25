<?php

use App\Http\Controllers\Admin\GestionnaireController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\CalendrierAbsenceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\DemandeAbsenceController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\ExportTestController;
use App\Http\Controllers\HoraireConfigController;
use App\Http\Controllers\JourFerieController;
use App\Http\Controllers\MonSalaireController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PointageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RapportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Page d'accueil
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Dashboard adaptatif selon le rôle (Sprint 1, US-016)
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Profil utilisateur (auto-suppression désactivée — Sprint 6)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.markRead');
    Route::get('/notifications/summary', [NotificationController::class, 'summary'])->name('notifications.summary');
    // Sprint 7 — Server-Sent Events (badge temps réel)
    Route::get('/notifications/stream', [NotificationController::class, 'stream'])->name('notifications.stream');
});

/*
|--------------------------------------------------------------------------
| CRUD Employés (Sprint 2, US-020/021/022)
|--------------------------------------------------------------------------
| L'autorisation est gérée par EmployeProfilePolicy (auto-discovery)
| via authorizeResource() dans le constructeur du controller.
| Le paramètre {profile} est lié au modèle EmployeProfile.
*/
Route::middleware('auth')
    ->resource('employes', EmployeController::class)
    ->parameters(['employes' => 'profile']);

/*
|--------------------------------------------------------------------------
| Routes protégées par rôle (Sprint 1, US-015) — exemples
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:administrateur'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // ... routes existantes ...
        Route::get('/horaires', [HoraireConfigController::class, 'edit'])->name('horaires.edit');
        Route::put('/horaires', [HoraireConfigController::class, 'update'])->name('horaires.update');

        // 👇 AJOUTE CES 3 LIGNES POUR LES JOURS FÉRIÉS
        Route::get('/jours-feries', [JourFerieController::class, 'index'])->name('jours-feries.index');
        Route::post('/jours-feries', [JourFerieController::class, 'store'])->name('jours-feries.store');
        Route::delete('/jours-feries/{jour}', [JourFerieController::class, 'destroy'])->name('jours-feries.destroy');
    });

Route::middleware(['auth', 'role:gestionnaire|administrateur'])
    ->prefix('gestion')
    ->name('gestion.')
    ->group(function () {
        Route::get('/test', fn () => '<h1>✅ Espace Gestionnaire</h1><p>Accès autorisé. Routes Sprint 2-4 à venir.</p>')
            ->name('test');
    });

Route::middleware(['auth', 'role:consultant|gestionnaire|administrateur'])
    ->prefix('consultation')
    ->name('consultation.')
    ->group(function () {
        Route::get('/test', fn () => '<h1>✅ Espace Consultation</h1><p>Accès autorisé. Routes Sprint 5 à venir.</p>')
            ->name('test');
    });

/*
|--------------------------------------------------------------------------
| Routes d'authentification (Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';

// // Sprint 3 — Pointage biométrique public (kiosque)
// Route::post('/pointages', [PointageController::class, 'store'])->name('pointages.store');
// Sprint 3 — Pointage biométrique (kiosque public)
Route::get('/pointer', [PointageController::class, 'create'])->name('pointages.create');
// Sprint 7 — Pointage par QR code (kiosque public)
Route::get('/pointer/qr', [PointageController::class, 'qrCreate'])->name('pointages.qr.create');
Route::post('/pointages/qr', [PointageController::class, 'qrStore'])
    ->middleware('throttle:kiosque-pointage-strict')
    ->name('pointages.qr.store');
// Sprint 4 US-036 — Pointage manuel (gestionnaire / admin)
Route::middleware(['auth', 'role:gestionnaire|administrateur'])->group(function () {
    Route::get('/pointages/manuel', [PointageController::class, 'manualCreate'])->name('pointages.manual.create');
    Route::post('/pointages/manuel', [PointageController::class, 'manualStore'])->name('pointages.manual.store');
});
// Rate limiting : 30 req/min + 200 req/h par IP (protection kiosque public)
Route::post('/pointages', [PointageController::class, 'store'])
    ->middleware('throttle:kiosque-pointage-strict')
    ->name('pointages.store');

// Sprint 4 Horaires US-050 — Demandes d'absence (employé)
Route::middleware(['auth', 'role:employe'])->group(function () {
    Route::get('/demandes-absence/create', [DemandeAbsenceController::class, 'create'])->name('demandes-absence.create');
    Route::post('/demandes-absence', [DemandeAbsenceController::class, 'store'])->name('demandes-absence.store');
});

// Sprint 4 carte 10 (US-052) — Gestion des demandes par le gestionnaire/admin
// Route::middleware(['can:absences.view-all'])->group(function () {
Route::middleware(['auth', 'can:absences.view-all'])->group(function () {
    Route::get('/demandes-absence', [DemandeAbsenceController::class, 'index'])
        ->name('demandes-absence.index');
    Route::get('/demandes-absence/{demande}', [DemandeAbsenceController::class, 'show'])
        ->name('demandes-absence.show')
        ->whereNumber('demande');
});

// Route::middleware(['can:absences.validate'])->group(function () {
Route::middleware(['auth', 'can:absences.validate'])->group(function () {
    Route::post('/demandes-absence/{demande}/valider', [DemandeAbsenceController::class, 'valider'])
        ->name('demandes-absence.valider')
        ->whereNumber('demande');
    Route::post('/demandes-absence/{demande}/refuser', [DemandeAbsenceController::class, 'refuser'])
        ->name('demandes-absence.refuser')
        ->whereNumber('demande');
    // Export PDF rapport absences (gestionnaire / admin)
    Route::get('/demandes-absence/export/pdf', [DemandeAbsenceController::class, 'exportPdf'])
        ->name('demandes-absence.export.pdf');
});

// Sprint 4 carte 12 (US-054) — Historique des demandes pour l'employé
Route::middleware(['auth', 'can:absences.view-own'])->group(function () {
    Route::get('/mes-demandes-absence', [DemandeAbsenceController::class, 'mesDemandes'])
        ->name('mes-demandes-absence.index');
});

// Sprint 5 carte 1 (US-060) — Historique complet des pointages
Route::middleware(['auth', 'can:pointages.view-all'])->group(function () {
    Route::get('/historique-pointages', [PointageController::class, 'historique'])
        ->name('pointages.historique');
});

// Sprint 5 carte 4 (US-062) — Retards & départs anticipés
Route::middleware(['auth', 'can:pointages.view-all'])->group(function () {
    Route::get('/retards-departs', [PointageController::class, 'retards'])
        ->name('pointages.retards');
    Route::get('/retards-departs/export', [PointageController::class, 'exportRetards'])
        ->name('pointages.retards.export');
});
// Sprint 5 cartes 6 & 7 — Routes de test pour vérifier l'install dompdf + excel
Route::middleware(['auth', 'can:rapports.export'])->group(function () {
    Route::get('/test-export-pdf', [ExportTestController::class, 'pdf'])
        ->name('test.export.pdf');
    Route::get('/test-export-excel', [ExportTestController::class, 'excel'])
        ->name('test.export.excel');
});

// Sprint 5 cartes 8-9-10 (US-070 / US-071 / US-072) — Module Rapports
Route::middleware(['auth', 'can:rapports.export'])->group(function () {
    Route::get('/rapports', [RapportController::class, 'index'])
        ->name('rapports.index');
    Route::post('/rapports/generer', [RapportController::class, 'generer'])
        ->name('rapports.generer');
});

// Sprint 6 carte 2 (US-080) — Vue Mon Salaire (employé)
Route::middleware(['auth', 'can:salaire.view-own'])->group(function () {
    Route::get('/mon-salaire', [MonSalaireController::class, 'index'])
        ->name('mon-salaire.index');
    Route::get('/mon-salaire/pdf', [MonSalaireController::class, 'pdf'])
        ->name('mon-salaire.pdf');
});

// Sprint 6 carte 5 (US-090) — CRUD gestionnaires (admin)
Route::middleware(['auth', 'can:gestionnaires.manage'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('gestionnaires', GestionnaireController::class)
            ->except(['show']);
    });

// Sprint 6 cartes 6-9 (US-091/092) — Logs d'activité
Route::middleware(['auth', 'can:logs.view'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/logs', [LogController::class, 'index'])
            ->name('logs.index');
        Route::get('/logs/export', [LogController::class, 'export'])
            ->name('logs.export');
    });

// Sprint 6 — Mes pointages (employé)
Route::middleware(['auth', 'can:pointages.view-own'])->group(function () {
    Route::get('/mes-pointages', [PointageController::class, 'mesPointages'])
        ->name('mes-pointages.index');
});

// Sprint 7 — QR code personnel (employé uniquement — firstOrFail sur EmployeProfile)
Route::middleware(['auth', 'role:employe'])->group(function () {
    Route::get('/mon-qr', [PointageController::class, 'monQr'])
        ->name('pointages.mon-qr');
});

// Sprint 7 — 2FA (admin + gestionnaire)
// Page de vérification après login (accessible sans être 2FA-vérifié)
Route::middleware(['auth'])->group(function () {
    Route::get('/two-factor/verify', [TwoFactorController::class, 'showVerify'])
        ->name('two-factor.verify.show');
    Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])
        ->name('two-factor.verify');
});
// Setup & désactivation (nécessite 2FA vérifié si actif)
Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])
        ->name('two-factor.setup');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])
        ->name('two-factor.confirm');
    Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])
        ->name('two-factor.disable');
});

// Sprint 7 — Calendrier des absences (gestionnaire / admin)
Route::middleware(['auth', 'can:absences.view-all'])->group(function () {
    Route::get('/calendrier-absences', [CalendrierAbsenceController::class, 'index'])
        ->name('calendrier-absences.index');
    Route::get('/calendrier-absences/events', [CalendrierAbsenceController::class, 'events'])
        ->name('calendrier-absences.events');
});
