<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\RecoveryChallenge;
use App\Notifications\RecoveryOtpNotification;
use App\Support\RecoveryCode;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

class MeController extends Controller
{
    private const OTP_TTL_MINUTES = 15;
    private const OTP_MAX_ATTEMPTS = 5;
    private const MAX_VERIFY_FAILS_PER_HOUR = 10;

    /** GET /me */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['account' => $this->resource($request->user())]);
    }

    /** POST /me/join — rattacher / changer d'affiliation après coup (code non bloquant). */
    public function join(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:8']]);
        $account = $request->user();

        $joined = $account->attachByCode($data['code']);
        $account->save();

        // Feedback honnête (jamais bloquant) : code non reconnu → joined=false, le compte reste OK.
        return response()->json(['joined' => $joined, 'account' => $this->resource($account)]);
    }

    /** POST /me/recovery-email — démarre l'ajout d'un email de récup (vérifié AVANT activation = typo-safe). */
    public function addRecoveryEmail(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $account = $request->user();

        $account->recoveryChallenges()->where('purpose', 'user_email_verify')->whereNull('consumed_at')->delete();

        $code = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT); // 8 chiffres
        $account->recoveryChallenges()->create([
            'purpose' => 'user_email_verify',
            'code_hash' => hash('sha256', $code),
            'new_email' => $data['email'],
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
        ]);

        Notification::route('mail', $data['email'])
            ->notify(new RecoveryOtpNotification($code, 'user_email_verify'));

        return response()->json(['status' => 'sent'], 202);
    }

    /** POST /me/recovery-email/verify — confirme l'OTP et active l'email de récupération. */
    public function verifyRecoveryEmail(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $account = $request->user();

        // Budget d'échecs par compte (persiste malgré la ré-émission) — cohérent avec la récup guest.
        $verifyKey = 'emolynx:email-verify:'.$account->id;
        if (RateLimiter::tooManyAttempts($verifyKey, self::MAX_VERIFY_FAILS_PER_HOUR)) {
            return response()->json(['message' => 'Code invalide ou expiré.'], 422);
        }

        try {
            $ok = DB::transaction(function () use ($account, $data) {
                $challenge = RecoveryChallenge::where('account_id', $account->id)
                    ->where('purpose', 'user_email_verify')
                    ->whereNull('consumed_at')
                    ->where('expires_at', '>', now())
                    ->where('attempts', '<', self::OTP_MAX_ATTEMPTS)
                    ->orderByDesc('created_at')
                    ->lockForUpdate()
                    ->first();

                if (! $challenge) {
                    return false;
                }

                $challenge->increment('attempts');

                if (! hash_equals($challenge->code_hash, hash('sha256', $data['code']))) {
                    return false;
                }

                $challenge->update(['consumed_at' => now()]);
                $account->forceFill([
                    'recovery_email' => $challenge->new_email,
                    'recovery_email_verified_at' => now(),
                ])->save();

                return true;
            });
        } catch (QueryException $e) {
            // UNIQUEMENT la violation d'unicité (email déjà rattaché ailleurs) → message IDENTIQUE à
            // « code invalide » (pas d'oracle d'existence). Toute autre erreur DB remonte en vraie 500.
            if ($e->getCode() === '23505') {
                RateLimiter::hit($verifyKey, 3600);

                return response()->json(['message' => 'Code invalide ou expiré.'], 422);
            }
            throw $e;
        }

        if (! $ok) {
            RateLimiter::hit($verifyKey, 3600);

            return response()->json(['message' => 'Code invalide ou expiré.'], 422);
        }

        RateLimiter::clear($verifyKey);

        return response()->json(status: 204);
    }

    /** DELETE /me/recovery-email */
    public function deleteRecoveryEmail(Request $request): JsonResponse
    {
        $request->user()->forceFill([
            'recovery_email' => null,
            'recovery_email_verified_at' => null,
        ])->save();

        return response()->json(status: 204);
    }

    /** POST /me/recovery-code/rotate — régénère le code de secours (invalide l'ancien). */
    public function rotateRecoveryCode(Request $request): JsonResponse
    {
        [$code, $hash] = RecoveryCode::generate();
        $request->user()->forceFill(['recovery_code_hash' => $hash])->save();

        return response()->json(['recoveryCode' => $code]);
    }

    /** GET /me/devices — les jetons de l'utilisateur (jamais un input d'agrégation). */
    public function devices(Request $request): JsonResponse
    {
        $current = $request->user()->currentAccessToken()->getKey();

        $devices = $request->user()->tokens()
            ->orderByDesc('last_used_at')
            ->get(['id', 'name', 'last_used_at', 'created_at'])
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'lastUsedAt' => $t->last_used_at,
                'current' => $t->id === $current,
            ]);

        return response()->json(['devices' => $devices]);
    }

    /** DELETE /me/devices/{id} — révoque un appareil de l'utilisateur. */
    public function deleteDevice(Request $request, string $id): JsonResponse
    {
        $request->user()->tokens()->whereKey($id)->delete();

        return response()->json(status: 204);
    }

    /** DELETE /account — suppression dure (cascade tokens + challenges). */
    public function destroy(Request $request): JsonResponse
    {
        // Cascade DB : personal_access_tokens (morph) et recovery_challenges (FK cascade).
        $account = $request->user();
        $account->tokens()->delete();
        $account->delete();

        return response()->json(status: 204);
    }

    private function resource(Account $account): array
    {
        $account->loadMissing(['org:id,legal_name', 'structure:id,display_name', 'cohort:id,label']);

        return [
            'id' => $account->id,
            'pseudonym' => $account->pseudonym,
            'recoveryEmailSet' => $account->recovery_email_verified_at !== null,
            'hasBackupCode' => $account->recovery_code_hash !== null,
            // Affiliation (l'utilisateur voit SA structure — §F1) : le nom, jamais des données d'autrui.
            'org' => $account->org ? ['id' => $account->org->id, 'name' => $account->org->legal_name] : null,
            'structure' => $account->structure ? ['id' => $account->structure->id, 'name' => $account->structure->display_name] : null,
            'cohort' => $account->cohort ? ['id' => $account->cohort->id, 'label' => $account->cohort->label] : null,
        ];
    }
}
