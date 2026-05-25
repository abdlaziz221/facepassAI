<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sprint 7 — Service SMS via Africa's Talking.
 *
 * Configuration dans .env :
 *   AT_API_KEY=your_api_key
 *   AT_USERNAME=sandbox    (ou votre username en production)
 *   AT_SENDER_ID=FacePass  (optionnel, selon votre offre)
 *
 * Usage :
 *   SmsService::send('+221771234567', 'Votre message ici.');
 *   SmsService::sendBulk(['+221771234567', '+221772345678'], 'Message groupé');
 */
class SmsService
{
    private const BASE_URL = 'https://api.africastalking.com/version1/messaging';
    private const SANDBOX_URL = 'https://api.sandbox.africastalking.com/version1/messaging';

    private static function apiKey(): string
    {
        return config('services.africastalking.api_key', '');
    }

    private static function username(): string
    {
        return config('services.africastalking.username', 'sandbox');
    }

    private static function endpoint(): string
    {
        return self::username() === 'sandbox' ? self::SANDBOX_URL : self::BASE_URL;
    }

    /**
     * Envoie un SMS à un numéro unique.
     *
     * @param  string  $to       Numéro au format international (+221…)
     * @param  string  $message  Contenu (160 chars max par segment)
     * @return bool   true si envoyé avec succès
     */
    public static function send(string $to, string $message): bool
    {
        return static::sendBulk([$to], $message);
    }

    /**
     * Envoi groupé.
     *
     * @param  string[]  $numbers
     */
    public static function sendBulk(array $numbers, string $message): bool
    {
        $apiKey = self::apiKey();
        if (! $apiKey) {
            Log::warning('SMS non envoyé : AT_API_KEY non configuré.', compact('numbers'));

            return false;
        }

        $to = implode(',', array_filter($numbers));

        try {
            $params = [
                'username' => self::username(),
                'to'       => $to,
                'message'  => $message,
            ];

            $senderId = config('services.africastalking.sender_id');
            if ($senderId) {
                $params['from'] = $senderId;
            }

            $response = Http::withHeaders([
                'apiKey' => $apiKey,
                'Accept' => 'application/json',
            ])->asForm()->post(self::endpoint(), $params);

            if ($response->successful()) {
                Log::info('SMS envoyé via Africa\'s Talking', [
                    'to'      => $to,
                    'status'  => $response->json('SMSMessageData.Message') ?? 'ok',
                ]);

                return true;
            }

            Log::warning('Échec SMS Africa\'s Talking', [
                'to'     => $to,
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return false;

        } catch (\Throwable $e) {
            Log::error('Exception SMS Africa\'s Talking', [
                'to'      => $to,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
