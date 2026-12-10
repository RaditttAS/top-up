<?php

use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PemesananController;
use App\Http\Controllers\ProdukTopUpController;
use Illuminate\Support\Facades\Route;

// Halaman pemesanan pelanggan tetap publik dan tidak memerlukan login.
Route::redirect('/', '/skinku');
Route::get('/skinku', [PemesananController::class, 'orderForm'])->name('home');
Route::post('/pesan', [PemesananController::class, 'placeOrder'])->name('pemesanan.place');

// Autentikasi khusus admin.
Route::prefix('admin')->name('admin.')->middleware('guest')->group(function () {
    Route::get('/login', [AdminLoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.process');
});

// Semua halaman pengelolaan hanya dapat diakses oleh admin yang sudah login.
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', fn () => redirect()->route('pemesanan.index'))
        ->name('admin.dashboard');

    Route::post('/logout', [AdminLoginController::class, 'logout'])->name('admin.logout');

    // Nama route resource dipertahankan agar redirect dan tautan Blade yang sudah ada tetap berfungsi.
    Route::resource('pemesanan', PemesananController::class);
    Route::resource('pelanggan', PelangganController::class);
    Route::resource('produk-topup', ProdukTopUpController::class);
});
