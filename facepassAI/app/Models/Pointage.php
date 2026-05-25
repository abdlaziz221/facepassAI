<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pointage biométrique d'un employé (US-032).
 *
 * Chaque enregistrement = un événement de présence :
 *   - arrivée du matin
 *   - début de pause (déjeuner)
 *   - fin de pause (retour de déjeuner)
 *   - départ du soir
 *
 * Source du pointage (Sprint 7 — Option A traçabilité) :
 *   - facial  : reconnaissance faciale → preuve biométrique forte
 *   - qr_code : scan du QR personnel   → backup, marqué manuel=true (à vérifier)
 *   - manuel  : saisie gestionnaire    → fallback administratif
 *
 * La FK employe_id pointe sur la table `employes` (EmployeProfile),
 * pas directement sur `users`. C'est l'EmployeProfile qui porte le matricule,
 * le poste, le salaire et l'embedding facial — c'est lui qui pointe.
 *
 * Conformément à la BNF-06, on ne stocke pas l'image originale du visage.
 */
class Pointage extends Model
{
    use HasFactory;

    /** Types de pointage acceptés (correspond à l'enum de la migration). */
    public const TYPE_ARRIVEE     = 'arrivee';
    public const TYPE_DEBUT_PAUSE = 'debut_pause';
    public const TYPE_FIN_PAUSE   = 'fin_pause';
    public const TYPE_DEPART      = 'depart';

    public const TYPES = [
        self::TYPE_ARRIVEE,
        self::TYPE_DEBUT_PAUSE,
        self::TYPE_FIN_PAUSE,
        self::TYPE_DEPART,
    ];

    /** Sources de pointage (Sprint 7). */
    public const SOURCE_FACIAL  = 'facial';
    public const SOURCE_QR_CODE = 'qr_code';
    public const SOURCE_MANUEL  = 'manuel';

    protected $fillable = [
        'employe_id',
        'type',
        'photo_capture',
        'manuel',
        'motif_manuel',
        'source',
    ];

    protected $casts = [
        'manuel' => 'boolean',
    ];

    // ─── Helpers source ───────────────────────────────────────────────────────

    /** Le pointage provient de la reconnaissance faciale. */
    public function isFacial(): bool
    {
        return $this->source === self::SOURCE_FACIAL;
    }

    /** Le pointage provient d'un scan QR → doit être vérifié. */
    public function isQrCode(): bool
    {
        return $this->source === self::SOURCE_QR_CODE;
    }

    /** Le pointage a été saisi manuellement par un gestionnaire. */
    public function isManuel(): bool
    {
        return $this->source === self::SOURCE_MANUEL;
    }

    /**
     * Label lisible + couleur CSS associée à la source.
     *
     * @return array{label: string, color: string, bg: string}
     */
    public function sourceLabel(): array
    {
        return match ($this->source) {
            self::SOURCE_FACIAL  => ['label' => 'Facial',  'color' => '#6ee7b7', 'bg' => 'rgba(16,185,129,0.12)'],
            self::SOURCE_QR_CODE => ['label' => 'QR Code', 'color' => '#fde68a', 'bg' => 'rgba(245,158,11,0.12)'],
            self::SOURCE_MANUEL  => ['label' => 'Manuel',  'color' => '#c4b5fd', 'bg' => 'rgba(139,92,246,0.12)'],
            default              => ['label' => '—',       'color' => '#9ca3af', 'bg' => 'transparent'],
        };
    }

    /**
     * Le pointage appartient à un EmployeProfile (FK avec cascadeOnDelete).
     */
    public function employe(): BelongsTo
    {
        return $this->belongsTo(EmployeProfile::class, 'employe_id');
    }
}
