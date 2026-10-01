<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CuestionarioController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\EvaluarController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Redirect raíz / dashboard según rol.
// 'dashboard' existe porque los controladores stock de Breeze redirigen ahí;
// aquí no hay un dashboard genérico, así que enruta según el rol.
$inicioSegunRol = function () {
    if (auth()->check()) {
        return auth()->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('evaluacion.inicio');
    }
    return redirect()->route('login');
};

Route::get('/', $inicioSegunRol);
Route::get('/dashboard', $inicioSegunRol)->name('dashboard');

// Registro vía invite link (público) — con límite de tasa por IP para evitar abuso/spam.
Route::middleware('throttle:40,1')->group(function () {
    Route::get('/evaluar/{token}', [EvaluarController::class, 'bienvenida'])->name('evaluar.bienvenida');
    Route::get('/evaluar/{token}/registro', [EvaluarController::class, 'registro'])->name('evaluar.registro');
});
Route::post('/evaluar/{token}/registro', [EvaluarController::class, 'storeRegistro'])
    ->middleware('throttle:10,1')
    ->name('evaluar.registro.store');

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

    // Cuestionarios (formularios de las fases) — CRUD + preguntas
    Route::get('/cuestionarios',                                       [CuestionarioController::class, 'index'])->name('cuestionarios');
    Route::get('/cuestionarios/crear',                                 [CuestionarioController::class, 'create'])->name('cuestionarios.create');
    Route::post('/cuestionarios',                                      [CuestionarioController::class, 'store'])->name('cuestionarios.store');
    Route::get('/cuestionarios/{cuestionario}',                        [CuestionarioController::class, 'show'])->name('cuestionarios.show');
    Route::put('/cuestionarios/{cuestionario}',                        [CuestionarioController::class, 'update'])->name('cuestionarios.update');
    Route::delete('/cuestionarios/{cuestionario}',                     [CuestionarioController::class, 'destroy'])->name('cuestionarios.destroy');
    Route::get('/cuestionarios/{cuestionario}/preguntas/crear',        [CuestionarioController::class, 'createPregunta'])->name('cuestionarios.preguntas.create');
    Route::post('/cuestionarios/{cuestionario}/preguntas',             [CuestionarioController::class, 'storePregunta'])->name('cuestionarios.preguntas.store');
    Route::get('/cuestionarios/{cuestionario}/preguntas/{pregunta}/editar', [CuestionarioController::class, 'editPregunta'])->name('cuestionarios.preguntas.edit');
    Route::put('/cuestionarios/{cuestionario}/preguntas/{pregunta}',   [CuestionarioController::class, 'updatePregunta'])->name('cuestionarios.preguntas.update');
    Route::delete('/cuestionarios/{cuestionario}/preguntas/{pregunta}',[CuestionarioController::class, 'destroyPregunta'])->name('cuestionarios.preguntas.destroy');
    // DISC — bloques
    Route::get('/cuestionarios/{cuestionario}/bloques/crear',          [CuestionarioController::class, 'createBloque'])->name('cuestionarios.bloques.create');
    Route::post('/cuestionarios/{cuestionario}/bloques',               [CuestionarioController::class, 'storeBloque'])->name('cuestionarios.bloques.store');
    Route::get('/cuestionarios/{cuestionario}/bloques/{bloque}/editar',[CuestionarioController::class, 'editBloque'])->name('cuestionarios.bloques.edit');
    Route::put('/cuestionarios/{cuestionario}/bloques/{bloque}',       [CuestionarioController::class, 'updateBloque'])->name('cuestionarios.bloques.update');
    Route::delete('/cuestionarios/{cuestionario}/bloques/{bloque}',    [CuestionarioController::class, 'destroyBloque'])->name('cuestionarios.bloques.destroy');
    // Situacional — situaciones
    Route::get('/cuestionarios/{cuestionario}/situaciones/crear',           [CuestionarioController::class, 'createSituacion'])->name('cuestionarios.situaciones.create');
    Route::post('/cuestionarios/{cuestionario}/situaciones',                [CuestionarioController::class, 'storeSituacion'])->name('cuestionarios.situaciones.store');
    Route::get('/cuestionarios/{cuestionario}/situaciones/{situacion}/editar',[CuestionarioController::class, 'editSituacion'])->name('cuestionarios.situaciones.edit');
    Route::put('/cuestionarios/{cuestionario}/situaciones/{situacion}',     [CuestionarioController::class, 'updateSituacion'])->name('cuestionarios.situaciones.update');
    Route::delete('/cuestionarios/{cuestionario}/situaciones/{situacion}',  [CuestionarioController::class, 'destroySituacion'])->name('cuestionarios.situaciones.destroy');

    // Evaluados
    Route::get('/evaluados',                         [AdminController::class, 'evaluados'])->name('evaluados');
    Route::get('/evaluados/{evaluado}',              [AdminController::class, 'showEvaluado'])->name('evaluados.show');
    Route::get('/evaluados/{evaluado}/doc/{tipo}',   [AdminController::class, 'descargarDoc'])->name('evaluados.doc');
    Route::get('/evaluados/{evaluado}/otros/{index}',[AdminController::class, 'descargarOtroDoc'])->name('evaluados.otros');

    // Verificación de antecedentes (Policía, Procuraduría, Contraloría, REDAM, Ley 1918)
    Route::post('/evaluados/{evaluado}/antecedentes/autorizacion',   [\App\Http\Controllers\Admin\AntecedentesController::class, 'autorizar'])->name('antecedentes.autorizar');
    Route::post('/evaluados/{evaluado}/antecedentes/{fuente}',       [\App\Http\Controllers\Admin\AntecedentesController::class, 'guardar'])->name('antecedentes.guardar');
    Route::get('/evaluados/{evaluado}/antecedentes/{fuente}/soporte', [\App\Http\Controllers\Admin\AntecedentesController::class, 'soporte'])->name('antecedentes.soporte');

    // Compatibilidad (ranking de candidatos por cargo)
    // Tablero de grupos del Club (asignación de entrenadores)
    Route::get('/equipos',                           [\App\Http\Controllers\Admin\EquiposController::class, 'index'])->name('equipos');
    Route::post('/equipos/refrescar',                [\App\Http\Controllers\Admin\EquiposController::class, 'refrescar'])->name('equipos.refrescar');

    Route::get('/compatibilidad',                    [AdminController::class, 'compatibilidad'])->name('compatibilidad');

    // Reportes
    Route::get('/reportes',                          [AdminController::class, 'reportes'])->name('reportes');
    Route::get('/reportes/{reporte}',                [AdminController::class, 'reporte'])->name('reportes.show');
    Route::post('/reportes/{reporte}/regenerar',     [AdminController::class, 'regenerarReporte'])->name('reportes.regenerar');
    Route::post('/reportes/{reporte}/desempeno',      [AdminController::class, 'guardarDesempeno'])->name('reportes.desempeno');
});

// Perfil (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
