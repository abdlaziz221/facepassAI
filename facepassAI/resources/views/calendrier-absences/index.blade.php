<x-app-layout>
    <x-slot name="header">
        <h1 style="font-size: 28px; font-weight: 800; color: white; letter-spacing: -0.02em; margin: 0;">
            Calendrier des absences
        </h1>
        <p class="text-soft" style="margin: 6px 0 0;">Vue mensuelle des absences validées</p>
    </x-slot>

    {{-- FullCalendar CDN --}}
    @push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css">
    <style>
        #calendar-wrapper {
            background: var(--card-bg, #1e293b);
            border: 1px solid var(--border, rgba(255,255,255,0.08));
            border-radius: 16px;
            padding: 24px;
        }
        .fc .fc-toolbar-title { font-size: 18px; font-weight: 700; color: white; }
        .fc .fc-button-primary {
            background: rgba(255,255,255,0.1) !important;
            border-color: rgba(255,255,255,0.15) !important;
            color: white !important;
        }
        .fc .fc-button-primary:hover {
            background: rgba(255,255,255,0.18) !important;
        }
        .fc-theme-standard td, .fc-theme-standard th {
            border-color: rgba(255,255,255,0.07);
        }
        .fc-day-today { background: rgba(59,130,246,0.08) !important; }
        .fc-daygrid-day-number { color: #94a3b8; }
        .fc-col-header-cell-cushion { color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 11px; }
        .fc-event { cursor: pointer; font-size: 12px; border-radius: 4px !important; }
        /* Modal */
        #event-modal {
            display: none; position: fixed; inset: 0; z-index: 9999;
            background: rgba(0,0,0,0.6); align-items: center; justify-content: center;
        }
        #event-modal.open { display: flex; }
        #event-modal .modal-box {
            background: #1e293b; border: 1px solid rgba(255,255,255,0.12);
            border-radius: 16px; padding: 28px 32px; max-width: 420px; width: 100%;
            box-shadow: 0 24px 60px rgba(0,0,0,0.5);
        }
        #event-modal h3 { font-size: 18px; font-weight: 700; color: white; margin: 0 0 16px; }
        #event-modal .row { display: flex; gap: 8px; margin-bottom: 10px; font-size: 13px; }
        #event-modal .row .lbl { color: #64748b; min-width: 80px; }
        #event-modal .row .val { color: #e2e8f0; }
        #event-modal .close-btn {
            margin-top: 20px; display: block; width: 100%;
            background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.12);
            color: #94a3b8; padding: 10px; border-radius: 8px; cursor: pointer; font-size: 14px;
        }
        #event-modal .close-btn:hover { background: rgba(255,255,255,0.12); }
    </style>
    @endpush

    <div id="calendar-wrapper">
        <div id="calendar"></div>
    </div>

    {{-- Détail absence (modal) --}}
    <div id="event-modal">
        <div class="modal-box">
            <h3 id="modal-title">—</h3>
            <div class="row"><span class="lbl">Période</span><span class="val" id="modal-periode">—</span></div>
            <div class="row"><span class="lbl">Motif</span><span class="val" id="modal-motif">—</span></div>
            <button class="close-btn" onclick="closeModal()">Fermer</button>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('calendar');
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'fr',
            height: 'auto',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listWeek'
            },
            events: {
                url: '{{ route("calendrier-absences.events") }}',
                method: 'GET',
                failure: function() { console.warn('Erreur chargement événements'); }
            },
            eventClick: function(info) {
                const props = info.event.extendedProps;
                const start = info.event.startStr;
                // FullCalendar end est exclusif, on recule d'1 jour pour l'affichage
                const endDate = new Date(info.event.end);
                endDate.setDate(endDate.getDate() - 1);
                const end = endDate.toLocaleDateString('fr-FR');
                document.getElementById('modal-title').textContent = info.event.title;
                document.getElementById('modal-periode').textContent =
                    new Date(start).toLocaleDateString('fr-FR') + ' → ' + end;
                document.getElementById('modal-motif').textContent = props.motif || '—';
                document.getElementById('event-modal').classList.add('open');
            }
        });
        calendar.render();
    });

    function closeModal() {
        document.getElementById('event-modal').classList.remove('open');
    }
    // Fermer en cliquant en dehors
    document.getElementById('event-modal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
    </script>
    @endpush
</x-app-layout>
