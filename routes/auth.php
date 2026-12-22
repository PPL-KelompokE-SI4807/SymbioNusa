<?php

use App\Http\Controllers\Auth\AccountIssuanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// SYM-25: halaman form tamu tidak disimpan cache browser, agar tombol Back tidak menampilkan token CSRF lama.
$noStore = 'cache.headers:no_store;private';

// FND-01 (SYM-1): Login
Route::middleware('guest')->group(function () use ($noStore) {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->middleware($noStore)->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    // Masuk 1-klik ke akun demo. Selalu didaftarkan agar route:cache tidak
    // bergantung pada .env; controller menolak (404) bila config('app.demo_login') mati.
    Route::post('/login/demo/{role}', DemoLoginController::class)
        ->whereIn('role', array_keys(DemoLoginController::ACCOUNTS))
        ->middleware('throttle:10,1')
        ->name('login.demo');

    // FND-03 (SYM-3): Reset Password
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->middleware($noStore)->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->middleware($noStore)->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::middleware(['auth', 'can:issueAccount,'.User::class, $noStore])
    ->prefix('admin/akun-mitra')->name('admin.accounts.')
    ->group(function () {
        Route::get('/', [AccountIssuanceController::class, 'create'])->name('create');
        Route::post('/', [AccountIssuanceController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::post('/kirim-ulang', [AccountIssuanceController::class, 'resend'])->middleware('throttle:10,1')->name('resend');
    });

// FND-02 (SYM-2): Logout
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
