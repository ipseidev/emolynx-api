<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Phrases d'accompagnement (§8/§9) — contenu éditorial servi au client, qui planifie LOCALEMENT.
// Red-list appliquée à l'écriture (§10/G8). Rotation par tirage aléatoire côté endpoint.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accompaniment_phrases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('register');   // validation | reconnaissance | apaisement | autorisation
            $table->text('text');
            $table->boolean('active')->default(true);
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE accompaniment_phrases ADD CONSTRAINT accompaniment_register_chk CHECK (register IN ('validation','reconnaissance','apaisement','autorisation'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('accompaniment_phrases');
    }
};
