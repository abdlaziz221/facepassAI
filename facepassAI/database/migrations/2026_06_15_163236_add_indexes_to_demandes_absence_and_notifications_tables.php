<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // demandes_absence : filtrée par statut sur chaque page de gestion
        // et par employe_id + dates sur le calendrier et l'historique employé
        Schema::table('demandes_absence', function (Blueprint $table) {
            $table->index('statut', 'demandes_absence_statut_idx');
            $table->index('employe_id', 'demandes_absence_employe_idx');
            $table->index('date_debut', 'demandes_absence_debut_idx');
            $table->index('date_fin', 'demandes_absence_fin_idx');
        });

        // notifications : read_at utilisé pour compter les non-lues
        // notifiable_id + notifiable_type déjà indexés par morphs()
        Schema::table('notifications', function (Blueprint $table) {
            $table->index('read_at', 'notifications_read_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('demandes_absence', function (Blueprint $table) {
            $table->dropIndex('demandes_absence_statut_idx');
            $table->dropIndex('demandes_absence_employe_idx');
            $table->dropIndex('demandes_absence_debut_idx');
            $table->dropIndex('demandes_absence_fin_idx');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_read_at_idx');
        });
    }
};
