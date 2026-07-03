<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('lets the dashboard DB role read aggregate & org/reference tables', function () {
    foreach (['org_seat_usage', 'orgs', 'structures', 'audio_tracks', 'usage_facts', 'effectiveness_facts', 'dashboard_periods'] as $t) {
        expect(DB::connection('pgsql_dashboard')->table($t)->count())->toBeInt();
    }
});

it('forbids the dashboard DB role from reading ANY individual table (G4, DB level)', function () {
    $individual = [
        'accounts', 'sessions_journal', 'session_states', 'session_answers',
        'favorites', 'preferences', 'recovery_challenges', 'personal_access_tokens',
    ];

    foreach ($individual as $t) {
        expect(fn () => DB::connection('pgsql_dashboard')->table($t)->count())
            ->toThrow(\Illuminate\Database\QueryException::class, 'permission denied');
    }

    // …ni la séquence d'une table individuelle (last_value = volume global) — pas de grant de séquences.
    expect(fn () => DB::connection('pgsql_dashboard')->select('SELECT last_value FROM session_states_id_seq'))
        ->toThrow(\Illuminate\Database\QueryException::class, 'permission denied');
});
