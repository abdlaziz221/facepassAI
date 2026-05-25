<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sprint 7 — Authentification à deux facteurs (admin + gestionnaire).
     *
     * google2fa_secret    : clé TOTP chiffrée
     * google2fa_enabled   : flag d'activation
     * google2fa_confirmed : l'utilisateur a scanné et confirmé le QR
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('google2fa_secret')
                ->nullable()
                ->after('remember_token')
                ->comment('Clé secrète TOTP (chiffrée en BDD)');

            $table->boolean('google2fa_enabled')
                ->default(false)
                ->after('google2fa_secret')
                ->comment('2FA activé sur ce compte');

            $table->boolean('google2fa_confirmed')
                ->default(false)
                ->after('google2fa_enabled')
                ->comment('Confirmation du scan QR effectuée');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['google2fa_secret', 'google2fa_enabled', 'google2fa_confirmed']);
        });
    }
};
