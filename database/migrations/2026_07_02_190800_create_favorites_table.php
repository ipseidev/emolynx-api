<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Favoris — PRIVÉS (G12), liés au compte, jamais exposés à la structure ni à un autre utilisateur.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('account_id');
            $table->string('track_id');
            $table->timestampTz('created_at')->useCurrent();

            $table->primary(['account_id', 'track_id']);
            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->foreign('track_id')->references('id')->on('audio_tracks')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
