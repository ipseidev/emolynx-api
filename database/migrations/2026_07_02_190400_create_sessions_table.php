<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Historique de séances — le point de passage privé (§3.3). Piloté par template PAR TYPE (Annexe C).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions_journal', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->string('track_id')->nullable();               // null-guard si le catalogue évolue
            $table->string('audio_type')->nullable();             // dérivé du track (hypnose|voyage-therapeutique) ; null pour 'son'
            $table->unsignedSmallInteger('questionnaire_version')->default(1);
            $table->date('occurred_on');                           // completedAt TRONQUÉ AU JOUR (minimisation G13)
            $table->string('time_bucket');                         // matin|apresmidi|soir|nuit
            $table->string('client_idempotency_key')->nullable();  // UUIDv4 opaque
            // PAS de created_at/updated_at fin (G13) : un horodatage à la ms dans le journal privé serait
            // exactement la trace temporelle que le produit promet de ne PAS garder. Séance = write-once ;
            // le jour macro vit dans occurred_on. (Session::$timestamps = false.)

            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('track_id')->references('id')->on('audio_tracks')->nullOnDelete();
            $table->unique(['account_id', 'client_idempotency_key']);
            $table->index(['account_id', 'occurred_on']);
        });

        DB::statement("ALTER TABLE sessions_journal ADD CONSTRAINT sessions_time_bucket_chk CHECK (time_bucket IN ('matin','apresmidi','soir','nuit'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions_journal');
    }
};
