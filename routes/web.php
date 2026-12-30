<?php

use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\DashboardController;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): View {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('cvs', CvController::class)->except(['destroy']);
    Route::delete('/cvs/{cv}', [CvController::class, 'destroy'])->name('cvs.destroy');
    Route::post('/cvs/{cv}/versions', [CvController::class, 'storeVersion'])->name('cvs.versions.store');
    Route::get('/cvs/{cv}/versions/{version}/download', [CvController::class, 'download'])->name('cvs.versions.download');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
