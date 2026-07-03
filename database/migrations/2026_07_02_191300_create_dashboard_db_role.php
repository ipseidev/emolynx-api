<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rôle Postgres `emolynx_dashboard` — l'isolation G4 au niveau DB (défense en profondeur).
 * La console admin + le dashboard s'y connectent : CRUD sur le domaine org, LECTURE sur les
 * tables de faits/référence, et ZÉRO privilège sur les tables individuelles (accounts, sessions, etc.).
 * Même une régression applicative ne peut donc pas lire un individu. Cf. BACKEND_PLAN §7.
 */
return new class extends Migration
{
    /** CRUD (console gère ces tables). */
    private array $crud = ['orgs', 'structures', 'cohorts', 'join_codes', 'org_admins'];

    /** Lecture seule (agrégats / référence). */
    private array $readonly = ['org_seat_usage', 'audio_tracks', 'programmes', 'programme_days'];

    /** INTERDITES — données individuelles : aucun grant, REVOKE explicite. */
    private array $forbidden = [
        'accounts', 'sessions_journal', 'session_states', 'session_answers',
        'favorites', 'preferences', 'recovery_challenges', 'personal_access_tokens',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! DB::selectOne("SELECT 1 FROM pg_roles WHERE rolname = 'emolynx_dashboard'")) {
            $pw = (string) env('DB_DASHBOARD_PASSWORD', 'dashboard_dev_pw');
            // Quoter proprement (PDO) — pas de strip : le mot de passe du rôle correspond EXACTEMENT à
            // celui de la connexion pgsql_dashboard, sinon l'auth échoue silencieusement.
            DB::statement('CREATE ROLE emolynx_dashboard LOGIN PASSWORD '.DB::getPdo()->quote($pw));
        }

        $db = DB::selectOne('SELECT current_database() AS db')->db;
        DB::statement("GRANT CONNECT ON DATABASE \"{$db}\" TO emolynx_dashboard");
        DB::statement('GRANT USAGE ON SCHEMA public TO emolynx_dashboard');

        foreach ($this->crud as $t) {
            DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON {$t} TO emolynx_dashboard");
        }
        // PAS de grant de séquences : toutes les tables CRUD ont une PK UUID (aucune séquence à l'INSERT).
        // Un `GRANT ON ALL SEQUENCES` exposerait les séquences bigserial des tables individuelles
        // (session_states_id_seq… → last_value = volume global) — proscrit (G13/G4).

        foreach ($this->readonly as $t) {
            DB::statement("GRANT SELECT ON {$t} TO emolynx_dashboard");
        }

        foreach ($this->forbidden as $t) {
            DB::statement("REVOKE ALL ON {$t} FROM emolynx_dashboard"); // explicite (déjà 0 par défaut)
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $db = DB::selectOne('SELECT current_database() AS db')->db;
        // Révoquer avant de pouvoir dropper le rôle (sinon "role cannot be dropped because objects depend").
        DB::statement('REVOKE ALL ON ALL TABLES IN SCHEMA public FROM emolynx_dashboard');
        DB::statement('REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM emolynx_dashboard');
        DB::statement('REVOKE USAGE ON SCHEMA public FROM emolynx_dashboard');
        DB::statement("REVOKE CONNECT ON DATABASE \"{$db}\" FROM emolynx_dashboard");
        DB::statement('DROP ROLE IF EXISTS emolynx_dashboard');
    }
};
