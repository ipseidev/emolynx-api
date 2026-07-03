<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Préférences synchronisées (§3.4, §8.2). themePreference/onboardingCompleted RESTENT device-local.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preferences', function (Blueprint $table) {
            $table->uuid('account_id')->primary();
            $table->boolean('binaural_enabled')->default(false);
            $table->unsignedTinyInteger('binaural_volume')->default(5);   // échelle 0–10
            $table->boolean('notif_programme')->default(false);            // opt-in STRICT (G9)
            $table->boolean('notif_resume')->default(false);
            $table->boolean('notif_messages')->default(false);
            $table->timestampsTz();

            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE preferences ADD CONSTRAINT preferences_volume_chk CHECK (binaural_volume BETWEEN 0 AND 10)');
    }

    public function down(): void
    {
        Schema::dropIfExists('preferences');
    }
};
