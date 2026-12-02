<?php

use App\Http\Controllers\Api\AlumnoApiController;
use App\Http\Controllers\Api\ApoderadoApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CatalogoApiController;
use App\Http\Controllers\Api\ComunicadoApiController;
use App\Http\Controllers\Api\ConfiguracionApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\DocenteApiController;
use App\Http\Controllers\Api\MatriculaApiController;
use App\Http\Controllers\Api\PagoApiController;
use App\Http\Controllers\Api\PensionApiController;
use App\Http\Controllers\Api\PublicoApiController;
use App\Http\Controllers\Api\ReporteApiController;
use App\Http\Controllers\Api\SeguridadApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST v1 (Sanctum, Bearer Token) - frontend React y app móvil
| Prefijo final: /api/v1
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {

    // Públicas
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/publico/colegio', [PublicoApiController::class, 'colegio']);
    Route::get('/publico/comunicados', [PublicoApiController::class, 'comunicados']);
    Route::get('/publico/comunicados/{comunicado}', [PublicoApiController::class, 'comunicado']);
    Route::get('/publico/niveles', [PublicoApiController::class, 'niveles']);
    Route::post('/publico/admision', [PublicoApiController::class, 'enviarAdmision'])->middleware('throttle:5,1');
    Route::post('/publico/contacto', [PublicoApiController::class, 'enviarContacto'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/me', [AuthApiController::class, 'me']);
        Route::get('/comunicados', [ComunicadoApiController::class, 'index']);
        Route::get('/catalogos', [CatalogoApiController::class, 'index']);

        Route::middleware('permiso:usuarios.gestionar')->group(function () {
            Route::get('/usuarios', [SeguridadApiController::class, 'index']);
            Route::post('/usuarios', [SeguridadApiController::class, 'store']);
            Route::put('/usuarios/{usuario}', [SeguridadApiController::class, 'update']);
            Route::get('/roles', [SeguridadApiController::class, 'roles']);
        });
        Route::middleware('permiso:auditoria.ver')->group(function () {
            Route::get('/auditoria', [SeguridadApiController::class, 'auditoria']);
            Route::get('/auditoria/modulos', [SeguridadApiController::class, 'modulosAuditoria']);
        });

        // Configuración académica e institucional
        Route::middleware('permiso:configuracion.gestionar')->prefix('configuracion')->controller(ConfiguracionApiController::class)->group(function () {
            Route::get('/colegio', 'colegio');
            Route::put('/colegio', 'actualizarColegio');
            Route::get('/anios', 'anios');
            Route::post('/anios', 'guardarAnio');
            Route::post('/anios/{anio}/activar', 'activarAnio');
            Route::post('/anios/{anio}/cerrar', 'cerrarAnio');
            Route::get('/estructura', 'estructura');
            Route::post('/grados', 'guardarGrado');
            Route::post('/secciones', 'guardarSeccion');
            Route::put('/secciones/{seccion}', 'actualizarSeccion');
            Route::get('/cursos', 'cursos');
            Route::post('/cursos', 'guardarCurso');
            Route::delete('/cursos/{curso}', 'eliminarCurso');
            Route::get('/asignaciones', 'asignaciones');
            Route::post('/asignaciones', 'guardarAsignacion');
            Route::delete('/asignaciones/{asignacion}', 'eliminarAsignacion');
            Route::get('/docentes', 'docentes');
            Route::post('/docentes', 'guardarDocente');
            Route::put('/docentes/{docente}', 'actualizarDocente');
        });

        // Portal del apoderado (M12)
        Route::middleware('rol:Apoderado')->prefix('apoderado')->group(function () {
            Route::get('/hijos', [ApoderadoApiController::class, 'hijos']);
            Route::get('/hijos/{alumno}/estado-cuenta', [ApoderadoApiController::class, 'estadoCuenta']);
            Route::get('/hijos/{alumno}/pagos', [ApoderadoApiController::class, 'pagos']);
            Route::get('/hijos/{alumno}/asistencias', [ApoderadoApiController::class, 'asistencias']);
        });

        // Docente (M08, M09, M10)
        Route::middleware('rol:Docente')->prefix('docente')->group(function () {
            Route::get('/asignaciones', [DocenteApiController::class, 'asignaciones']);
            Route::get('/secciones/{seccion}/asistencia', [DocenteApiController::class, 'listaAsistencia']);
            Route::post('/secciones/{seccion}/asistencia', [DocenteApiController::class, 'guardarAsistencia']);
            Route::post('/marcar', [DocenteApiController::class, 'marcar']);
            Route::get('/mi-asistencia', [DocenteApiController::class, 'miAsistencia']);
            Route::get('/asignaciones/{asignacion}/unidades', [DocenteApiController::class, 'unidades']);
            Route::post('/unidades/{unidad}/avances', [DocenteApiController::class, 'registrarAvance']);
        });

        // Dashboard (M14)
        Route::get('/dashboard', [DashboardApiController::class, 'resumen'])->middleware('permiso:dashboard.ver');

        // Estudiantes (M03)
        Route::middleware('permiso:alumnos.ver')->group(function () {
            Route::get('/alumnos', [AlumnoApiController::class, 'index']);
            Route::get('/alumnos/{alumno}', [AlumnoApiController::class, 'show']);
        });
        Route::middleware('permiso:alumnos.gestionar')->group(function () {
            Route::post('/alumnos', [AlumnoApiController::class, 'store']);
            Route::put('/alumnos/{alumno}', [AlumnoApiController::class, 'update']);
            Route::post('/alumnos/{alumno}/apoderados', [AlumnoApiController::class, 'agregarApoderado']);
            Route::delete('/alumnos/{alumno}/apoderados/{apoderado}', [AlumnoApiController::class, 'quitarApoderado']);
            Route::post('/apoderados/{apoderado}/acceso', [AlumnoApiController::class, 'crearAcceso']);
        });
        Route::get('/alumnos/{alumno}/estado-cuenta', [PagoApiController::class, 'estadoCuenta'])
            ->middleware('permiso:pagos.ver,alumnos.ver');

        // Matrículas (M04)
        Route::middleware('permiso:matriculas.ver')->group(function () {
            Route::get('/matriculas', [MatriculaApiController::class, 'index']);
            Route::get('/matriculas/{matricula}', [MatriculaApiController::class, 'show']);
        });
        Route::middleware('permiso:matriculas.gestionar')->group(function () {
            Route::post('/matriculas', [MatriculaApiController::class, 'store']);
            Route::post('/matriculas/{matricula}/confirmar', [MatriculaApiController::class, 'confirmar']);
            Route::post('/matriculas/{matricula}/retirar', [MatriculaApiController::class, 'retirar']);
            Route::post('/matriculas/{matricula}/anular', [MatriculaApiController::class, 'anular']);
            Route::post('/matriculas/{matricula}/cambiar-seccion', [MatriculaApiController::class, 'cambiarSeccion']);
        });

        // Pensiones (M05) y deudas (M07)
        Route::middleware('permiso:pensiones.gestionar')->prefix('pensiones')->controller(PensionApiController::class)->group(function () {
            Route::get('/conceptos', 'conceptos');
            Route::post('/conceptos', 'guardarConcepto');
            Route::put('/conceptos/{concepto}', 'alternarConcepto');
            Route::get('/tarifas', 'tarifas');
            Route::post('/tarifas', 'guardarTarifa');
            Route::delete('/tarifas/{tarifa}', 'eliminarTarifa');
        });
        Route::post('/cuotas/{cuota}/descuento', [PensionApiController::class, 'descuento'])->middleware('permiso:pensiones.gestionar');
        Route::get('/deudas', [PensionApiController::class, 'deudas'])->middleware('permiso:deudas.ver');

        // Pagos (M06)
        Route::middleware('permiso:pagos.ver')->group(function () {
            Route::get('/pagos', [PagoApiController::class, 'index']);
            Route::get('/pagos/{pago}', [PagoApiController::class, 'show']);
        });
        Route::post('/pagos', [PagoApiController::class, 'store'])->middleware('permiso:pagos.registrar');
        Route::post('/pagos/{pago}/anular', [PagoApiController::class, 'anular'])->middleware('permiso:pagos.anular');

        // Reportes (M14)
        Route::middleware('permiso:reportes.ver')->prefix('reportes')->group(function () {
            Route::get('/', [ReporteApiController::class, 'lista']);
            Route::get('/{tipo}', [ReporteApiController::class, 'datos'])
                ->whereIn('tipo', ['matriculados', 'pagos', 'ingresos', 'deudas', 'asistencia', 'avance']);
        });
    });
});
