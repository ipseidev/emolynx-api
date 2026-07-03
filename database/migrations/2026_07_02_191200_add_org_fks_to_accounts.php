<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Les colonnes org_id/structure_id/cohort_id existent depuis M1 (nullable, sans contrainte).
// Maintenant que le domaine org existe, on ajoute les FK — ON DELETE SET NULL (supprimer une org/structure
// ne supprime jamais un compte ; §3.7). L'org ne peut jamais remonter d'un agrégat vers un compte (G4).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->foreign('org_id')->references('id')->on('orgs')->nullOnDelete();
            $table->foreign('structure_id')->references('id')->on('structures')->nullOnDelete();
            $table->foreign('cohort_id')->references('id')->on('cohorts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropForeign(['org_id']);
            $table->dropForeign(['structure_id']);
            $table->dropForeign(['cohort_id']);
        });
    }
};
