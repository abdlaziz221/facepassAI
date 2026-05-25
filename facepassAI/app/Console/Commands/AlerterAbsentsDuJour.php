<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\DemandeAbsence;
use App\Models\EmployeProfile;
use App\Models\JoursTravail;
use App\Models\Pointage;
use App\Models\User;
use App\Notifications\AbsentsDuJourNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Commande schedulée : envoie aux gestionnaires la liste des employés
 * qui n'ont pas encore pointé leur arrivée à 10h un jour ouvrable.
 *
 * Lancement : php artisan facepass:alerter-absents
 * Schedule  : weekdays à 10:00 (routes/console.php)
 */
class AlerterAbsentsDuJour extends Command
{
    protected $signature = 'facepass:alerter-absents
                            {--date= : Date à vérifier (Y-m-d), défaut = aujourd\'hui}
                            {--dry-run : Affiche les absents sans envoyer de notification}';

    protected $description = 'Notifie les gestionnaires des employés sans pointage arrivée ce jour';

    public function handle(): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : Carbon::today();

        // Ne rien faire les week-ends ou jours fériés
        $config = JoursTravail::current();
        $jourCourant = strtolower($date->locale('fr')->dayName);

        if (! in_array($jourCourant, $config->jours_ouvrables ?? [])) {
            $this->info("Jour non ouvrable ({$jourCourant}) — aucune alerte envoyée.");

            return self::SUCCESS;
        }

        // IDs des employés ayant pointé "arrivee" aujourd'hui
        $presentIds = Pointage::whereDate('created_at', $date)
            ->where('type', Pointage::TYPE_ARRIVEE)
            ->pluck('employe_id')
            ->unique();

        // IDs des employés en congé validé couvrant cette date
        $enCongeIds = DemandeAbsence::where('statut', DemandeAbsence::STATUT_VALIDEE)
            ->where('date_debut', '<=', $date->toDateString())
            ->where('date_fin', '>=', $date->toDateString())
            ->pluck('employe_id')
            ->unique();

        // Employés absents = tous les profils actifs - présents - en congé
        $absents = EmployeProfile::with('user')
            ->whereHas('user', fn ($q) => $q->where('est_actif', true))
            ->whereNotIn('id', $presentIds->merge($enCongeIds))
            ->get();

        if ($absents->isEmpty()) {
            $this->info("✅ Tous les employés ont pointé le {$date->format('d/m/Y')}.");

            return self::SUCCESS;
        }

        $this->info("⚠  {$absents->count()} employé(s) absent(s) le {$date->format('d/m/Y')} :");
        $absents->each(fn ($p) => $this->line("   - {$p->user->name} ({$p->matricule})"));

        if ($this->option('dry-run')) {
            $this->warn('Mode dry-run : aucune notification envoyée.');

            return self::SUCCESS;
        }

        // Notifier tous les gestionnaires actifs
        $gestionnaires = User::where('role', Role::Gestionnaire->value)
            ->where('est_actif', true)
            ->get();

        if ($gestionnaires->isEmpty()) {
            $this->warn('Aucun gestionnaire actif trouvé — notification non envoyée.');

            return self::SUCCESS;
        }

        Notification::send($gestionnaires, new AbsentsDuJourNotification($absents, $date));

        $this->info("📬 Notification envoyée à {$gestionnaires->count()} gestionnaire(s).");

        return self::SUCCESS;
    }
}
