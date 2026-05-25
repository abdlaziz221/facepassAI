<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pointages', function (Blueprint $table) {
            // Filtre par date (historique, calcul paie, retards)
            $table->index('created_at', 'pointages_created_at_idx');
            // Filtre par type (arrivée/départ/pause) — requêtes fréquentes
            $table->index('type', 'pointages_type_idx');
            // Index composite employé + date : couvre 90 % des requêtes métier
            $table->index(['employe_id', 'created_at'], 'pointages_employe_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('pointages', function (Blueprint $table) {
            $table->dropIndex('pointages_created_at_idx');
            $table->dropIndex('pointages_type_idx');
            $table->dropIndex('pointages_employe_date_idx');
        });
    }
};
