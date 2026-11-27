<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ConvocatoriaController;
use App\Http\Controllers\Admin\CuestionarioController;
use App\Http\Controllers\Admin\HojaVidaController;
use App\Http\Controllers\CrmEntradaController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\EvaluarController;
use App\Http\Controllers\PostulacionController;
use App\Http\Controllers\ProfileController;
use App\Support\Portal;
use Illuminate\Support\Facades\Route;

// Redirect raíz / dashboard según rol.
// 'dashboard' existe porque los controladores stock de Breeze redirigen ahí;
// aquí no hay un dashboard genérico, así que enruta según el rol y los módulos
// activos de la instancia (config/portal.php).
$inicioSegunRol = function () {
    if (auth()->check()) {
        return auth()->user()->isAdmin()
            ? redirect(Portal::inicioAdmin())
            : redirect()->route('evaluacion.inicio');
    }
    return redirect()->route('login');
};

Route::get('/', $inicioSegunRol);
Route::get('/dashboard', $inicioSegunRol)->name('dashboard');

// Entrada del equipo desde el CRM del Club, con la sesión que ya tiene allá (sin
// segundo login). Solo responde si la instancia tiene PORTAL_CRM_API.
Route::get('/crm/entrar', [CrmEntradaController::class, 'create'])->name('crm.entrar');
Route::post('/crm/entrar', [CrmEntradaController::class, 'store'])
    ->middleware('throttle:30,1')->name('crm.entrar.store');

/*
|--------------------------------------------------------------------------
| Módulo «evaluacion» — procesos psicométricos (candidatos)
|--------------------------------------------------------------------------
*/
Route::middleware('modulo:evaluacion')->group(function () {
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
        Route::post('/fase-1/respuesta', [EvaluacionController::class, 'guardarRespuestaFase1'])
            ->middleware('throttle:120,1')->name('fase1.respuesta');
        Route::get('/fase-2',  [EvaluacionController::class, 'fase2'])->name('fase2');
        Route::post('/fase-2', [EvaluacionController::class, 'submitFase2'])->name('fase2.submit');
        Route::get('/fase-3',  [EvaluacionController::class, 'fase3'])->name('fase3');
        Route::post('/fase-3', [EvaluacionController::class, 'submitFase3'])->name('fase3.submit');
        Route::get('/gracias', [EvaluacionController::class, 'gracias'])->name('gracias');
    });
});

