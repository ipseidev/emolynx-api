<?php

// Constantes garde-fous Emolynx. Cf. BACKEND_PLAN.md (§7 anonymat, §3.8 accès, §8 notifications).
// Les décisions V1 (session du 2026-07-02) sont les valeurs par défaut ci-dessous.

return [

    // --- Anonymat du dashboard (§7, R1–R5) ---
    // Aucune cellule d'agrégat n'est servie sous ce nombre d'INDIVIDUS distincts (jamais un volume de séances).
    'min_n' => (int) env('EMOLYNX_MIN_N', 5),
    // Plancher plus haut pour une cohorte (équipe) nommée, sinon elle fond dans son site/org.
    'min_n_cohort' => (int) env('EMOLYNX_MIN_N_COHORT', 8),
    // Plancher de population d'un scope (structure) : rien de fin sous ce nombre de comptes actifs distincts.
    'population_floor' => (int) env('EMOLYNX_POPULATION_FLOOR', 10),
    // Efficacité (R5) : contributeurs distincts + observations appariées mini, garde de dominance.
    'n_eff' => (int) env('EMOLYNX_N_EFF', 10),
    'min_pairs' => (int) env('EMOLYNX_MIN_PAIRS', 30),
    'dominance_max_share' => (float) env('EMOLYNX_DOMINANCE_MAX_SHARE', 0.4),

    // --- Accès organisation (§3.8) ---
    // Fenêtre d'activité d'un « siège » : un compte compte comme actif s'il l'a été dans les N derniers jours.
    'seat_active_window_days' => (int) env('EMOLYNX_SEAT_ACTIVE_WINDOW_DAYS', 60),
    // La facturation se fait sur l'effectif déclaré au contrat ; le plafond de sièges est SOUPLE (jamais bloquant).
    'seats_are_hard_cap' => false,

    // Connexion de LECTURE du dashboard : rôle restreint en prod (isolation §7). Les tests la pointent
    // sur la connexion par défaut (visibilité transactionnelle) ; l'isolation du rôle est prouvée à part.
    'dashboard_connection' => env('EMOLYNX_DASHBOARD_CONNECTION', 'pgsql_dashboard'),

    // --- Notifications (§8, §9) : opt-in strict, jamais la nuit ---
    'notifications' => [
        'send_hours' => [
            'start' => (int) env('EMOLYNX_NOTIF_HOUR_START', 8),
            'end' => (int) env('EMOLYNX_NOTIF_HOUR_END', 21),
        ],
        'max_per_week' => (int) env('EMOLYNX_NOTIF_MAX_PER_WEEK', 1),
    ],

    // --- Buckets temps macro (§ G13) — miroir de greeting.ts côté app ---
    'time_buckets' => ['matin', 'apresmidi', 'soir', 'nuit'],
];
