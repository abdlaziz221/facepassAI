<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Notification envoyée aux gestionnaires listant les employés
 * sans pointage arrivée à 10h (commande facepass:alerter-absents).
 */
class AbsentsDuJourNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Collection $absents,
        public Carbon $date
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = $this->absents->count();
        $dateStr = $this->date->format('d/m/Y');

        $mail = (new MailMessage)
            ->subject("⚠ {$count} employé(s) absent(s) ce jour — {$dateStr}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("À 10h00 ce **{$dateStr}**, **{$count} employé(s)** n'ont pas encore pointé leur arrivée :");

        foreach ($this->absents as $profile) {
            $mail->line("- {$profile->user->name} ({$profile->matricule})");
        }

        $mail->action('Voir l\'historique des pointages', route('pointages.historique'))
            ->line('Cette alerte est générée automatiquement chaque jour ouvrable à 10h00.')
            ->salutation('FacePass AI — Alerte automatique');

        return $mail;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'absents_du_jour',
            'date' => $this->date->toDateString(),
            'count' => $this->absents->count(),
            'absents' => $this->absents->map(fn ($p) => [
                'nom' => $p->user->name,
                'matricule' => $p->matricule,
            ])->values()->toArray(),
            'message' => "{$this->absents->count()} employé(s) absent(s) le {$this->date->format('d/m/Y')}",
            'url' => route('pointages.historique'),
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
