<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Org-admin = l'ACHETEUR identifiable (persona autorisée, distincte des utilisateurs anonymes).
// Auth email + mot de passe (session Filament). Invitation repliée dans la ligne (pas de table séparée).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_admins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('org_id');
            $table->string('name')->nullable();
            $table->string('password')->nullable();          // null jusqu'à acceptation d'invitation (argon2id)
            $table->string('role')->default('admin');        // owner|admin|viewer
            $table->string('status')->default('invited');    // invited|active|disabled
            $table->string('invite_token_hash')->nullable();
            $table->timestampTz('invite_expires_at')->nullable();
            $table->rememberToken();
            $table->timestampsTz();
            $table->foreign('org_id')->references('id')->on('orgs')->cascadeOnDelete();
        });

        // email en citext (case-insensible), unique. L'extension citext existe déjà (migration accounts).
        DB::statement('ALTER TABLE org_admins ADD COLUMN email citext NOT NULL');
        DB::statement('CREATE UNIQUE INDEX org_admins_email_unique ON org_admins (email)');
        DB::statement("ALTER TABLE org_admins ADD CONSTRAINT org_admins_role_chk CHECK (role IN ('owner','admin','viewer'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('org_admins');
    }
};
