<?php

use App\Http\Controllers\Org\InvitationController;
use App\Http\Controllers\Org\PosterController;
use App\Http\Controllers\Org\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

// Console organisation (hors panel Filament /org pour éviter toute collision de routes).
Route::get('/invite/{token}', [InvitationController::class, 'show'])->name('org.invite.show');
Route::post('/invite/{token}', [InvitationController::class, 'accept'])->name('org.invite.accept');

Route::middleware('auth:org_admin')->group(function () {
    Route::get('/poster/{joinCode}', [PosterController::class, 'show'])->name('org.join-code.poster');
    Route::get('/report', [ReportController::class, 'html'])->name('org.report');
    Route::get('/report.csv', [ReportController::class, 'csv'])->name('org.report.csv');
});
