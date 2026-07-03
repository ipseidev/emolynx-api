<?php

namespace App\Support;

/**
 * Code de secours de récupération — haute entropie (~80 bits), montré UNE fois à l'inscription.
 * Stocké en sha256 (comme un token Sanctum) : lookup par égalité, jamais réversible. Cf. BACKEND_PLAN §4.1.
 */
class RecoveryCode
{
    /** @return array{0: string, 1: string} [code formaté affiché une fois, hash à stocker] */
    public static function generate(): array
    {
        $raw = strtoupper(bin2hex(random_bytes(10)));   // 20 hex chars = 80 bits
        $formatted = implode('-', str_split($raw, 5));    // XXXXX-XXXXX-XXXXX-XXXXX

        return [$formatted, self::hash($formatted)];
    }

    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    public static function hash(string $code): string
    {
        return hash('sha256', self::normalize($code));
    }
}
