<?php

use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PemesananController;
use App\Http\Controllers\Api\ProdukTopUpController;
use Illuminate\Support\Facades\Route;

// Katalog produk dapat dibaca oleh aplikasi client tanpa login.
Route::get('/produk-topup', [ProdukTopUpController::class, 'index']);
Route::get('/produk-topup/{id}', [ProdukTopUpController::class, 'show'])
    ->whereNumber('id');

// Customer order API tetap publik. Data pelanggan dan pesanan terbentuk melalui endpoint ini.
Route::post('/pemesanan', [PemesananController::class, 'store'])
    ->middleware('throttle:30,1');

// Pengelolaan data hanya untuk administrator menggunakan HTTP Basic Auth.
Route::prefix('admin')
    ->middleware(['throttle:60,1', 'api.basic', 'admin.api'])
    ->group(function () {
        // Pelanggan: read, update, delete. Tidak menyediakan endpoint create.
        Route::get('/pelanggan', [PelangganController::class, 'index']);
        Route::get('/pelanggan/{id}', [PelangganController::class, 'show'])
            ->whereNumber('id');
        Route::put('/pelanggan/{id}', [PelangganController::class, 'update'])
            ->whereNumber('id');
        Route::delete('/pelanggan/{id}', [PelangganController::class, 'destroy'])
            ->whereNumber('id');

        // Pemesanan: read, update, delete. Pembuatan melalui POST /pemesanan publik.
        Route::get('/pemesanan', [PemesananController::class, 'index']);
        Route::get('/pemesanan/{id}', [PemesananController::class, 'show'])
            ->whereNumber('id');
        Route::put('/pemesanan/{id}', [PemesananController::class, 'update'])
            ->whereNumber('id');
        Route::delete('/pemesanan/{id}', [PemesananController::class, 'destroy'])
            ->whereNumber('id');

        // Produk top up: administrator memperoleh akses CRUD penuh.
        Route::post('/produk-topup', [ProdukTopUpController::class, 'store']);
        Route::put('/produk-topup/{id}', [ProdukTopUpController::class, 'update'])
            ->whereNumber('id');
        Route::delete('/produk-topup/{id}', [ProdukTopUpController::class, 'destroy'])
            ->whereNumber('id');
    });
