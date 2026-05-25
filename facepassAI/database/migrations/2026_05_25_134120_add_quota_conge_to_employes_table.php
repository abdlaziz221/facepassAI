<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 6+ — Solde de congés annuels.
     *
     * quota_conge_annuel : nombre de jours accordés par l'entreprise (défaut 24)
     * conges_pris        : jours consommés sur l'année civile en cours
     */
    public function up(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            $table->unsignedSmallInteger('quota_conge_annuel')
                ->default(24)
                ->after('salaire_brut')
                ->comment('Jours de congé annuels accordés (défaut 24)');

            $table->unsignedSmallInteger('conges_pris')
                ->default(0)
                ->after('quota_conge_annuel')
                ->comment('Jours de congé consommés sur l\'année civile courante');
        });
    }

    public function down(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            $table->dropColumn(['quota_conge_annuel', 'conges_pris']);
        });
    }
};
