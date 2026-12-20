<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ResepController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MetricsController;

// Login & register: ketat (anti brute force), 5 request/menit per IP
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1,login');

// Rate limit umum: 60 request/menit per user/IP
Route::middleware('throttle:60,1,api')->group(function () {

    // Endpoint publik
    Route::get('/resep', [ResepController::class, 'index']);
    Route::get('/resep/{id}', [ResepController::class, 'show']);

    // Endpoint yang butuh JWT
    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::post('/resep', [ResepController::class, 'store']);
        Route::put('/resep/{id}', [ResepController::class, 'update']);
        Route::delete('/resep/{id}', [ResepController::class, 'destroy']);
    });
});;

// Monitoring (tidak dibatasi supaya dashboard tetap lancar)
Route::get('/metrics', [MetricsController::class, 'index'])->middleware('auth.basic');

// Endpoint simulasi untuk demo
if (app()->environment('local')) {
    Route::get('/demo/slow', function () {
        usleep(random_int(800, 2000) * 1000);   // tidur 0,8–2 detik
        return response()->json(['success' => true, 'message' => 'Respon lambat (simulasi)']);
    });

    Route::get('/demo/error', function () {
        throw new \RuntimeException('Error simulasi untuk monitoring');
    });
}