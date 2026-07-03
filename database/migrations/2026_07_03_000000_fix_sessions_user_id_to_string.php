<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `sessions.user_id` était un bigint (foreignId par défaut du scaffolding), incompatible avec les PK
 * UUID des authenticatables du projet (Account, OrgAdmin) → 22P02 à la connexion Filament.
 * On recrée la colonne en string. Les lignes de session sont éphémères (aucune donnée métier perdue).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessions', fn (Blueprint $table) => $table->dropColumn('user_id'));
        Schema::table('sessions', fn (Blueprint $table) => $table->string('user_id')->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('sessions', fn (Blueprint $table) => $table->dropColumn('user_id'));
        Schema::table('sessions', fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->index());
    }
};
