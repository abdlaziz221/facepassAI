<?php

namespace App\Notifications;

use App\Models\EmployeProfile;
use App\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification mensuelle envoyant la fiche de paie en pièce jointe PDF.
 * Déclenchée par la commande facepass:envoyer-fiches-paie.
 */
class FichePaieNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EmployeProfile $profile,
        public Carbon $mois
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payroll = PayrollService::fromCurrent();
        $salaire = $payroll->calculerSalaireMensuel(
            $this->profile,
            (int) $this->mois->year,
            (int) $this->mois->month
        );
        $moisStr = $this->mois->locale('fr')->isoFormat('MMMM YYYY');
        $nomFichier = 'fiche-paie-'.strtolower($this->mois->format('Y-m')).'.pdf';

        // Génération PDF en mémoire
        $pdf = Pdf::loadView('pdf.salaire', [
            'profile'    => $this->profile,
            'mois'       => $this->mois,
            'salaire'    => $salaire,
            'year'       => $salaire['year'],
            'month'      => $salaire['month'],
            'manquantes' => PayrollService::donneesManquantes($this->profile),
        ]);

        return (new MailMessage)
            ->subject("Votre fiche de paie — {$moisStr}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Veuillez trouver ci-joint votre fiche de paie pour le mois de **{$moisStr}**.")
            ->line("**Salaire net :** ".number_format($salaire['net'], 0, ',', ' ').' FCFA')
            ->action('Voir dans l\'application', route('mon-salaire.index'))
            ->line('Pour toute question, contactez votre gestionnaire.')
            ->salutation('FacePass AI — Service RH')
            ->attachData($pdf->output(), $nomFichier, [
                'mime' => 'application/pdf',
            ]);
    }
}
