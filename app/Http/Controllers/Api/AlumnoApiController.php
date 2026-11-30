<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use Illuminate\Http\Request;

/**
 * API: consulta de alumnos para el personal autorizado. RF-ALU-03, RF-ALU-06.
 */
class AlumnoApiController extends Controller
{
    public function index(Request $request)
    {
        $alumnos = Alumno::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('apellidos', 'like', '%'.$request->q.'%')
                ->orWhere('nombres', 'like', '%'.$request->q.'%')
                ->orWhere('dni', $request->q)))
            ->orderBy('apellidos')
            ->paginate(20);

        return response()->json([
            'ok' => true,
            'mensaje' => '',
            'data' => $alumnos->getCollection()->map(fn ($a) => [
                'id' => $a->id, 'codigo' => $a->codigo, 'dni' => $a->dni,
                'nombre' => $a->nombre_completo, 'estado' => $a->estado,
            ])->values(),
            'meta' => ['pagina' => $alumnos->currentPage(), 'ultima_pagina' => $alumnos->lastPage(), 'total' => $alumnos->total()],
        ]);
    }

    public function show(Alumno $alumno)
    {
        $alumno->load('apoderados', 'matriculas.seccion.grado.nivel', 'matriculas.anioEscolar');

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'id' => $alumno->id,
            'codigo' => $alumno->codigo,
            'dni' => $alumno->dni,
            'nombres' => $alumno->nombres,
            'apellidos' => $alumno->apellidos,
            'fecha_nacimiento' => $alumno->fecha_nacimiento->toDateString(),
            'sexo' => $alumno->sexo,
            'estado' => $alumno->estado,
            'apoderados' => $alumno->apoderados->map(fn ($p) => [
                'nombre' => $p->nombre_completo, 'parentesco' => $p->pivot->parentesco, 'telefono' => $p->telefono,
            ])->values(),
            'matriculas' => $alumno->matriculas->map(fn ($m) => [
                'codigo' => $m->codigo, 'anio' => $m->anioEscolar->anio, 'seccion' => $m->seccion->nombre_completo, 'estado' => $m->estado,
            ])->values(),
        ]]);
    }
}
