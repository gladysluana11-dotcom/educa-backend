<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Sistema\AlumnoController;
use App\Http\Controllers\Sistema\AsistenciaController;
use App\Http\Controllers\Sistema\AuditoriaController;
use App\Http\Controllers\Sistema\AvanceController;
use App\Http\Controllers\Sistema\ComunicadoController;
use App\Http\Controllers\Sistema\ConfiguracionController;
use App\Http\Controllers\Sistema\DashboardController;
use App\Http\Controllers\Sistema\DeudaController;
use App\Http\Controllers\Sistema\DocenteController;
use App\Http\Controllers\Sistema\MatriculaController;
use App\Http\Controllers\Sistema\PagoController;
use App\Http\Controllers\Sistema\PensionController;
use App\Http\Controllers\Sistema\ReporteController;
use App\Http\Controllers\Sistema\UsuarioController;
use App\Http\Controllers\Sistema\WebGestionController;
use App\Http\Controllers\SitioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Página web pública (M13)
|--------------------------------------------------------------------------
*/
Route::controller(SitioController::class)->name('sitio.')->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::get('/nosotros', 'nosotros')->name('nosotros');
    Route::get('/niveles', 'niveles')->name('niveles');
    Route::get('/comunicados', 'comunicados')->name('comunicados');
    Route::get('/comunicados/{comunicado}', 'comunicado')->name('comunicado');
    Route::get('/admision', 'admision')->name('admision');
    Route::post('/admision', 'enviarAdmision')->middleware('throttle:5,1')->name('admision.enviar');
    Route::get('/contacto', 'contacto')->name('contacto');
    Route::post('/contacto', 'enviarContacto')->middleware('throttle:5,1')->name('contacto.enviar');
});

