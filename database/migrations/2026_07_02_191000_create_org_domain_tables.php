<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Domaine organisation (§3.8) : org → structures → cohortes, codes de join, compteur de sièges honnête.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orgs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('legal_name');
            $table->string('billing_email')->nullable();
            $table->integer('licensed_seats')->default(0);      // PLAFOND SOUPLE (jamais un gate)
            $table->string('plan')->default('trial');            // trial|active|past_due|cancelled
            $table->integer('active_window_days')->default(60);  // fenêtre d'activité des sièges
            $table->integer('declared_headcount')->nullable();   // contexte ROI (bandé, jamais dénominateur émotionnel)
            $table->date('term_start')->nullable();
            $table->date('term_end')->nullable();
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE orgs ADD CONSTRAINT orgs_plan_chk CHECK (plan IN ('trial','active','past_due','cancelled'))");

        Schema::create('structures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('org_id');
            $table->string('display_name');
            $table->string('status')->default('active');         // active|archived
            $table->timestampsTz();
            $table->foreign('org_id')->references('id')->on('orgs')->cascadeOnDelete();
        });

        Schema::create('cohorts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('org_id');
            $table->uuid('structure_id')->nullable();            // null = cohorte org-niveau
            $table->string('label');
            $table->string('status')->default('active');
            $table->timestampsTz();
            $table->foreign('org_id')->references('id')->on('orgs')->cascadeOnDelete();
            $table->foreign('structure_id')->references('id')->on('structures')->cascadeOnDelete();
        });

        Schema::create('join_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('org_id');
            $table->uuid('structure_id')->nullable();
            $table->uuid('cohort_id')->nullable();
            $table->string('code', 8)->unique();                 // [A-Z0-9] ; secret partagé rotatable
            $table->string('label')->nullable();
            $table->string('status')->default('active');         // active|revoked
            $table->date('expires_at')->nullable();
            $table->timestampsTz();
            $table->foreign('org_id')->references('id')->on('orgs')->cascadeOnDelete();
            $table->foreign('structure_id')->references('id')->on('structures')->cascadeOnDelete();
            $table->foreign('cohort_id')->references('id')->on('cohorts')->cascadeOnDelete();
        });

        // Compteur de sièges HONNÊTE (§3.8) : écrit par un job (rôle app), LU par la console (rôle dashboard).
        Schema::create('org_seat_usage', function (Blueprint $table) {
            $table->uuid('org_id')->primary();
            $table->date('as_of')->nullable();
            $table->integer('seats_used')->default(0);
            $table->integer('licensed_seats')->default(0);
            $table->timestampsTz();
            $table->foreign('org_id')->references('id')->on('orgs')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_seat_usage');
        Schema::dropIfExists('join_codes');
        Schema::dropIfExists('cohorts');
        Schema::dropIfExists('structures');
        Schema::dropIfExists('orgs');
    }
};