/*
|--------------------------------------------------------------------------
| Módulo «hojas_vida» — postulación pública por link de convocatoria
|--------------------------------------------------------------------------
*/
Route::middleware('modulo:hojas_vida')->group(function () {
    Route::middleware('throttle:40,1')->group(function () {
        Route::get('/hv/{token}',         [PostulacionController::class, 'show'])->name('postulacion.show');
        Route::get('/hv/{token}/enviada', [PostulacionController::class, 'enviada'])->name('postulacion.enviada');
    });
    Route::post('/hv/{token}', [PostulacionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('postulacion.store');
});

// Admin
Route::middleware(['auth', 'admin', 'crm'])->prefix('admin')->name('admin.')->group(function () {

    // /admin es el resumen del módulo de evaluación; en una instancia sin ese
    // módulo lleva a la sección principal de la que sí tiene.
    Route::get('/', fn () => Portal::tieneModulo('evaluacion')
        ? app(AdminController::class)->dashboard()
        : redirect(Portal::inicioAdmin())
    )->name('dashboard');

    Route::middleware('modulo:evaluacion')->group(function () {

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
        Route::get('/cuestionarios/importar',                              [CuestionarioController::class, 'importarForm'])->name('cuestionarios.importar');
        Route::post('/cuestionarios/importar',                             [CuestionarioController::class, 'importar'])->name('cuestionarios.importar.store');
        Route::get('/cuestionarios/{cuestionario}/exportar',               [CuestionarioController::class, 'exportar'])->name('cuestionarios.exportar');
        Route::post('/cuestionarios/{cuestionario}/version',               [CuestionarioController::class, 'nuevaVersion'])->name('cuestionarios.version');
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
        Route::get('/antecedentes/por-renovar',          [\App\Http\Controllers\Admin\AntecedentesController::class, 'vigencia'])->name('antecedentes.vigencia');
        Route::get('/evaluados/{evaluado}',              [AdminController::class, 'showEvaluado'])->name('evaluados.show');
        Route::post('/evaluados/{evaluado}/prueba',      [AdminController::class, 'marcarPrueba'])->name('evaluados.prueba');
        Route::post('/evaluados/{evaluado}/prueba-practica', [AdminController::class, 'guardarPruebaPractica'])->name('evaluados.prueba_practica');
        Route::delete('/evaluados/{evaluado}',           [AdminController::class, 'eliminarEvaluado'])->name('evaluados.destroy');
        Route::get('/evaluados/{evaluado}/doc/{tipo}',   [AdminController::class, 'descargarDoc'])->name('evaluados.doc');
        Route::get('/evaluados/{evaluado}/otros/{index}',[AdminController::class, 'descargarOtroDoc'])->name('evaluados.otros');

        // Verificación de antecedentes (Policía, Procuraduría, Contraloría, REDAM, Ley 1918)
        Route::post('/evaluados/{evaluado}/antecedentes/autorizacion',   [\App\Http\Controllers\Admin\AntecedentesController::class, 'autorizar'])->name('antecedentes.autorizar');
        Route::post('/evaluados/{evaluado}/antecedentes/{fuente}',       [\App\Http\Controllers\Admin\AntecedentesController::class, 'guardar'])->name('antecedentes.guardar');
        Route::get('/evaluados/{evaluado}/antecedentes/{fuente}/soporte', [\App\Http\Controllers\Admin\AntecedentesController::class, 'soporte'])->name('antecedentes.soporte');

        // Compatibilidad (ranking de candidatos por cargo)
        Route::get('/compatibilidad',                    [AdminController::class, 'compatibilidad'])->name('compatibilidad');

        // Reportes
        Route::get('/reportes',                          [AdminController::class, 'reportes'])->name('reportes');
        Route::get('/reportes/{reporte}',                [AdminController::class, 'reporte'])->name('reportes.show');
        Route::get('/reportes/{reporte}/desarrollo',     [AdminController::class, 'informeDesarrollo'])->name('reportes.desarrollo');
        Route::post('/reportes/{reporte}/regenerar',     [AdminController::class, 'regenerarReporte'])->name('reportes.regenerar');
        Route::post('/reportes/{reporte}/equipos',       [AdminController::class, 'recalcularEquipos'])->name('reportes.equipos');

        // Pesos, tope y mínimos de la compatibilidad (Administración, 25-nov).
        Route::get('/ajustes',  [\App\Http\Controllers\Admin\AjustesController::class, 'index'])->name('ajustes');
        Route::post('/ajustes', [\App\Http\Controllers\Admin\AjustesController::class, 'guardar'])->name('ajustes.guardar');
        Route::post('/reportes/{reporte}/desempeno',      [AdminController::class, 'guardarDesempeno'])->name('reportes.desempeno');
    });

    // Tablero de grupos del Club (asignación de entrenadores)
    Route::middleware('modulo:equipos')->group(function () {
        Route::get('/equipos',                           [\App\Http\Controllers\Admin\EquiposController::class, 'index'])->name('equipos');
        Route::post('/equipos/refrescar',                [\App\Http\Controllers\Admin\EquiposController::class, 'refrescar'])->name('equipos.refrescar');
    });

    // Selección de hojas de vida por convocatoria (agencia de práctica)
    Route::middleware('modulo:hojas_vida')->group(function () {
        Route::get('/convocatorias',                               [ConvocatoriaController::class, 'index'])->name('convocatorias.index');
        Route::get('/convocatorias/crear',                         [ConvocatoriaController::class, 'create'])->name('convocatorias.create');
        Route::post('/convocatorias',                              [ConvocatoriaController::class, 'store'])->name('convocatorias.store');
        Route::get('/convocatorias/{convocatoria}',                [ConvocatoriaController::class, 'show'])->name('convocatorias.show');
        Route::get('/convocatorias/{convocatoria}/editar',         [ConvocatoriaController::class, 'edit'])->name('convocatorias.edit');
        Route::put('/convocatorias/{convocatoria}',                [ConvocatoriaController::class, 'update'])->name('convocatorias.update');
        Route::delete('/convocatorias/{convocatoria}',             [ConvocatoriaController::class, 'destroy'])->name('convocatorias.destroy');
        Route::post('/convocatorias/{convocatoria}/link',          [ConvocatoriaController::class, 'alternarLink'])->name('convocatorias.link');
        Route::get('/convocatorias/{convocatoria}/informe',        [ConvocatoriaController::class, 'informe'])->name('convocatorias.informe');
        Route::post('/convocatorias/{convocatoria}/reanalizar',    [ConvocatoriaController::class, 'reanalizar'])->name('convocatorias.reanalizar');
        // AJAX: una hoja de vida por petición (así no chocan los límites de PHP
        // de archivos por petición) y un análisis por petición.
        Route::post('/convocatorias/{convocatoria}/hojas',         [ConvocatoriaController::class, 'subir'])->name('convocatorias.subir');
        Route::post('/convocatorias/{convocatoria}/procesar',      [ConvocatoriaController::class, 'procesar'])->name('convocatorias.procesar');

        Route::get('/hojas-vida/{hojaVida}',                       [HojaVidaController::class, 'show'])->name('hojas.show');
        Route::get('/hojas-vida/{hojaVida}/archivo',               [HojaVidaController::class, 'archivo'])->name('hojas.archivo');
        Route::get('/hojas-vida/{hojaVida}/foto',                  [HojaVidaController::class, 'foto'])->name('hojas.foto');
        Route::post('/hojas-vida/{hojaVida}/reanalizar',           [HojaVidaController::class, 'reanalizar'])->name('hojas.reanalizar');
        Route::delete('/hojas-vida/{hojaVida}',                    [HojaVidaController::class, 'destroy'])->name('hojas.destroy');
    });
});

// Perfil (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
