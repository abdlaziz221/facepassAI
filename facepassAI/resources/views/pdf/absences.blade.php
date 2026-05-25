<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport des absences</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; }
        .header { background: linear-gradient(135deg, #0f172a, #1e3a5f); color: white; padding: 24px 32px; margin-bottom: 24px; }
        .header h1 { font-size: 22px; font-weight: 700; letter-spacing: -0.02em; }
        .header .subtitle { font-size: 11px; opacity: 0.7; margin-top: 4px; }
        .header .meta { font-size: 11px; opacity: 0.85; margin-top: 8px; }
        .content { padding: 0 32px 32px; }
        .section-title { font-size: 13px; font-weight: 700; color: #0f172a; border-bottom: 2px solid #3b82f6; padding-bottom: 6px; margin-bottom: 14px; margin-top: 24px; }
        .kpi-row { display: flex; gap: 12px; margin-bottom: 20px; }
        .kpi { flex: 1; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; text-align: center; }
        .kpi .val { font-size: 22px; font-weight: 700; color: #3b82f6; }
        .kpi .lbl { font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 2px; }
        .kpi.orange .val { color: #f59e0b; }
        .kpi.green .val  { color: #10b981; }
        .kpi.red .val    { color: #ef4444; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #1e3a5f; color: white; padding: 9px 10px; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.04em; }
        td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10px; vertical-align: middle; }
        tr:nth-child(even) td { background: #f8fafc; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 9px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
        .badge-attente { background: #fef3c7; color: #92400e; }
        .badge-validee  { background: #d1fae5; color: #065f46; }
        .badge-refusee  { background: #fee2e2; color: #991b1b; }
        .footer { text-align: center; font-size: 9px; color: #94a3b8; padding-top: 16px; border-top: 1px solid #e2e8f0; margin-top: 24px; }
        .empty { text-align: center; color: #94a3b8; padding: 32px; font-style: italic; }
        .filtre-info { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 8px 12px; font-size: 10px; color: #1e40af; margin-bottom: 16px; }
    </style>
</head>
<body>

<div class="header">
    <h1>Rapport des demandes d'absence</h1>
    <div class="subtitle">FacePass AI — Module RH</div>
    <div class="meta">
        Généré le {{ now()->format('d/m/Y à H:i') }}
        @if($dateDebut || $dateFin)
            &nbsp;·&nbsp; Période : {{ $dateDebut ? \Carbon\Carbon::parse($dateDebut)->format('d/m/Y') : '…' }} → {{ $dateFin ? \Carbon\Carbon::parse($dateFin)->format('d/m/Y') : '…' }}
        @endif
        @if($statut) &nbsp;·&nbsp; Statut : {{ $statut }} @endif
    </div>
</div>

<div class="content">

    {{-- KPI --}}
    <div class="kpi-row">
        <div class="kpi">
            <div class="val">{{ $total }}</div>
            <div class="lbl">Total</div>
        </div>
        <div class="kpi orange">
            <div class="val">{{ $nbAttente }}</div>
            <div class="lbl">En attente</div>
        </div>
        <div class="kpi green">
            <div class="val">{{ $nbValidee }}</div>
            <div class="lbl">Validées</div>
        </div>
        <div class="kpi red">
            <div class="val">{{ $nbRefusee }}</div>
            <div class="lbl">Refusées</div>
        </div>
    </div>

    @if($demandes->isEmpty())
        <div class="empty">Aucune demande d'absence pour les critères sélectionnés.</div>
    @else
        <div class="section-title">Détail des demandes ({{ $total }})</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Employé</th>
                    <th>Matricule</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Durée</th>
                    <th>Motif</th>
                    <th>Statut</th>
                    <th>Gestionnaire</th>
                </tr>
            </thead>
            <tbody>
                @foreach($demandes as $d)
                <tr>
                    <td>{{ $d->id }}</td>
                    <td>{{ $d->employe->user->name ?? '—' }}</td>
                    <td>{{ $d->employe->matricule ?? '—' }}</td>
                    <td>{{ $d->date_debut->format('d/m/Y') }}</td>
                    <td>{{ $d->date_fin->format('d/m/Y') }}</td>
                    <td>{{ $d->date_debut->diffInDays($d->date_fin) + 1 }} j</td>
                    <td>{{ \Illuminate\Support\Str::limit($d->motif, 35) }}</td>
                    <td>
                        @if($d->statut === 'en_attente')
                            <span class="badge badge-attente">En attente</span>
                        @elseif($d->statut === 'validee')
                            <span class="badge badge-validee">Validée</span>
                        @else
                            <span class="badge badge-refusee">Refusée</span>
                        @endif
                    </td>
                    <td>{{ $d->gestionnaire?->name ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        FacePass AI · ESP Dakar · Document confidentiel · {{ now()->format('d/m/Y') }}
    </div>
</div>

</body>
</html>
