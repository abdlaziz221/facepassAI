<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\EmployeProfile;
use App\Notifications\FichePaieNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Commande schedulée : envoie la fiche de paie mensuelle par email
 * à chaque employé actif le 1er du mois.
 *
 * Lancement : php artisan facepass:envoyer-fiches-paie
 * Lancement mois précédent : php artisan facepass:envoyer-fiches-paie --mois=2026-05
 * Schedule  : monthly (le 1er à 08:00) — routes/console.php
 */
class EnvoyerFichesPaie extends Command
{
    protected $signature = 'facepass:envoyer-fiches-paie
                            {--mois= : Mois à traiter (Y-m), défaut = mois précédent}
                            {--dry-run : Affiche les destinataires sans envoyer}';

    protected $description = 'Envoie les fiches de paie mensuelles à tous les employés actifs';

    public function handle(): int
    {
        // Par défaut : mois précédent (la paie de mai est envoyée le 1er juin)
        $mois = $this->option('mois')
            ? Carbon::parse($this->option('mois').'-01')
            : Carbon::now()->subMonth()->startOfMonth();

        $employes = EmployeProfile::with('user')
            ->whereHas('user', fn ($q) => $q->where('est_actif', true)
                ->where('role', Role::Employe->value))
            ->get();

        if ($employes->isEmpty()) {
            $this->warn('Aucun employé actif trouvé.');

            return self::SUCCESS;
        }

        $this->info("📄 Fiches de paie — {$mois->format('F Y')} ({$employes->count()} employé(s))");

        if ($this->option('dry-run')) {
            $employes->each(fn ($p) => $this->line("   → {$p->user->name} <{$p->user->email}>"));
            $this->warn('Mode dry-run : aucun email envoyé.');

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($employes->count());
        $bar->start();

        $envoyes = 0;
        $erreurs = 0;

        foreach ($employes as $profile) {
            try {
                $profile->user->notify(new FichePaieNotification($profile, $mois));
                $envoyes++;
            } catch (\Throwable $e) {
                $erreurs++;
                $this->newLine();
                $this->error("Erreur pour {$profile->user->name} : {$e->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✅ {$envoyes} fiches envoyées" . ($erreurs > 0 ? ", {$erreurs} erreur(s)." : '.'));

        return self::SUCCESS;
    }
}
