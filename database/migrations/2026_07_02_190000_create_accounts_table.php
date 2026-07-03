<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Comptes utilisateurs finaux — pseudonyme, sans PII d'identité. Cf. BACKEND_PLAN §3.1.
return new class extends Migration
{
    public function up(): void
    {
        // citext : lookup insensible à la casse de l'email de récupération (§3.1).
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');

        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();                 // généré app-side (HasUuids)
            $table->string('pseudonym', 24);               // AFFICHAGE seul, NON unique (aucun oracle de collision)
            // Rattachement organisation — FK ajoutées en M5 (orgs/structures/cohorts n'existent pas encore) :
            $table->uuid('org_id')->nullable();
            $table->uuid('structure_id')->nullable();
            $table->uuid('cohort_id')->nullable();
            // Récupération : code de secours (sha256, haute entropie → lookup par égalité comme un token Sanctum).
            // Index simple (pas unique) : l'entropie 80 bits rend une collision astronomiquement improbable,
            // et un `unique` lèverait une 500 non gérée sur cet évènement impossible (revue M1).
            $table->string('recovery_code_hash')->nullable()->index();
            $table->timestampTz('recovery_email_verified_at')->nullable();
            $table->date('last_active_on')->nullable();    // comptabilité des sièges (§3.8) — jour seulement (G13)
            $table->string('status')->default('active');   // active|disabled ; suppression = hard delete
            $table->timestampsTz();
        });

        // recovery_email en citext (le schema builder Laravel n'a pas de type citext natif). OPTIONNEL, unique.
        DB::statement('ALTER TABLE accounts ADD COLUMN recovery_email citext NULL');
        DB::statement('CREATE UNIQUE INDEX accounts_recovery_email_unique ON accounts (recovery_email)');
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
