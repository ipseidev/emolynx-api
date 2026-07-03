<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// OTP à usage unique et durée courte — récupération de compte & vérification d'email. Cf. BACKEND_PLAN §4.1.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recovery_challenges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->string('purpose');                 // user_recovery | user_email_verify
            $table->string('code_hash');               // sha256 de l'OTP (jamais l'OTP en clair)
            $table->string('new_email')->nullable();   // adresse en attente (email_verify)
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestampTz('expires_at');
            $table->timestampTz('consumed_at')->nullable();
            $table->timestampsTz();

            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->index(['account_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recovery_challenges');
    }
};
