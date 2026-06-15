<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreDemandeAbsenceRequest;
use App\Models\DemandeAbsence;
use App\Models\EmployeProfile;
use App\Models\User;
use App\Notifications\DemandeAbsenceTraiteeNotification;
use App\Notifications\NouvelleDemandeAbsenceNotification;
use App\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Contrôleur des demandes d'absence.
 *
 * Côté employé (Sprint 4 cartes 7 + 9, US-050) :
 *   - create() / store() : dépôt d'une nouvelle demande
 *
 * Côté gestionnaire (Sprint 4 carte 10, US-052) :
 *   - index() : tableau filtrable des demandes en attente
 *   - show() : détail d'une demande
 *   - valider() / refuser() : actions de traitement
 */
class DemandeAbsenceController extends Controller
{
    // ========================================================================
    // Côté employé
    // ========================================================================

    public function create(): View
    {
        return view('demandes-absence.create');
    }

    public function store(StoreDemandeAbsenceRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $profile = EmployeProfile::where('user_id', $user->id)->first();
        if (! $profile) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Aucun profil employé associé à votre compte.'], 422);
            }

            return redirect()
                ->route('dashboard')
                ->withErrors([
                    'profile' => 'Aucun profil employé associé à votre compte. Contactez un administrateur.',
                ]);
        }

        $validated = $request->validated();

        $demande = DemandeAbsence::create([
            'employe_id' => $profile->id,
            'gestionnaire_id' => null,
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'],
            'motif' => $validated['motif'],
            'statut' => DemandeAbsence::STATUT_EN_ATTENTE,
            'commentaire_gestionnaire' => null,
        ]);

        // Sprint 4 carte 9 — Notifier tous les gestionnaires actifs
        $gestionnaires = User::where('role', Role::Gestionnaire->value)
            ->where('est_actif', true)
            ->get();
        if ($gestionnaires->isNotEmpty()) {
            Notification::send($gestionnaires, new NouvelleDemandeAbsenceNotification($demande));
        }

        Log::info('Demande d\'absence créée', [
            'demande_id' => $demande->id,
            'employe_id' => $profile->id,
            'user_id' => $user->id,
            'gestionnaires_notifies' => $gestionnaires->count(),
            'date_debut' => $demande->date_debut->toDateString(),
            'date_fin' => $demande->date_fin->toDateString(),
        ]);

        // Réponse JSON pour la synchronisation offline (fetch depuis le front)
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'demande_id' => $demande->id,
                'message' => "Demande d'absence du "
                    .$demande->date_debut->format('d/m/Y')
                    .' au '.$demande->date_fin->format('d/m/Y')
                    .' enregistrée.',
            ], 201);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Votre demande d'absence du "
                .$demande->date_debut->format('d/m/Y')
                .' au '.$demande->date_fin->format('d/m/Y')
                .' a bien été enregistrée et est en attente de validation.');
    }

    // ========================================================================
    // Sprint 4 carte 12 (US-054) — Historique des demandes côté employé
    // ========================================================================

    /**
     * Page d'historique pour l'employé connecté.
     * Liste toutes ses demandes (en attente, validées, refusées),
     * triées par date de début décroissante.
     */
    public function mesDemandes(Request $request): View
    {
        $user = $request->user();
        $profile = EmployeProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            $demandes = DemandeAbsence::query()->whereRaw('1 = 0')->paginate(15);
            $counts = ['total' => 0, 'en_attente' => 0, 'validee' => 0, 'refusee' => 0];

            return view('demandes-absence.mes-demandes', compact('demandes', 'counts'));
        }

        $demandes = DemandeAbsence::query()
            ->with('gestionnaire')
            ->where('employe_id', $profile->id)
            ->orderByDesc('date_debut')
            ->orderByDesc('id')
            ->paginate(15);

        // Compteurs par statut pour l'en-tête (3 cartes KPI)
        $countsRaw = DemandeAbsence::where('employe_id', $profile->id)
            ->selectRaw('statut, COUNT(*) as n')
            ->groupBy('statut')
            ->pluck('n', 'statut');

        $counts = [
            'total' => (int) $countsRaw->sum(),
            'en_attente' => (int) ($countsRaw[DemandeAbsence::STATUT_EN_ATTENTE] ?? 0),
            'validee' => (int) ($countsRaw[DemandeAbsence::STATUT_VALIDEE] ?? 0),
            'refusee' => (int) ($countsRaw[DemandeAbsence::STATUT_REFUSEE] ?? 0),
        ];

        return view('demandes-absence.mes-demandes', compact('demandes', 'counts'));
    }

    // ========================================================================
    // Côté gestionnaire / admin (Sprint 4 carte 10 — US-052)
    // ========================================================================

    /**
     * Liste paginée et filtrable des demandes en attente.
     *
     * Filtres GET supportés :
     *   - employe_id : ne garder qu'un employé
     *   - date       : ne garder que les demandes qui couvrent ce jour
     */
    public function index(Request $request): View
    {
        $query = DemandeAbsence::query()
            ->with(['employe.user', 'gestionnaire'])
            ->where('statut', DemandeAbsence::STATUT_EN_ATTENTE);

        if ($request->filled('employe_id')) {
            $query->where('employe_id', (int) $request->input('employe_id'));
        }

        if ($request->filled('date')) {
            $date = $request->input('date');
            $query->where('date_debut', '<=', $date)
                ->where('date_fin', '>=', $date);
        }

        $demandes = $query->orderBy('date_debut')
            ->paginate(15)
            ->withQueryString();

        // Liste des employés qui ont au moins une demande en attente (pour le filtre)
        $employeIds = DemandeAbsence::where('statut', DemandeAbsence::STATUT_EN_ATTENTE)
            ->pluck('employe_id')
            ->unique();
        $employes = EmployeProfile::with('user')
            ->whereIn('id', $employeIds)
            ->get()
            ->sortBy(fn ($e) => $e->user->name ?? '')
            ->values();

        return view('demandes-absence.index', compact('demandes', 'employes'));
    }

    /**
     * Détail d'une demande (vue gestionnaire).
     */
    public function show(DemandeAbsence $demande): View
    {
        $demande->load(['employe.user', 'gestionnaire']);

        return view('demandes-absence.show', compact('demande'));
    }

    /**
     * Validation d'une demande.
     */
    public function valider(Request $request, DemandeAbsence $demande): RedirectResponse
    {
        // On ne peut valider qu'une demande en_attente
        if ($demande->statut !== DemandeAbsence::STATUT_EN_ATTENTE) {
            return redirect()->route('demandes-absence.index')
                ->withErrors(['statut' => "Cette demande n'est plus en attente."]);
        }

        $validated = $request->validate([
            'commentaire_valider' => ['nullable', 'string', 'max:500'],
        ]);

        $demande->update([
            'statut' => DemandeAbsence::STATUT_VALIDEE,
            'gestionnaire_id' => $request->user()->id,
            'commentaire_gestionnaire' => $validated['commentaire_valider'] ?? null,
        ]);
        $demande->load(['employe.user', 'gestionnaire']);

        // Déduire les jours ouvrables du solde de congés de l'employé
        if ($demande->employe) {
            $jours = $this->compterJoursOuvrables($demande->date_debut, $demande->date_fin);
            $demande->employe->increment('conges_pris', $jours);
        }

        // Sprint 4 carte 11 (US-053) — Notifier l'employé du résultat
        $employeUser = $demande->employe->user ?? null;
        if ($employeUser) {
            Notification::send($employeUser, new DemandeAbsenceTraiteeNotification($demande));
        }

        Log::info('Demande d\'absence validée', [
            'demande_id' => $demande->id,
            'gestionnaire_id' => $request->user()->id,
            'employe_id' => $demande->employe_id,
            'employe_notifie' => (bool) $employeUser,
        ]);

        return redirect()->route('demandes-absence.index')
            ->with('success', "La demande de {$demande->employe->user->name} a été validée.");
    }

    // ========================================================================
    // Export PDF (gestionnaire / admin)
    // ========================================================================

    /**
     * Génère un rapport PDF de toutes les demandes d'absence.
     *
     * Filtres GET :
     *   - statut     : en_attente | validee | refusee
     *   - date_debut : filtre les demandes débutant après cette date
     *   - date_fin   : filtre les demandes se terminant avant cette date
     *   - employe_id : ne garder qu'un employé
     */
    public function exportPdf(Request $request): Response
    {
        $query = DemandeAbsence::query()
            ->with(['employe.user', 'gestionnaire'])
            ->orderByDesc('date_debut');

        if ($request->filled('statut')) {
            $query->where('statut', $request->input('statut'));
        }

        if ($request->filled('employe_id')) {
            $query->where('employe_id', (int) $request->input('employe_id'));
        }

        if ($request->filled('date_debut')) {
            $query->where('date_debut', '>=', $request->input('date_debut'));
        }

        if ($request->filled('date_fin')) {
            $query->where('date_fin', '<=', $request->input('date_fin'));
        }

        $demandes = $query->get();

        $counts = $demandes->groupBy('statut')->map->count();

        $pdf = Pdf::loadView('pdf.absences', [
            'demandes' => $demandes,
            'total' => $demandes->count(),
            'nbAttente' => $counts[DemandeAbsence::STATUT_EN_ATTENTE] ?? 0,
            'nbValidee' => $counts[DemandeAbsence::STATUT_VALIDEE] ?? 0,
            'nbRefusee' => $counts[DemandeAbsence::STATUT_REFUSEE] ?? 0,
            'statut' => $request->input('statut'),
            'dateDebut' => $request->input('date_debut'),
            'dateFin' => $request->input('date_fin'),
        ])->setPaper('a4', 'landscape');

        $filename = 'absences-'.now()->format('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }

    // ========================================================================
    // Helpers privés
    // ========================================================================

    /**
     * Compte le nombre de jours ouvrables entre deux dates (bornes incluses),
     * en excluant les jours fériés configurés.
     * Utilise PayrollService pour respecter la même logique que le calcul de paie.
     */
    private function compterJoursOuvrables(Carbon|\DateTimeInterface $debut, Carbon|\DateTimeInterface $fin): int
    {
        $payroll = PayrollService::fromCurrent();
        $debut   = $debut instanceof Carbon ? $debut : Carbon::parse($debut);
        $fin     = $fin   instanceof Carbon ? $fin   : Carbon::parse($fin);

        $total = 0;
        $current = $debut->copy()->startOfDay();
        $endDay  = $fin->copy()->startOfDay();

        while ($current->lessThanOrEqualTo($endDay)) {
            // Vérifier si ce jour est ouvrable dans le mois courant
            $joursOuvrablesMois = $payroll->joursOuvrablesDuMois(
                $current->year,
                $current->month
            );
            $key = $current->format('Y-m-d');
            foreach ($joursOuvrablesMois as $jour) {
                if ($jour->format('Y-m-d') === $key) {
                    $total++;
                    break;
                }
            }
            $current->addDay();
        }

        return $total;
    }

    /**
     * Refus d'une demande (commentaire obligatoire pour justifier).
     */
    public function refuser(Request $request, DemandeAbsence $demande): RedirectResponse
    {
        if ($demande->statut !== DemandeAbsence::STATUT_EN_ATTENTE) {
            return redirect()->route('demandes-absence.index')
                ->withErrors(['statut' => "Cette demande n'est plus en attente."]);
        }

        $validated = $request->validate([
            'commentaire_refus' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'commentaire_refus.required' => 'Vous devez justifier le refus.',
            'commentaire_refus.min' => 'La justification doit faire au moins 5 caractères.',
            'commentaire_refus.max' => 'La justification ne doit pas dépasser 500 caractères.',
        ]);

        $demande->update([
            'statut' => DemandeAbsence::STATUT_REFUSEE,
            'gestionnaire_id' => $request->user()->id,
            'commentaire_gestionnaire' => $validated['commentaire_refus'],
        ]);
        $demande->load(['employe.user', 'gestionnaire']);

        // Sprint 4 carte 11 (US-053) — Notifier l'employé du refus
        $employeUser = $demande->employe->user ?? null;
        if ($employeUser) {
            Notification::send($employeUser, new DemandeAbsenceTraiteeNotification($demande));
        }

        Log::info('Demande d\'absence refusée', [
            'demande_id' => $demande->id,
            'gestionnaire_id' => $request->user()->id,
            'employe_id' => $demande->employe_id,
            'motif_refus' => $validated['commentaire_refus'],
            'employe_notifie' => (bool) $employeUser,
        ]);

        return redirect()->route('demandes-absence.index')
            ->with('success', "La demande de {$demande->employe->user->name} a été refusée.");
    }
}
