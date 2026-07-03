<?php

namespace App\Support;

/**
 * Garde-fou §2.4 / §12 : vocabulaire proscrit dans toute chaîne visible.
 * Miroir serveur du test client `copy-redlist.test.ts`, étendu aux impératifs culpabilisants
 * (que le matcher par mots seuls ne capte pas). Appliqué À L'ÉCRITURE (cf. AudioTrack::saving).
 */
class RedList
{
    /** Mots proscrits (comparaison insensible à la casse, sur limite de mot pour éviter les faux positifs). */
    private const WORDS = ['score', 'performance', 'objectif', 'streak', 'optimis'];

    /** Impératifs culpabilisants proscrits (sous-chaînes). */
    private const PHRASES = ['prends soin de toi', 'fais une pause'];

    /** @return string[] les termes proscrits trouvés (vide = conforme). */
    public static function violations(string $text): array
    {
        $haystack = mb_strtolower($text);
        $hits = [];

        foreach (self::WORDS as $w) {
            if (preg_match('/\b'.preg_quote($w, '/').'/u', $haystack)) {
                $hits[] = $w;
            }
        }
        foreach (self::PHRASES as $p) {
            if (str_contains($haystack, $p)) {
                $hits[] = $p;
            }
        }

        return $hits;
    }

    public static function assertClean(string $text): void
    {
        $hits = self::violations($text);
        if ($hits !== []) {
            throw new \InvalidArgumentException('Red-list : vocabulaire proscrit ('.implode(', ', $hits).').');
        }
    }
}
