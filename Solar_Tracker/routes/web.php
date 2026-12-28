<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/servo', [ServoController::class, 'index'])->name('servo.index');
    Route::post('/servo/move', [ServoController::class, 'move'])->name('servo.move');

    // Solar Tracker modus wijzigen
    Route::post('/dashboard/mode', [ModeController::class, 'setMode'])
        ->name('dashboard.mode');
});

require __DIR__.'/auth.php';
