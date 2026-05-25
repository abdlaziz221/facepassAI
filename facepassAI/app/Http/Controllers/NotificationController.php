<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gestion des notifications utilisateur (Sprint 4 carte 9, US-050).
 */
class NotificationController extends Controller
{
    /**
     * Marque toutes les notifications de l'utilisateur connecté comme lues.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Notifications marquées comme lues.');
    }

    /**
     * Marque une notification spécifique comme lue.
     */
    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    /**
     * API JSON : nombre de notifications non lues + 5 dernières.
     * Utilisé par le widget cloche pour rafraîchissement asynchrone.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'latest' => $user->notifications()->limit(5)->get()->map(fn ($n) => [
                'id' => $n->id,
                'data' => $n->data,
                'read_at' => $n->read_at,
                'created' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    /**
     * Sprint 7 — Server-Sent Events : flux temps réel de notifications.
     *
     * Le client JS ouvre une connexion persistante sur /notifications/stream.
     * Toutes les 10 s, on pousse le badge count + les nouvelles notifications.
     * Connexion max : 30 s (évitera les process zombies sous PHP-FPM).
     */
    public function stream(Request $request): StreamedResponse
    {
        $user = $request->user();

        return response()->stream(function () use ($user) {
            // Désactiver le buffering PHP
            if (ob_get_level()) {
                ob_end_flush();
            }

            $sent = 0;
            $maxIterations = 3; // 3 × 10 s = 30 s puis reconnexion client

            while ($sent < $maxIterations) {
                // Recharger depuis la BDD à chaque itération
                $user->refresh();

                $unread = $user->unreadNotifications()->count();
                $latest = $user->notifications()->limit(5)->get()->map(fn ($n) => [
                    'id'      => $n->id,
                    'data'    => $n->data,
                    'read_at' => $n->read_at,
                    'created' => $n->created_at->diffForHumans(),
                ])->toArray();

                $payload = json_encode([
                    'unread_count' => $unread,
                    'latest'       => $latest,
                ]);

                echo "event: notifications\n";
                echo "data: {$payload}\n\n";

                // Flush immédiat vers le client
                flush();

                $sent++;
                if ($sent < $maxIterations) {
                    sleep(10);
                }
            }

            // Signal de fin → le client se reconnectera après 5 s (retry)
            echo "event: close\n";
            echo "data: {}\n\n";
            flush();
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',  // désactive le buffering nginx
            'Connection'        => 'keep-alive',
        ]);
    }
}
