<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MetricsController;

Route::get('/monitoring', [MetricsController::class, 'dashboard'])->middleware('auth.basic');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return response()->json([
        'success' => false,
        'message' => 'Unauthenticated. Silakan login dan sertakan token JWT.',
    ], 401);
})->name('login');