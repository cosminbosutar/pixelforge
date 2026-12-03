<?php

use App\Http\Controllers\Client\AuthController;
use App\Http\Controllers\Client\GenerationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [GenerationController::class, 'index'])->name('studio');
    Route::post('/generations', [GenerationController::class, 'store'])->name('generations.store');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
