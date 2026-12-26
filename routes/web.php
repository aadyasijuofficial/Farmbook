<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LandController;
use App\Http\Controllers\LabourerController;
use App\Http\Controllers\LabourExpenseController;
use App\Http\Controllers\FertilizerController;
use App\Http\Controllers\CropStockController;
use App\Http\Controllers\OtherExpenseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;



Route::middleware('guest')->group(function () {
    // already handled by auth.php
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified', \App\Http\Middleware\NoCacheHeaders::class])->name('dashboard');

Route::middleware(['auth', \App\Http\Middleware\NoCacheHeaders::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('lands', LandController::class);
    Route::resource('labourers', LabourerController::class);
    Route::resource('labour', LabourExpenseController::class);
    Route::resource('fertilizers', FertilizerController::class)->except(['show']);
    Route::resource('stocks', CropStockController::class)->except(['show']);
    Route::resource('expenses', OtherExpenseController::class)->except(['show']);
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store','edit','update','destroy']);
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('export/{type}', [ExportController::class, 'export'])->name('export');
});

require __DIR__.'/auth.php';