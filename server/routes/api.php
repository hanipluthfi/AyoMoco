<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookApiController;

// Tes koneksi API
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API AYOMOCO berhasil terhubung!',
    ]);
});

// API kategori
Route::get('/categories', [BookApiController::class, 'categories']);

// API CRUD buku
Route::apiResource('books', BookApiController::class);
