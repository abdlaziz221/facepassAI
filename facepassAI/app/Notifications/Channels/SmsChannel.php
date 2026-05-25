<?php

namespace App\Notifications\Channels;

use App\Services\SmsService;
use Illuminate\Notifications\Notification;

/**
 * Sprint 7 — Canal SMS personnalisé.
 *
 * Usage dans une notification :
 *
 *   public function via(object $notifiable): array
 *   {
 *       return ['database', 'mail', SmsChannel::class];
 *   }
 *
 *   public function toSms(object $notifiable): string
 *   {
 *       return "Votre message…";
 *   }
 *
 * Le notifiable doit avoir un attribut `phone` (ou `telephone`).
 */
class SmsChannel
{
    public function send(mixed $notifiable, Notification $notification): void
    {
        // Récupérer le numéro depuis le notifiable
        $phone = match (true) {
            isset($notifiable->phone)      => $notifiable->phone,
            isset($notifiable->telephone)  => $notifiable->telephone,
            default                        => null,
        };

        if (! $phone) {
            return; // Pas de numéro → on skip silencieusement
        }

        // La notification doit implémenter toSms()
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $message = $notification->toSms($notifiable);

        if (is_string($message) && strlen($message) > 0) {
            SmsService::send($phone, $message);
        }
    }
}
