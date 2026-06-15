<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\DashboardController;

Route::get('/', [UploadController::class, 'index']);
Route::get('/product-upload', [UploadController::class, 'index']);
Route::post('/uploads/store', [UploadController::class, 'store'])->name('uploads.store');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/api/stats', [DashboardController::class, 'getStatsUpdates']);
Route::get('/dashboard/logs/{uploadId}', [DashboardController::class, 'getLogs']);