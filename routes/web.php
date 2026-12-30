<?php

use App\Http\Controllers\AiSearchAgentController;
use App\Http\Controllers\ApplicationAssistantController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\ConnectedBrowserController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobAnalysisController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\JobDiscoveryController;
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
    Route::get('/settings/connected-browser', [ConnectedBrowserController::class, 'index'])->name('connected-browser.index');
    Route::delete('/settings/connected-browser/{session}', [ConnectedBrowserController::class, 'revoke'])->name('connected-browser.revoke');
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/jobs/{job}/interested', [ApplicationController::class, 'interested'])->name('applications.interested');
    Route::post('/jobs/{job}/applied', [ApplicationController::class, 'applied'])->name('applications.applied');
    Route::put('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');
    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::get('/ai/documents', [ApplicationAssistantController::class, 'index'])->name('ai.documents.index');
    Route::get('/ai/documents/create/{job}', [ApplicationAssistantController::class, 'create'])->name('ai.documents.create');
    Route::post('/ai/documents/create/{job}', [ApplicationAssistantController::class, 'store'])->name('ai.documents.store');
    Route::get('/ai/documents/{document}/edit', [ApplicationAssistantController::class, 'edit'])->name('ai.documents.edit');
    Route::put('/ai/documents/{document}', [ApplicationAssistantController::class, 'update'])->name('ai.documents.update');
    Route::delete('/ai/documents/{document}', [ApplicationAssistantController::class, 'destroy'])->name('ai.documents.destroy');
    Route::get('/ai/documents/{document}/download', [ApplicationAssistantController::class, 'download'])->name('ai.documents.download');
    Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
    Route::post('/jobs/{job}/analyze/{cv}', [JobAnalysisController::class, 'store'])
        ->middleware('throttle:job-analysis')
        ->name('jobs.analyze');
    Route::get('/jobs/{job}/recommended-cv', [JobAnalysisController::class, 'recommended'])
        ->name('jobs.recommended-cv');
    Route::post('/ai/search-agent', [AiSearchAgentController::class, 'store'])
        ->middleware('throttle:ai-search-agent')
        ->name('ai.search-agent');
    Route::get('/discovery', [JobDiscoveryController::class, 'index'])->name('discovery.index');
    Route::put('/discovery/preferences', [JobDiscoveryController::class, 'updatePreferences'])->name('discovery.preferences.update');
    Route::post('/discovery/keywords', [JobDiscoveryController::class, 'storeKeyword'])->name('discovery.keywords.store');
    Route::delete('/discovery/keywords/{keyword}', [JobDiscoveryController::class, 'destroyKeyword'])->name('discovery.keywords.destroy');
    Route::post('/discovery/locations', [JobDiscoveryController::class, 'storeLocation'])->name('discovery.locations.store');
    Route::delete('/discovery/locations/{location}', [JobDiscoveryController::class, 'destroyLocation'])->name('discovery.locations.destroy');
    Route::post('/discovery/search', [JobDiscoveryController::class, 'search'])->middleware('throttle:discovery-search')->name('discovery.search');
    Route::resource('cvs', CvController::class)->except(['destroy']);
    Route::delete('/cvs/{cv}', [CvController::class, 'destroy'])->name('cvs.destroy');
    Route::post('/cvs/{cv}/versions', [CvController::class, 'storeVersion'])->name('cvs.versions.store');
    Route::get('/cvs/{cv}/versions/{version}/download', [CvController::class, 'download'])->name('cvs.versions.download');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
