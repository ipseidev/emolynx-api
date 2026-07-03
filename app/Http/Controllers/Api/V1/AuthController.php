<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\RecoveryChallenge;
use App\Notifications\RecoveryOtpNotification;
use App\Support\RecoveryCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    private const OTP_TTL_MINUTES = 15;
    private const OTP_MAX_ATTEMPTS = 5;                 // par challenge (secondaire)
    private const MAX_ISSUE_PER_HOUR = 3;               // envois d'OTP par email/heure (anti-flood, anti-déni-de-récup)
    private const MAX_VERIFY_FAILS_PER_HOUR = 10;       // échecs de vérif par email/heure — PERSISTE malgré ré-émission

    /** POST /auth/register — crée un compte anonyme, émet un token + un code de secours (montré une fois). */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pseudonym' => ['required', 'string', 'max:24'],
            'deviceName' => ['nullable', 'string', 'max:60'],
            'joinCode' => ['nullable', 'string', 'max:8'],
        ]);

        [$recoveryCode, $recoveryHash] = RecoveryCode::generate();

        $account = new Account(['pseudonym' => $data['pseudonym']]);
        $account->recovery_code_hash = $recoveryHash;

        // Rattachement org via code (M5) : le code porte org/structure/cohort → hérités par le compte.
        // Code absent/inconnu/expiré/révoqué → compte créé NON rattaché (soft, feedback honnête).
        $joinResolved = $account->attachByCode($data['joinCode'] ?? null);

        $account->save();
        $account->touchActivity();

        $token = $account->createToken($data['deviceName'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'account' => $this->accountResource($account),
            'recoveryCode' => $recoveryCode,          // AFFICHÉ UNE SEULE FOIS
            'joinResolved' => $joinResolved,
        ], 201);
    }

    /** POST /auth/logout — révoque le token courant. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(status: 204);
    }

    /** POST /auth/recovery/request — envoie un OTP SI l'email est un email de récupération vérifié. Réponse neutre. */
    public function recoveryRequest(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $issueKey = 'emolynx:recovery-issue:'.sha1(mb_strtolower($data['email']));

        $account = Account::whereNotNull('recovery_email_verified_at')
            ->where('recovery_email', $data['email'])
            ->first();

        // Cap d'émission par email/heure : borne l'inondation de la boîte + le déni de récupération.
        if ($account && ! RateLimiter::tooManyAttempts($issueKey, self::MAX_ISSUE_PER_HOUR)) {
            RateLimiter::hit($issueKey, 3600);
            $code = $this->issueOtp($account, 'user_recovery');
            try {
                // Notification en file (ShouldQueue) → hors du chemin requête : pas d'oracle de timing/500.
                Notification::route('mail', $account->recovery_email)
                    ->notify(new RecoveryOtpNotification($code, 'user_recovery'));
            } catch (\Throwable) {
                // best-effort : un échec d'envoi ne doit jamais distinguer un email connu (anti-énumération).
            }
        }

        // Toujours neutre : ne révèle pas si l'email est connu (anti-énumération).
        return response()->json(['status' => 'ok']);
    }

    /** POST /auth/recovery/verify — vérifie l'OTP et émet un token sur le nouvel appareil. */
    public function recoveryVerify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string'],
            'deviceName' => ['nullable', 'string', 'max:60'],
        ]);

        // Budget d'échecs PAR EMAIL (pas par IP, pas par challenge) : persiste malgré la ré-émission d'OTP
        // → ferme la boucle {request → 5 essais → re-request} qui réinitialisait le compteur (finding HIGH).
        $verifyKey = 'emolynx:recovery-verify:'.sha1(mb_strtolower($data['email']));
        if (RateLimiter::tooManyAttempts($verifyKey, self::MAX_VERIFY_FAILS_PER_HOUR)) {
            return $this->invalidCode();
        }

        $account = Account::whereNotNull('recovery_email_verified_at')
            ->where('recovery_email', $data['email'])
            ->first();

        $account = $this->consumeOtp($account, 'user_recovery', $data['code']);

        if (! $account) {
            RateLimiter::hit($verifyKey, 3600);

            return $this->invalidCode();
        }

        RateLimiter::clear($verifyKey);
        $account->touchActivity();
        $token = $account->createToken($data['deviceName'] ?? 'mobile')->plainTextToken;

        return response()->json(['token' => $token, 'account' => $this->accountResource($account)]);
    }

    /** POST /auth/recovery/code — récupération par code de secours (lookup par hash). */
    public function recoveryCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recoveryCode' => ['required', 'string'],
            'deviceName' => ['nullable', 'string', 'max:60'],
        ]);

        $account = Account::where('recovery_code_hash', RecoveryCode::hash($data['recoveryCode']))->first();

        if (! $account) {
            return $this->invalidCode();
        }

        $account->touchActivity();
        $token = $account->createToken($data['deviceName'] ?? 'mobile')->plainTextToken;

        return response()->json(['token' => $token, 'account' => $this->accountResource($account)]);
    }

    /** Crée un OTP (invalide les précédents de même finalité) et renvoie le code en clair (à envoyer). */
    private function issueOtp(Account $account, string $purpose, ?string $newEmail = null): string
    {
        $account->recoveryChallenges()->where('purpose', $purpose)->whereNull('consumed_at')->delete();

        $code = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT); // 8 chiffres (10^8)

        $account->recoveryChallenges()->create([
            'purpose' => $purpose,
            'code_hash' => hash('sha256', $code),
            'new_email' => $newEmail,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
        ]);

        return $code;
    }

    /**
     * Valide un OTP en une transaction atomique (verrou de ligne) : incrémente les tentatives,
     * consomme le challenge si le code correspond. Retourne l'Account (rechargé) ou null.
     */
    public function consumeOtp(?Account $account, string $purpose, string $code): ?Account
    {
        if (! $account) {
            return null;
        }

        return DB::transaction(function () use ($account, $purpose, $code) {
            $challenge = RecoveryChallenge::where('account_id', $account->id)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->where('attempts', '<', self::OTP_MAX_ATTEMPTS)
                ->orderByDesc('created_at')
                ->lockForUpdate()
                ->first();

            if (! $challenge) {
                return null;
            }

            $challenge->increment('attempts');

            if (! hash_equals($challenge->code_hash, hash('sha256', $code))) {
                return null;
            }

            $challenge->update(['consumed_at' => now()]);

            return $account->fresh();
        });
    }

    private function invalidCode(): JsonResponse
    {
        return response()->json(['message' => 'Code invalide ou expiré.'], 422);
    }

    private function accountResource(Account $account): array
    {
        return [
            'id' => $account->id,
            'pseudonym' => $account->pseudonym,
            'recoveryEmailSet' => $account->recovery_email_verified_at !== null,
            'hasBackupCode' => $account->recovery_code_hash !== null,
        ];
    }
}
