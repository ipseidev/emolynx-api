<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// R·Ressentir — COMMUN à tous les types, de première classe (socle de l'efficacité, §14).
// Intensités brutes, jamais scorées (G7). 5 émotions SÉLECTIONNABLES seulement (§3.3) ; 'autre' = flag.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_states', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id');
            $table->string('emotion_id');
            $table->unsignedTinyInteger('intensity_before');
            $table->unsignedTinyInteger('intensity_after')->nullable();

            $table->foreign('session_id')->references('id')->on('sessions_journal')->cascadeOnDelete();
            $table->unique(['session_id', 'emotion_id']); // une seule ligne par émotion (R fiable, anti double-comptage)
        });

        DB::statement("ALTER TABLE session_states ADD CONSTRAINT session_states_emotion_chk CHECK (emotion_id IN ('stresse','fatigue','agite','triste','anxieux'))");
        DB::statement('ALTER TABLE session_states ADD CONSTRAINT session_states_before_chk CHECK (intensity_before BETWEEN 0 AND 10)');
        DB::statement('ALTER TABLE session_states ADD CONSTRAINT session_states_after_chk CHECK (intensity_after IS NULL OR intensity_after BETWEEN 0 AND 10)');
    }

    public function down(): void
    {
        Schema::dropIfExists('session_states');
    }
};
