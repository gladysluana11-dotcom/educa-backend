<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Roles, permisos y usuario administrador inicial (matriz de roles y permisos, Actividad 56).
 */
class SeguridadSeeder extends Seeder
{
    public const PERMISOS = [
        ['dashboard.ver', 'Dashboard', 'Ver indicadores del dashboard'],
        ['usuarios.gestionar', 'Seguridad', 'Registrar y editar usuarios'],
        ['auditoria.ver', 'Seguridad', 'Consultar auditoría'],
        ['configuracion.gestionar', 'Configuración', 'Configurar institución, años, grados, secciones, cursos y docentes'],
        ['alumnos.ver', 'Alumnos', 'Consultar alumnos'],
        ['alumnos.gestionar', 'Alumnos', 'Registrar y editar alumnos y apoderados'],
        ['matriculas.ver', 'Matrículas', 'Consultar matrículas'],
        ['matriculas.gestionar', 'Matrículas', 'Registrar, confirmar, retirar y cambiar sección'],
        ['pensiones.gestionar', 'Pensiones', 'Configurar conceptos, tarifas y descuentos'],
        ['pagos.ver', 'Pagos', 'Consultar pagos y estados de cuenta'],
        ['pagos.registrar', 'Pagos', 'Registrar pagos'],
        ['pagos.anular', 'Pagos', 'Anular pagos'],
        ['deudas.ver', 'Deudas', 'Consultar deudas'],
        ['asistencia.ver', 'Asistencia', 'Consultar asistencia de alumnos'],
        ['asistencia.registrar', 'Asistencia', 'Registrar asistencia de alumnos'],
        ['asistencia.docentes', 'Asistencia', 'Consultar y justificar asistencia docente'],
        ['asistencia.marcar', 'Asistencia', 'Marcar entrada y salida propia (docente)'],
        ['avance.ver', 'Avance didáctico', 'Consultar avance de unidades'],
        ['avance.registrar', 'Avance didáctico', 'Registrar unidades y avances'],
        ['comunicados.gestionar', 'Comunicados', 'Publicar comunicados'],
        ['web.gestionar', 'Página web', 'Atender admisiones y mensajes de contacto'],
        ['reportes.ver', 'Reportes', 'Generar y exportar reportes'],
    ];

    public const MATRIZ = [
        Rol::ADMINISTRADOR => '*',
        Rol::DIRECTOR => ['dashboard.ver', 'auditoria.ver', 'alumnos.ver', 'matriculas.ver', 'pagos.ver', 'pagos.anular', 'deudas.ver',
            'asistencia.ver', 'asistencia.docentes', 'avance.ver', 'comunicados.gestionar', 'reportes.ver'],
        Rol::SECRETARIA => ['dashboard.ver', 'alumnos.ver', 'alumnos.gestionar', 'matriculas.ver', 'matriculas.gestionar',
            'asistencia.ver', 'asistencia.registrar', 'asistencia.docentes', 'comunicados.gestionar', 'web.gestionar', 'reportes.ver'],
        Rol::TESORERO => ['dashboard.ver', 'alumnos.ver', 'matriculas.ver', 'pensiones.gestionar', 'pagos.ver', 'pagos.registrar',
            'deudas.ver', 'reportes.ver'],
        Rol::DOCENTE => ['asistencia.ver', 'asistencia.registrar', 'asistencia.marcar', 'avance.ver', 'avance.registrar'],
        Rol::APODERADO => [],
    ];

    public function run(): void
    {
        foreach (self::PERMISOS as [$clave, $modulo, $desc]) {
            Permiso::updateOrCreate(['clave' => $clave], ['modulo' => $modulo, 'descripcion' => $desc]);
        }

        $descripciones = [
            Rol::ADMINISTRADOR => 'Acceso total al sistema',
            Rol::DIRECTOR => 'Supervisión, consultas, reportes y autorizaciones',
            Rol::SECRETARIA => 'Alumnos, matrículas, asistencia y página web',
            Rol::TESORERO => 'Pensiones, pagos y deudas',
            Rol::DOCENTE => 'Asistencia y avance de unidades (web y app móvil)',
            Rol::APODERADO => 'Consulta de hijos desde la app móvil',
        ];

        foreach (self::MATRIZ as $nombre => $claves) {
            $rol = Rol::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripciones[$nombre]]);
            $ids = $claves === '*' ? Permiso::pluck('id') : Permiso::whereIn('clave', $claves)->pluck('id');
            $rol->permisos()->sync($ids);
        }

        User::updateOrCreate(['email' => 'admin@salesianinnova.edu.pe'], [
            'rol_id' => Rol::where('nombre', Rol::ADMINISTRADOR)->value('id'),
            'name' => 'Administrador del Sistema',
            'password' => 'Admin2026*',
            'estado' => 'activo',
        ]);
    }
}
