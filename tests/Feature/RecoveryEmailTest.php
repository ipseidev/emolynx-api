<?php

use App\Notifications\RecoveryOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

function registerAccount(): array
{
    $r = postJson('/api/v1/auth/register', ['pseudonym' => 'Ana'])->assertCreated();

    return [$r->json('token'), $r->json('account.id')];
}

it('adds & verifies a recovery email, then recovers by email on a new device', function () {
    Notification::fake();
    [$token, $id] = registerAccount();
    $auth = ['Authorization' => "Bearer {$token}"];

    postJson('/api/v1/me/recovery-email', ['email' => 'ana@example.org'], $auth)->assertStatus(202);

    $verifyCode = null;
    Notification::assertSentOnDemand(RecoveryOtpNotification::class, function ($n) use (&$verifyCode) {
        $verifyCode = $n->code;

        return $n->purpose === 'user_email_verify';
    });

    postJson('/api/v1/me/recovery-email/verify', ['code' => $verifyCode], $auth)->assertNoContent();
    getJson('/api/v1/me', $auth)->assertJsonPath('account.recoveryEmailSet', true);

    // New device : recover via email OTP.
    postJson('/api/v1/auth/recovery/request', ['email' => 'ana@example.org'])->assertOk();

    $recoverCode = null;
    Notification::assertSentOnDemand(RecoveryOtpNotification::class, function ($n) use (&$recoverCode) {
        if ($n->purpose === 'user_recovery') {
            $recoverCode = $n->code;

            return true;
        }

        return false;
    });

    postJson('/api/v1/auth/recovery/verify', ['email' => 'ana@example.org', 'code' => $recoverCode])
        ->assertOk()
        ->assertJsonPath('account.id', $id);
});

it('never reveals whether a recovery email exists (neutral response)', function () {
    postJson('/api/v1/auth/recovery/request', ['email' => 'nobody@example.org'])
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('rejects a wrong recovery OTP', function () {
    Notification::fake();
    [$token] = registerAccount();
    $auth = ['Authorization' => "Bearer {$token}"];

    postJson('/api/v1/me/recovery-email', ['email' => 'x@example.org'], $auth)->assertStatus(202);
    postJson('/api/v1/me/recovery-email/verify', ['code' => '000000'], $auth)->assertStatus(422);
});
