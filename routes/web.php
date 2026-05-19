<?php

use App\Http\Controllers\AnalisisProdukController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmergencyResetController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PengaturanController;
use Illuminate\Support\Facades\Route;

// ─── Public: redirect root to login ─────────────────────────────────────────
Route::get('/', fn() => redirect()->route('login'));

// ─── Emergency reset (no auth — gated by token+enabled inside controller) ───
Route::get('/emergency-reset',  [EmergencyResetController::class, 'show'])->name('emergency-reset');
Route::post('/emergency-reset', [EmergencyResetController::class, 'reset'])->name('emergency-reset.post')->middleware('throttle:5,1');

// ─── Authenticated routes ────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Pelanggan
    Route::get('/pelanggan',      [PelangganController::class, 'index'])->name('pelanggan.index');
    Route::get('/pelanggan/{id}', [PelangganController::class, 'show'])->name('pelanggan.show');

    // Analisis Produk
    Route::get('/analisis-produk', AnalisisProdukController::class)->name('analisis-produk');

    // Import
    Route::get('/import',                        [ImportController::class, 'index'])->name('import.index');
    Route::post('/import/shopee',                [ImportController::class, 'shopee'])->name('import.shopee');
    Route::post('/import/tiktok',                [ImportController::class, 'tiktok'])->name('import.tiktok');
    Route::post('/import/shopee/stream',         [ImportController::class, 'shopeeStream'])->name('import.shopee.stream');
    Route::post('/import/tiktok/stream',         [ImportController::class, 'tiktokStream'])->name('import.tiktok.stream');
    // More-specific /clear/{platform} MUST come before /{importLog} to avoid capture
    Route::delete('/import/clear/{platform}',    [ImportController::class, 'clearPlatform'])->name('import.clear-platform')->middleware('role.admin');
    Route::delete('/import/{importLog}',         [ImportController::class, 'destroy'])->name('import.destroy');

    // Follow-Up
    Route::get('/follow-up',                   [FollowUpController::class, 'index'])->name('follow-up.index');
    Route::patch('/follow-up/journey/{id}',    [FollowUpController::class, 'updateJourney'])->name('follow-up.journey.update');
    Route::patch('/follow-up/segment/{id}',    [FollowUpController::class, 'updateSegment'])->name('follow-up.segment.update');
    Route::post('/follow-up/bulk',             [FollowUpController::class, 'bulk'])->name('follow-up.bulk');
    Route::get('/follow-up/export',            [FollowUpController::class, 'export'])->name('follow-up.export');

    // Pengaturan (admin only)
    Route::middleware('role.admin')->group(function () {
        Route::get('/pengaturan',                             [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::post('/pengaturan/users',                      [PengaturanController::class, 'storeUser'])->name('pengaturan.users.store');
        Route::patch('/pengaturan/users/{id}/password',       [PengaturanController::class, 'resetPassword'])->name('pengaturan.users.reset-password');
    });
});

require __DIR__.'/auth.php';
