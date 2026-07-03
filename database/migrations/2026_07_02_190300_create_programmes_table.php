<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Programmes = séquence ordonnée d'audios (§3.2, §10). Un programme est AUSSI un audio_track
// « programme » browsable (grille + countByCategory du client) ET une séquence de jours ici.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programmes', function (Blueprint $table) {
            $table->string('id')->primary();       // slug
            $table->string('title');
            $table->text('description');
            $table->boolean('active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('programme_days', function (Blueprint $table) {
            $table->id();
            $table->string('programme_id');
            $table->unsignedSmallInteger('day_index');   // 1..7
            $table->string('track_id');
            $table->timestampsTz();

            $table->foreign('programme_id')->references('id')->on('programmes')->cascadeOnDelete();
            $table->foreign('track_id')->references('id')->on('audio_tracks')->cascadeOnDelete();
            $table->unique(['programme_id', 'day_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_days');
        Schema::dropIfExists('programmes');
    }
};
