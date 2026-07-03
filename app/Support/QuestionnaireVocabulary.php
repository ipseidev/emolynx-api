<?php

namespace App\Support;

/**
 * Vocabulaire contrôlé du rituel (Annexe C). C'est l'ALLOW-LIST serveur qui applique G3 :
 * toute réponse doit être un token connu pour un (phase, step) connu — sinon rejet. Aucun texte libre
 * ne peut traverser. L'app détient les templates d'UX par type ; le backend détient ce sur-ensemble de
 * validation (V1). R·Ressentir (émotions + intensités) est traité à part (table session_states).
 */
class QuestionnaireVocabulary
{
    /**
     * Types d'audio qui PORTENT un rituel (les 'son' n'en ont pas → audio_type null).
     * `audio_type` stocké = miroir verbatim de `catalog.type` ; le vrai garde-fou côté ingestion est
     * « type non null = a un rituel » (§SessionController). Taxonomie cible du rapport : hypnose /
     * voyage-therapeutique ; le catalogue actuel utilise encore `relaxation` (re-tag à venir).
     */
    public const AUDIO_TYPES = ['hypnose', 'relaxation', 'voyage-therapeutique'];

    /** Émotions SÉLECTIONNABLES (R). 'autre' n'est jamais une émotion → c'est un flag (step 'state'). */
    public const EMOTIONS = ['stresse', 'fatigue', 'agite', 'triste', 'anxieux'];

    /** [phase => [step_key => options autorisées]]. Un token hors de ces listes = 422. */
    public const STEPS = [
        'before' => [
            'state' => ['autre'], // flag « Autre » de R ; les 5 émotions vivent dans session_states
            'breath' => ['rapide', 'superficielle', 'bloquee', 'normale', 'calme', 'profonde'],
            'resource' => ['calme', 'confiance', 'patience', 'courage', 'lacher-prise', 'confiance-corporelle', 'autre'],
            'deposit' => ['tension', 'inquietude', 'rumination', 'emotion-difficile', 'mauvaise-journee', 'conflit', 'charge-mentale', 'fatigue', 'attente', 'autre'],
        ],
        'after' => [
            'breath' => ['plus-lente', 'plus-profonde', 'plus-reguliere', 'inchangee'],
            'seen' => ['paysage', 'couleur', 'sensation', 'emotion', 'son', 'autre'],
            'resource-felt' => ['calme', 'serenite', 'legerete', 'confiance', 'energie', 'espoir', 'autre'],
        ],
    ];

    /** Steps à sélection unique (max 1 option). Les autres sont multi-select. */
    public const SINGLE = ['after.breath'];

    public static function optionsFor(string $phase, string $step): ?array
    {
        return self::STEPS[$phase][$step] ?? null;
    }

    public static function isSingle(string $phase, string $step): bool
    {
        return in_array("{$phase}.{$step}", self::SINGLE, true);
    }
}
