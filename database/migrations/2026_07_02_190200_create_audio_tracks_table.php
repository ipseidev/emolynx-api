<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Catalogue audio — miroir de AudioTrack (catalog.ts). Cf. BACKEND_PLAN §3.2.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audio_tracks', function (Blueprint $table) {
            $table->string('id')->primary();                    // slug stable = trackId transmis
            $table->string('title');
            $table->string('category');                          // court|long|programme|son
            $table->string('type')->nullable();                  // PILOTE LE QUESTIONNAIRE (§3.3) ; absent pour 'son'
            $table->integer('duration_min');
            $table->string('duration_label')->nullable();
            $table->string('format');
            $table->string('posture')->nullable();
            $table->text('description');                         // passe la red-list (§10)
            $table->jsonb('theme');                              // string[]
            $table->jsonb('resource')->nullable();               // string[]
            $table->jsonb('moments')->nullable();                // (matin|apresmidi|soir|nuit)[]
            $table->string('son_kind')->nullable();              // nature|binaural|sonotherapie
            $table->jsonb('voice_source')->nullable();           // {uri, headers?} — jamais assetId
            $table->jsonb('binaural_source')->nullable();
            $table->boolean('downloadable')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestampsTz();

            $table->index(['category', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_tracks');
    }
};
