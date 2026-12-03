<?php

use App\Http\Controllers\Admin\GenerationReportController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureUserIsAdmin::class])->prefix('admin')->group(function (): void {
    Route::get('/reports', [GenerationReportController::class, 'index'])->name('admin.reports');
});
