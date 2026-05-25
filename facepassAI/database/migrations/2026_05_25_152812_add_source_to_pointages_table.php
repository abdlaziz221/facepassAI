<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 7 — Traçabilité de la source d'un pointage.
     *
     * facial   : reconnaissance faciale (valeur par défaut, flux normal)
     * qr_code  : scan du QR code personnel (backup, à vérifier par le gestionnaire)
     * manuel   : saisie manuelle par un gestionnaire / admin
     *
     * Les pointages QR sont aussi marqués manuel = true afin qu'ils apparaissent
     * dans la file "à vérifier" du gestionnaire, comme les pointages manuels.
     */
    public function up(): void
    {
        Schema::table('pointages', function (Blueprint $table) {
            $table->enum('source', ['facial', 'qr_code', 'manuel'])
                ->default('facial')
                ->after('manuel')
                ->comment('Origine du pointage : facial (biométrique), qr_code (backup), manuel (gestionnaire)');
        });
    }

    public function down(): void
    {
        Schema::table('pointages', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
