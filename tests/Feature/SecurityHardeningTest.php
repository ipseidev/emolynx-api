<?php

use App\Models\Account;
use App\Notifications\RecoveryOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

it('caps recovery-OTP issuance per email (bounds flooding & guessing across re-requests)', function () {
    // On isole le plafond d'émission CONTRÔLEUR (par email) du throttle de route (coarse, par IP).
    $this->withoutMiddleware(ThrottleRequests::class);
    Notification::fake();
    $reg = postJson('/api/v1/auth/register', ['pseudonym' => 'Ana'])->assertCreated();
    $auth = ['Authorization' => 'Bearer '.$reg->json('token')];

    postJson('/api/v1/me/recovery-email', ['email' => 'ana@example.org'], $auth)->assertStatus(202);
    $code = null;
    Notification::assertSentOnDemand(RecoveryOtpNotification::class, function ($n) use (&$code) {
        $code = $n->code;

        return true;
    });
    postJson('/api/v1/me/recovery-email/verify', ['code' => $code], $auth)->assertNoContent();

    Notification::fake(); // remet le compteur à zéro : on ne compte que les envois de récupération

    // 5 demandes mais plafond d'émission par email = 3/heure → seulement 3 OTP partent.
    for ($i = 0; $i < 5; $i++) {
        postJson('/api/v1/auth/recovery/request', ['email' => 'ana@example.org'])->assertOk();
    }

    Notification::assertSentOnDemandTimes(RecoveryOtpNotification::class, 3);
});

it('rejects a non-numeric device id with 404 (route constraint, no 500)', function () {
    $reg = postJson('/api/v1/auth/register', ['pseudonym' => 'Ana'])->assertCreated();

    deleteJson('/api/v1/me/devices/not-a-number', [], ['Authorization' => 'Bearer '.$reg->json('token')])
        ->assertNotFound();
});

it('ignores recovery_email smuggled into the register payload (mass-assignment guard)', function () {
    postJson('/api/v1/auth/register', ['pseudonym' => 'Ana', 'recovery_email' => 'evil@example.org'])
        ->assertCreated();

    expect(Account::first()->recovery_email)->toBeNull();
});
