<?php

use App\Http\Controllers\Api\V1\AccompanimentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PreferenceController;
use App\Http\Controllers\Api\V1\SessionController;
use Illuminate\Support\Facades\Route;

// API v1 — cf. BACKEND_PLAN §4. M1 = auth & compte ; M2 = catalogue.
Route::prefix('v1')->group(function () {

    // --- Public (rate-limité, anti-abus) ---
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/recovery/request', [AuthController::class, 'recoveryRequest'])->middleware('throttle:5,1');
    Route::post('/auth/recovery/verify', [AuthController::class, 'recoveryVerify'])->middleware('throttle:6,1');
    Route::post('/auth/recovery/code', [AuthController::class, 'recoveryCode'])->middleware('throttle:5,1');

    // Streaming d'asset : route SIGNÉE (l'auth EST la signature, aucun identifiant compte — G6).
    Route::get('/assets/{track}/stream', [CatalogController::class, 'stream'])
        ->middleware('signed')->name('catalog.asset.stream');

    // --- Authentifié (token Sanctum → tokenable = Account) ---
    // (throttle par route, pas au niveau groupe : deux `throttle` empilés partagent la même clé et
    //  s'incrémentent en double — surprises garanties. On cape donc chaque route sensible/lecture.)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Catalogue (M2)
        Route::get('/catalog', [CatalogController::class, 'index'])->middleware('throttle:240,1');
        Route::get('/tracks/{id}', [CatalogController::class, 'showTrack']);
        Route::get('/tracks/{id}/asset', [CatalogController::class, 'asset']);
        Route::get('/programmes/{id}', [CatalogController::class, 'showProgramme']);

        // Séances (M3) — le point de passage privé
        Route::post('/sessions', [SessionController::class, 'store'])->middleware('throttle:60,1');
        Route::get('/sessions', [SessionController::class, 'index'])->middleware('throttle:240,1');

        // Favoris & préférences (M4) — sync ; favoris PRIVÉS (G12), notifs opt-in (G9)
        Route::get('/favorites', [FavoriteController::class, 'index'])->middleware('throttle:240,1');
        Route::put('/favorites/{trackId}', [FavoriteController::class, 'store'])->middleware('throttle:120,1');
        Route::delete('/favorites/{trackId}', [FavoriteController::class, 'destroy'])->middleware('throttle:120,1');
        Route::get('/preferences', [PreferenceController::class, 'show'])->middleware('throttle:240,1');
        Route::put('/preferences', [PreferenceController::class, 'update'])->middleware('throttle:120,1');

        // Phrases d'accompagnement (M8) — contenu servi, planifié LOCALEMENT ; opt-in strict (G9)
        Route::get('/accompaniment-phrases', [AccompanimentController::class, 'index'])->middleware('throttle:120,1');

        Route::get('/me', [MeController::class, 'show']);
        Route::post('/me/join', [MeController::class, 'join'])->middleware('throttle:20,1');
        Route::post('/me/recovery-email', [MeController::class, 'addRecoveryEmail'])->middleware('throttle:5,1');
        Route::post('/me/recovery-email/verify', [MeController::class, 'verifyRecoveryEmail'])->middleware('throttle:6,1');
        Route::delete('/me/recovery-email', [MeController::class, 'deleteRecoveryEmail']);
        Route::post('/me/recovery-code/rotate', [MeController::class, 'rotateRecoveryCode']);

        Route::get('/me/devices', [MeController::class, 'devices']);
        Route::delete('/me/devices/{id}', [MeController::class, 'deleteDevice'])->whereNumber('id');

        Route::delete('/account', [MeController::class, 'destroy']);
    });
});
