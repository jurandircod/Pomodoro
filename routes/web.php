<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PomodoroController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\PresetController;
use App\Models\StudySession;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [PomodoroController::class, 'index']);
Route::post('/sessions', [PomodoroController::class, 'storeSession']);
Route::get('/dashboard', [DashboardController::class, 'index']);

// API auxiliar para carregar sessões recentes (usado pelo JS)
Route::get('/api/recent-sessions', function () {
    return App\Models\StudySession::with('theme')
        ->orderBy('started_at', 'desc')
        ->limit(20)
        ->get()
        ->map(function ($s) {
            return [
                'id' => $s->id,
                'theme' => $s->theme ? $s->theme->name : 'Sem tema',
                'minutes' => $s->duration_minutes,
                'type' => $s->type ?? 'work',
                'started_at' => $s->started_at ? $s->started_at->toDateTimeString() : null,
            ];
        });
});


// CRUD para Themes e Presets
Route::resource('themes', ThemeController::class);
Route::resource('presets', PresetController::class);