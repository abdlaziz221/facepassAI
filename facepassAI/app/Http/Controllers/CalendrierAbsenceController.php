<?php

namespace App\Http\Controllers;

use App\Models\DemandeAbsence;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint 7 — Calendrier des absences.
 *
 * index()  : Vue FullCalendar (gestionnaire / admin)
 * events() : API JSON → événements FullCalendar filtrés par mois
 */
class CalendrierAbsenceController extends Controller
{
    public function index(): View
    {
        return view('calendrier-absences.index');
    }

    /**
     * Retourne les absences validées en format FullCalendar Events.
     *
     * GET /calendrier-absences/events?start=YYYY-MM-DD&end=YYYY-MM-DD
     */
    public function events(Request $request): JsonResponse
    {
        $start = $request->input('start');
        $end   = $request->input('end');

        $query = DemandeAbsence::query()
            ->with(['employe.user'])
            ->where('statut', DemandeAbsence::STATUT_VALIDEE);

        if ($start) {
            $query->where('date_fin', '>=', $start);
        }
        if ($end) {
            $query->where('date_debut', '<=', $end);
        }

        $events = $query->get()->map(function (DemandeAbsence $d) {
            $nom = $d->employe->user->name ?? 'Employé';

            return [
                'id'    => $d->id,
                'title' => $nom,
                // FullCalendar end est exclusif → +1 jour
                'start' => $d->date_debut->toDateString(),
                'end'   => $d->date_fin->copy()->addDay()->toDateString(),
                'color' => '#3b82f6',
                'extendedProps' => [
                    'motif'  => $d->motif,
                    'statut' => $d->statut,
                    'employe_id' => $d->employe_id,
                ],
            ];
        });

        return response()->json($events);
    }
}
