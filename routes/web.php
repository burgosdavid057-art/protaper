<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\EvaluarController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Redirect raíz según rol
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('evaluacion.inicio');
    }
    return redirect()->route('login');
});

// Registro vía invite link (público)
Route::get('/evaluar/{token}', [EvaluarController::class, 'bienvenida'])->name('evaluar.bienvenida');
Route::get('/evaluar/{token}/registro', [EvaluarController::class, 'registro'])->name('evaluar.registro');
Route::post('/evaluar/{token}/registro', [EvaluarController::class, 'storeRegistro'])->name('evaluar.registro.store');

// Flujo de evaluación (evaluados autenticados)
Route::middleware(['auth', 'evaluado'])->prefix('evaluacion')->name('evaluacion.')->group(function () {
    Route::get('/',        [EvaluacionController::class, 'inicio'])->name('inicio');
    Route::get('/fase-1',  [EvaluacionController::class, 'fase1'])->name('fase1');
    Route::post('/fase-1', [EvaluacionController::class, 'submitFase1'])->name('fase1.submit');
    Route::get('/fase-2',  [EvaluacionController::class, 'fase2'])->name('fase2');
    Route::post('/fase-2', [EvaluacionController::class, 'submitFase2'])->name('fase2.submit');
    Route::get('/fase-3',  [EvaluacionController::class, 'fase3'])->name('fase3');
    Route::post('/fase-3', [EvaluacionController::class, 'submitFase3'])->name('fase3.submit');
    Route::get('/gracias', [EvaluacionController::class, 'gracias'])->name('gracias');
});

// Admin
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    // Procesos (invite links) — CRUD
    Route::get('/procesos',                          [AdminController::class, 'invites'])->name('invites');
    Route::get('/procesos/crear',                    [AdminController::class, 'createInvite'])->name('invites.create');
    Route::post('/procesos',                         [AdminController::class, 'storeInvite'])->name('invites.store');
    Route::get('/procesos/{invite}',                 [AdminController::class, 'showInvite'])->name('invites.show');
    Route::get('/procesos/{invite}/editar',          [AdminController::class, 'editInvite'])->name('invites.edit');
    Route::put('/procesos/{invite}',                 [AdminController::class, 'updateInvite'])->name('invites.update');
    Route::delete('/procesos/{invite}',              [AdminController::class, 'destroyInvite'])->name('invites.destroy');
    Route::post('/procesos/{invite}/toggle',         [AdminController::class, 'toggleInvite'])->name('invites.toggle');

    // Evaluados
    Route::get('/evaluados',                         [AdminController::class, 'evaluados'])->name('evaluados');
    Route::get('/evaluados/{evaluado}',              [AdminController::class, 'showEvaluado'])->name('evaluados.show');
    Route::get('/evaluados/{evaluado}/doc/{tipo}',   [AdminController::class, 'descargarDoc'])->name('evaluados.doc');
    Route::get('/evaluados/{evaluado}/otros/{index}',[AdminController::class, 'descargarOtroDoc'])->name('evaluados.otros');

    // Reportes
    Route::get('/reportes',                          [AdminController::class, 'reportes'])->name('reportes');
    Route::get('/reportes/{reporte}',                [AdminController::class, 'reporte'])->name('reportes.show');
});

// Perfil (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
