<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 7 — Pointage par QR code.
     *
     * qr_token : jeton unique signé par employé (UUID v4).
     * Utilisé pour générer le QR à scanner depuis le kiosque.
     */
    public function up(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            $table->uuid('qr_token')
                ->nullable()
                ->unique()
                ->after('encodage_facial')
                ->comment('Jeton QR code unique pour le pointage alternatif');
        });
    }

    public function down(): void
    {
        Schema::table('employes', function (Blueprint $table) {
            $table->dropColumn('qr_token');
        });
    }
};
