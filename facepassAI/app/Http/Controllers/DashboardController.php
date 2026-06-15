<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\DemandeAbsence;
use App\Models\EmployeProfile;
use App\Models\Pointage;
use App\Models\User;
use App\Services\DashboardKpiService;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Aiguille l'utilisateur vers son dashboard selon son rôle (Sprint 1, US-016).
 *
 * Sprint 6 cartes 10/11/12 (US-100/101/102) — Enrichi avec :
 *   - $kpi     : compteurs clés du jour (présents, retards, absents, demandes)
 *   - $charts  : données pour Chart.js (courbe 30j + camembert statuts)
 *   - $alertes : alertes priorisées par gravité
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $role = $user->role;

        // KPIs globaux (composition des comptes) — 1 requête groupBy au lieu de 5
        $roleCount = User::selectRaw('role, COUNT(*) as n')
            ->groupBy('role')
            ->pluck('n', 'role');

        $stats = [
            'total_users'   => $roleCount->sum(),
            'admins'        => (int) ($roleCount[Role::Administrateur->value] ?? 0),
            'gestionnaires' => (int) ($roleCount[Role::Gestionnaire->value]  ?? 0),
            'consultants'   => (int) ($roleCount[Role::Consultant->value]    ?? 0),
            'employes'      => (int) ($roleCount[Role::Employe->value]       ?? 0),
        ];

        // Sprint 6 cartes 10/11/12 — KPI métier + charts + alertes (cache 5 min)
        $kpiService = DashboardKpiService::fromCurrent();
        $kpi     = Cache::remember('dashboard.kpi',     300, fn () => $kpiService->kpiCards());
        $charts  = Cache::remember('dashboard.charts',  300, fn () => [
            'presences30'    => $kpiService->presencesParJour(30),
            'statutsAbsences'=> $kpiService->repartitionStatutsAbsences(),
        ]);
        $alertes = Cache::remember('dashboard.alertes', 60,  fn () => $kpiService->alertes());

        // KPI personnels pour l'employé connecté
        $employeKpi = null;
        if ($role === Role::Employe) {
            $employeKpi = $this->computeEmployeKpi($user);
        }

        $payload = compact('user', 'stats', 'kpi', 'charts', 'alertes', 'employeKpi');

        return match ($role) {
            Role::Administrateur => view('dashboards.administrateur', $payload),
            Role::Gestionnaire => view('dashboards.gestionnaire', $payload),
            Role::Consultant => view('dashboards.consultant', $payload),
            default => view('dashboards.employe', $payload),
        };
    }

    /**
     * Calcule les KPI personnels affichés sur le dashboard d'un employé.
     *
     * @return array{
     *   statut: string, statut_label: string, statut_detail: ?string,
     *   heures_mois: int, jours_pointes_mois: int,
     *   absences_validees: int, solde_conges: int, jours_pris: int
     * }
     */
    private function computeEmployeKpi(User $user): array
    {
        $profile = EmployeProfile::where('user_id', $user->id)->first();

        $default = [
            'statut' => 'absent',
            'statut_label' => 'Pas pointé',
            'statut_detail' => null,
            'heures_mois' => 0,
            'jours_pointes_mois' => 0,
            'absences_validees' => 0,
            'solde_conges' => 24,
            'jours_pris' => 0,
        ];

        if (! $profile) {
            return $default;
        }

        $today = Carbon::today();
        $startOfMonth = Carbon::today()->startOfMonth();

        // --- Statut du jour
        $todayPointages = Pointage::where('employe_id', $profile->id)
            ->whereDate('created_at', $today)
            ->orderBy('created_at')
            ->get();

        $statut = 'absent';
        $statutLabel = 'Pas pointé';
        $statutDetail = null;

        if ($todayPointages->isNotEmpty()) {
            $depart = $todayPointages->firstWhere('type', Pointage::TYPE_DEPART);
            if ($depart) {
                $statut = 'sorti';
                $statutLabel = 'Journée terminée';
                $statutDetail = 'Parti à '.$depart->created_at->format('H:i');
            } else {
                $arrivee = $todayPointages->firstWhere('type', Pointage::TYPE_ARRIVEE);
                $statut = 'present';
                $statutLabel = 'Présent';
                if ($arrivee) {
                    $statutDetail = 'Pointage à '.$arrivee->created_at->format('H:i');
                }
            }
        }

        // --- Jours pointés ce mois (jours avec au moins une arrivée)
        $joursPointesMois = Pointage::where('employe_id', $profile->id)
            ->where('type', Pointage::TYPE_ARRIVEE)
            ->whereBetween('created_at', [$startOfMonth, Carbon::now()])
            ->selectRaw('COUNT(DISTINCT DATE(created_at)) as n')
            ->value('n');

        // Heures estimées = jours pointés × heures théoriques configurées
        $heuresParJour = (int) round(PayrollService::fromCurrent()->heuresParJourTheoriques());
        $heuresMois    = (int) $joursPointesMois * $heuresParJour;

        // --- Absences validées cette année
        $absencesValidees = DemandeAbsence::where('employe_id', $profile->id)
            ->where('statut', DemandeAbsence::STATUT_VALIDEE)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        // --- Solde de congés (depuis quota_conge_annuel/conges_pris en BDD)
        $quota     = $profile->quota_conge_annuel ?? 24;
        $joursPris = $profile->conges_pris ?? 0;
        $soldeConges = max(0, $quota - $joursPris);

        return [
            'statut' => $statut,
            'statut_label' => $statutLabel,
            'statut_detail' => $statutDetail,
            'heures_mois' => $heuresMois,
            'jours_pointes_mois' => (int) $joursPointesMois,
            'absences_validees' => $absencesValidees,
            'solde_conges' => $soldeConges,
            'jours_pris' => $joursPris,
            'quota' => $quota,
        ];
    }
}