/*
|--------------------------------------------------------------------------
| Autenticación (M01)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'formulario'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.intentar');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Sistema web de gestión escolar
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('sistema')->name('sistema.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/perfil', [DashboardController::class, 'perfil'])->name('perfil');
    Route::put('/perfil/password', [DashboardController::class, 'cambiarPassword'])->name('perfil.password');

    // M01 Seguridad
    Route::middleware('permiso:usuarios.gestionar')->group(function () {
        Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy'])
            ->parameters(['usuarios' => 'usuario']);
    });
    Route::get('/auditoria', [AuditoriaController::class, 'index'])->middleware('permiso:auditoria.ver')->name('auditoria.index');

    // M02 Configuración institucional y académica
    Route::middleware('permiso:configuracion.gestionar')->prefix('configuracion')->group(function () {
        Route::controller(ConfiguracionController::class)->group(function () {
            Route::get('/colegio', 'colegio')->name('colegio.edit');
            Route::put('/colegio', 'actualizarColegio')->name('colegio.update');
            Route::get('/anios', 'anios')->name('anios.index');
            Route::post('/anios', 'guardarAnio')->name('anios.store');
            Route::post('/anios/{anio}/activar', 'activarAnio')->name('anios.activar');
            Route::post('/anios/{anio}/cerrar', 'cerrarAnio')->name('anios.cerrar');
            Route::get('/estructura', 'estructura')->name('estructura.index');
            Route::post('/grados', 'guardarGrado')->name('grados.store');
            Route::post('/secciones', 'guardarSeccion')->name('secciones.store');
            Route::put('/secciones/{seccion}', 'actualizarSeccion')->name('secciones.update');
            Route::get('/cursos', 'cursos')->name('cursos.index');
            Route::post('/cursos', 'guardarCurso')->name('cursos.store');
            Route::delete('/cursos/{curso}', 'eliminarCurso')->name('cursos.destroy');
            Route::get('/asignaciones', 'asignaciones')->name('asignaciones.index');
            Route::post('/asignaciones', 'guardarAsignacion')->name('asignaciones.store');
            Route::delete('/asignaciones/{asignacion}', 'eliminarAsignacion')->name('asignaciones.destroy');
        });
        Route::resource('docentes', DocenteController::class)->except(['show', 'destroy']);
    });

    // M03 Alumnos y apoderados
    Route::middleware('permiso:alumnos.gestionar')->group(function () {
        Route::get('/alumnos/crear', [AlumnoController::class, 'create'])->name('alumnos.create');
        Route::post('/alumnos', [AlumnoController::class, 'store'])->name('alumnos.store');
        Route::get('/alumnos/{alumno}/editar', [AlumnoController::class, 'edit'])->name('alumnos.edit');
        Route::put('/alumnos/{alumno}', [AlumnoController::class, 'update'])->name('alumnos.update');
        Route::post('/alumnos/{alumno}/apoderados', [AlumnoController::class, 'agregarApoderado'])->name('alumnos.apoderados.store');
        Route::delete('/alumnos/{alumno}/apoderados/{apoderado}', [AlumnoController::class, 'quitarApoderado'])->name('alumnos.apoderados.destroy');
        Route::post('/apoderados/{apoderado}/acceso', [AlumnoController::class, 'crearAcceso'])->name('apoderados.acceso');
    });
    Route::middleware('permiso:alumnos.ver')->group(function () {
        Route::get('/alumnos', [AlumnoController::class, 'index'])->name('alumnos.index');
        Route::get('/alumnos/{alumno}', [AlumnoController::class, 'show'])->name('alumnos.show');
    });
    Route::get('/alumnos/{alumno}/estado-cuenta', [PagoController::class, 'estadoCuenta'])
        ->middleware('permiso:pagos.ver,alumnos.ver')->name('alumnos.estado-cuenta');

    // M04 Matrículas
    Route::middleware('permiso:matriculas.gestionar')->group(function () {
        Route::get('/matriculas/crear', [MatriculaController::class, 'create'])->name('matriculas.create');
        Route::post('/matriculas', [MatriculaController::class, 'store'])->name('matriculas.store');
        Route::post('/matriculas/{matricula}/confirmar', [MatriculaController::class, 'confirmar'])->name('matriculas.confirmar');
        Route::post('/matriculas/{matricula}/retirar', [MatriculaController::class, 'retirar'])->name('matriculas.retirar');
        Route::post('/matriculas/{matricula}/anular', [MatriculaController::class, 'anular'])->name('matriculas.anular');
        Route::post('/matriculas/{matricula}/cambiar-seccion', [MatriculaController::class, 'cambiarSeccion'])->name('matriculas.cambiar-seccion');
    });
    Route::middleware('permiso:matriculas.ver')->group(function () {
        Route::get('/matriculas', [MatriculaController::class, 'index'])->name('matriculas.index');
        Route::get('/matriculas/{matricula}', [MatriculaController::class, 'show'])->name('matriculas.show');
    });

    // M05 Pensiones
    Route::middleware('permiso:pensiones.gestionar')->controller(PensionController::class)->group(function () {
        Route::get('/pensiones/conceptos', 'conceptos')->name('conceptos.index');
        Route::post('/pensiones/conceptos', 'guardarConcepto')->name('conceptos.store');
        Route::put('/pensiones/conceptos/{concepto}', 'alternarConcepto')->name('conceptos.update');
        Route::get('/pensiones/tarifas', 'tarifas')->name('tarifas.index');
        Route::post('/pensiones/tarifas', 'guardarTarifa')->name('tarifas.store');
        Route::delete('/pensiones/tarifas/{tarifa}', 'eliminarTarifa')->name('tarifas.destroy');
        Route::post('/cuotas/{cuota}/descuento', 'descuento')->name('cuotas.descuento');
    });

    // M06 Pagos
    Route::middleware('permiso:pagos.registrar')->group(function () {
        Route::get('/pagos/crear', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/pagos', [PagoController::class, 'store'])->name('pagos.store');
    });
    Route::post('/pagos/{pago}/anular', [PagoController::class, 'anular'])->middleware('permiso:pagos.anular')->name('pagos.anular');
    Route::middleware('permiso:pagos.ver')->group(function () {
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos.show');
    });

    // M07 Deudas
    Route::get('/deudas', [DeudaController::class, 'index'])->middleware('permiso:deudas.ver')->name('deudas.index');

    // M08 / M09 Asistencia
    Route::get('/asistencia/alumnos', [AsistenciaController::class, 'alumnos'])
        ->middleware('permiso:asistencia.ver,asistencia.registrar')->name('asistencia.alumnos');
    Route::post('/asistencia/alumnos', [AsistenciaController::class, 'guardarAlumnos'])
        ->middleware('permiso:asistencia.registrar')->name('asistencia.alumnos.guardar');
    Route::get('/asistencia/docentes', [AsistenciaController::class, 'docentes'])
        ->middleware('permiso:asistencia.docentes')->name('asistencia.docentes');
    Route::post('/asistencia/docentes', [AsistenciaController::class, 'guardarDocente'])
        ->middleware('permiso:asistencia.docentes')->name('asistencia.docentes.guardar');
    Route::post('/asistencia/marcar', [AsistenciaController::class, 'marcar'])
        ->middleware('permiso:asistencia.marcar')->name('asistencia.marcar');

    // M10 Avance de unidades didácticas
    Route::middleware('permiso:avance.ver,avance.registrar')->group(function () {
        Route::get('/avances', [AvanceController::class, 'index'])->name('avances.index');
        Route::get('/avances/{asignacion}', [AvanceController::class, 'show'])->name('avances.show');
    });
    Route::middleware('permiso:avance.registrar')->group(function () {
        Route::post('/avances/{asignacion}/unidades', [AvanceController::class, 'guardarUnidad'])->name('avances.unidades.store');
        Route::post('/unidades/{unidad}/avances', [AvanceController::class, 'registrarAvance'])->name('avances.registrar');
    });

    // M11 Comunicados
    Route::resource('comunicados', ComunicadoController::class)->except(['show'])
        ->middleware('permiso:comunicados.gestionar');

    // M13 Gestión de la página web
    Route::middleware('permiso:web.gestionar')->controller(WebGestionController::class)->group(function () {
        Route::get('/web/mensajes', 'mensajes')->name('web.mensajes');
        Route::post('/web/mensajes/{mensaje}/leido', 'marcarLeido')->name('web.mensajes.leido');
        Route::get('/web/admisiones', 'admisiones')->name('web.admisiones');
        Route::put('/web/admisiones/{solicitud}', 'actualizarAdmision')->name('web.admisiones.update');
    });

    // M14 Reportes
    Route::middleware('permiso:reportes.ver')->group(function () {
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/{tipo}', [ReporteController::class, 'ver'])
            ->whereIn('tipo', ['matriculados', 'pagos', 'ingresos', 'deudas', 'asistencia', 'avance'])
            ->name('reportes.ver');
    });
});
