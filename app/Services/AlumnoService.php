<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlumnoService
{
    public const PARENTESCOS = ['Padre', 'Madre', 'Tutor', 'Abuelo(a)', 'Tío(a)', 'Hermano(a)', 'Otro'];

    public function crear(array $datos): Alumno
    {
        $apoderadoDatos = [
            'dni' => $datos['apo_dni'],
            'nombres' => $datos['apo_nombres'],
            'apellidos' => $datos['apo_apellidos'],
            'telefono' => $datos['apo_telefono'],
            'email' => $datos['apo_email'] ?? null,
        ];

        return DB::transaction(function () use ($datos, $apoderadoDatos) {
            $alumno = Alumno::create(collect($datos)->only([
                'dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'sexo', 'direccion', 'telefono', 'foto_url',
            ])->all() + ['estado' => 'activo']);
            $alumno->codigo = sprintf('A%d%05d', now()->year, $alumno->id);
            $alumno->save();
            $apoderado = Apoderado::firstOrCreate(['dni' => $apoderadoDatos['dni']], $apoderadoDatos);
            $alumno->apoderados()->attach($apoderado->id, [
                'parentesco' => $datos['apo_parentesco'],
                'es_responsable_pago' => true,
            ]);
            Auditoria::registrar('crear', 'alumnos', $alumno, $alumno->codigo.' '.$alumno->nombre_completo);

            return $alumno;
        });
    }

    public function actualizar(Alumno $alumno, array $datos): Alumno
    {
        $alumno->update($datos);
        Auditoria::registrar('actualizar', 'alumnos', $alumno, $alumno->codigo);

        return $alumno;
    }

    public function vincular(Alumno $alumno, array $datos): Apoderado
    {
        $apoderado = Apoderado::firstOrCreate(
            ['dni' => $datos['dni']],
            [
                'nombres' => $datos['nombres'], 'apellidos' => $datos['apellidos'],
                'telefono' => $datos['telefono'], 'email' => $datos['email'] ?? null,
            ]
        );
        if ($alumno->apoderados()->where('apoderados.id', $apoderado->id)->exists()) {
            throw ValidationException::withMessages(['dni' => 'El apoderado ya está vinculado a este alumno.']);
        }
        $alumno->apoderados()->attach($apoderado->id, [
            'parentesco' => $datos['parentesco'],
            'es_responsable_pago' => (bool) ($datos['es_responsable_pago'] ?? false),
        ]);
        Auditoria::registrar('vincular_apoderado', 'alumnos', $alumno, 'Apoderado DNI '.$apoderado->dni);

        return $apoderado;
    }

    public function desvincular(Alumno $alumno, Apoderado $apoderado): void
    {
        if ($alumno->apoderados()->count() <= 1) {
            throw ValidationException::withMessages(['apoderado' => 'El alumno debe tener al menos un apoderado.']);
        }
        $alumno->apoderados()->detach($apoderado->id);
        Auditoria::registrar('desvincular_apoderado', 'alumnos', $alumno, 'Apoderado DNI '.$apoderado->dni);
    }

    public function crearAcceso(Apoderado $apoderado, string $email): User
    {
        if ($apoderado->user_id) {
            throw ValidationException::withMessages(['email' => 'El apoderado ya tiene una cuenta de acceso.']);
        }

        return DB::transaction(function () use ($apoderado, $email) {
            $usuario = User::create([
                'rol_id' => Rol::where('nombre', Rol::APODERADO)->value('id'),
                'name' => $apoderado->nombres.' '.$apoderado->apellidos,
                'email' => $email,
                'password' => $apoderado->dni,
                'estado' => 'activo',
            ]);
            $apoderado->update(['user_id' => $usuario->id, 'email' => $email]);
            Auditoria::registrar('crear_acceso', 'alumnos', $apoderado, $email);

            return $usuario;
        });
    }
}
