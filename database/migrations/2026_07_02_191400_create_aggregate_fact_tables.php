<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tables de faits (§7) : écrites par le job app (accès légitime au brut), LUES par le rôle dashboard.
// Prédicat de suppression = distinct_accounts (individus), jamais un volume de séances.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('cadence');            // month | quarter (recalculable en V1, pas gelé)
            $table->date('period_start');
            $table->date('period_end');
            $table->timestampTz('computed_at')->nullable();
            $table->unique(['cadence', 'period_start']);
        });

        Schema::create('usage_facts', function (Blueprint $table) {
            $table->id();
            $table->uuid('period_id');
            $table->string('scope_level');        // org | structure
            $table->uuid('scope_id');
            $table->string('metric');             // active_accounts | state | moment | category
            $table->string('bucket')->default(''); // valeur de la dimension ('' = pas de bucket)
            // NULL si supprimé : un compte sous le seuil n'est JAMAIS stocké (donc jamais lisible par le dashboard).
            $table->integer('distinct_accounts')->nullable();
            $table->integer('value_rounded')->nullable(); // arrondi base-5
            $table->boolean('suppressed')->default(false);

            $table->foreign('period_id')->references('id')->on('dashboard_periods')->cascadeOnDelete();
            $table->unique(['period_id', 'scope_level', 'scope_id', 'metric', 'bucket']);
        });

        Schema::create('effectiveness_facts', function (Blueprint $table) {
            $table->id();
            $table->uuid('period_id');
            $table->string('scope_level');
            $table->uuid('scope_id');
            $table->string('by_key');             // overall | emotion
            $table->string('bucket')->default(''); // emotion_id quand by_key=emotion
            $table->decimal('mean_before', 4, 2)->nullable();
            $table->decimal('mean_after', 4, 2)->nullable();
            $table->decimal('delta', 4, 2)->nullable();
            $table->integer('pct_better')->nullable();
            $table->integer('pct_same')->nullable();
            $table->integer('pct_worse')->nullable();
            $table->integer('n_obs')->nullable();             // NULL si supprimé (jamais de compte sous-seuil lisible)
            $table->integer('n_accounts')->nullable();
            $table->integer('coverage')->nullable();          // % de séances appariées (before+after)
            $table->decimal('max_account_share', 4, 3)->nullable();
            $table->boolean('suppressed')->default(false);

            $table->foreign('period_id')->references('id')->on('dashboard_periods')->cascadeOnDelete();
            $table->unique(['period_id', 'scope_level', 'scope_id', 'by_key', 'bucket']);
        });

        // Le rôle dashboard LIT les faits (le job écrit via le rôle app). Cf. migration du rôle (§7).
        if (DB::getDriverName() === 'pgsql' && DB::selectOne("SELECT 1 FROM pg_roles WHERE rolname = 'emolynx_dashboard'")) {
            foreach (['dashboard_periods', 'usage_facts', 'effectiveness_facts'] as $t) {
                DB::statement("GRANT SELECT ON {$t} TO emolynx_dashboard");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('effectiveness_facts');
        Schema::dropIfExists('usage_facts');
        Schema::dropIfExists('dashboard_periods');
    }
};
