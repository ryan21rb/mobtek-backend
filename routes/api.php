<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MateriController;
use App\Http\Controllers\Api\PeminjamanController;
use App\Http\Controllers\Api\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Ini akan otomatis membuat route untuk index, store, update, dan destroy
Route::get('/materi', [MateriController::class, 'index']);
Route::post('/materi', [MateriController::class, 'store']);
Route::put('/materi/{id}', [MateriController::class, 'update']);
Route::delete('/materi/{id}', [MateriController::class, 'destroy']);

// Endpoint Data Anggota / User
Route::get('/users', [UserController::class, 'index']);
Route::put('/users/{id}/role', [UserController::class, 'updateRole']);
// Proteksi Tambahan untuk Logout Backend
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::get('/peminjaman', [PeminjamanController::class, 'index']);
Route::post('/peminjaman', [PeminjamanController::class, 'store']);       // Menangani klik Pinjam (POST)
Route::post('/kembalikan', [PeminjamanController::class, 'kembalikan']);   // Menangani klik Kembalikan (POST)
Route::put('/peminjaman/{id}/status', [PeminjamanController::class, 'updateStatus']);