<?php

namespace App\Models;

use Database\Factories\EmployeProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Profil métier d'un Employé (Sprint 2, US-020).
 *
 * Contient les données spécifiques au poste : matricule, fonction,
 * département, salaire brut, photo faciale, embedding facial.
 * Lié 1-1 à un User (avec role=employe) via la colonne `user_id`.
 *
 * Pour accéder au profil depuis un Employe :  $employe->profile
 * Pour accéder au User depuis un profil :     $profile->user
 */
class EmployeProfile extends Model
{
    /** @use HasFactory<EmployeProfileFactory> */
    use HasFactory, SoftDeletes, LogsActivity;

    protected $table = 'employes';

    protected $fillable = [
        'user_id',
        'matricule',
        'poste',
        'departement',
        'salaire_brut',
        'quota_conge_annuel',
        'conges_pris',
        'photo_faciale',
        'encodage_facial',
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'salaire_brut'        => 'decimal:2',
            'encodage_facial'     => 'array',
            'quota_conge_annuel'  => 'integer',
            'conges_pris'         => 'integer',
        ];
    }

    // -------------------------------------------------------------------------
    // Sprint 6+ — Solde de congés
    // -------------------------------------------------------------------------

    /**
     * Jours de congé restants pour l'année civile courante.
     */
    public function getSoldeCongesAttribute(): int
    {
        return max(0, ($this->quota_conge_annuel ?? 24) - ($this->conges_pris ?? 0));
    }

    // -------------------------------------------------------------------------
    // Sprint 7 — QR code pointage
    // -------------------------------------------------------------------------

    /**
     * Retourne le qr_token existant ou en génère un nouveau (UUID v4).
     */
    public function getOrGenerateQrToken(): string
    {
        if (! $this->qr_token) {
            $this->update(['qr_token' => (string) \Illuminate\Support\Str::uuid()]);
        }

        return $this->qr_token;
    }

    /**
     * Le user (STI : Employe) propriétaire de ce profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper : retourne l'instance Employe (sous-classe STI) plutôt
     * que le User générique.
     */
    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class, 'user_id');
    }

    /**
     * Mutateur : matricule toujours en MAJUSCULES.
     */
    public function setMatriculeAttribute(string $value): void
    {
        $this->attributes['matricule'] = strtoupper(trim($value));
    }

    /** Sprint 6 carte 6 (US-091) — Configuration du log d'activité. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['matricule', 'poste', 'departement', 'salaire_brut'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Création employé',
                'updated' => 'Modification employé',
                'deleted' => 'Suppression employé',
                default => $event,
            })
            ->useLogName('employes');
    }
}
