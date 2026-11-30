<?php

namespace App\Http\Controllers;

use App\Models\Comunicado;
use App\Models\MensajeContacto;
use App\Models\Nivel;
use App\Models\SolicitudAdmision;
use Illuminate\Http\Request;

/**
 * Página web pública del colegio (M13). CU-23. RF-WEB-01..03, RF-COM-03.
 * Lee y escribe en la misma base de datos que el sistema web y la app móvil.
 */
class SitioController extends Controller
{
    private const PUBLICOS = ['publico', 'todos'];

    public function inicio()
    {
        return view('sitio.inicio', [
            'comunicados' => Comunicado::visiblesPara(self::PUBLICOS)->limit(3)->get(),
            'niveles' => Nivel::orderBy('orden')->get(),
        ]);
    }

    public function nosotros()
    {
        return view('sitio.nosotros');
    }

    public function niveles()
    {
        return view('sitio.niveles', ['niveles' => Nivel::with('grados', 'cursos')->orderBy('orden')->get()]);
    }

    public function comunicados()
    {
        return view('sitio.comunicados', ['comunicados' => Comunicado::visiblesPara(self::PUBLICOS)->paginate(9)]);
    }

    public function comunicado(Comunicado $comunicado)
    {
        abort_unless($comunicado->publicado && in_array($comunicado->dirigido_a, self::PUBLICOS, true), 404);

        return view('sitio.comunicado', compact('comunicado'));
    }

    public function admision()
    {
        return view('sitio.admision', ['niveles' => Nivel::with('grados')->orderBy('orden')->get()]);
    }

    public function enviarAdmision(Request $request)
    {
        $d = $request->validate([
            'apoderado_nombre' => ['required', 'max:120'],
            'apoderado_dni' => ['required', 'digits:8'],
            'telefono' => ['required', 'max:15'],
            'email' => ['nullable', 'email', 'max:150'],
            'alumno_nombre' => ['required', 'max:120'],
            'alumno_fecha_nacimiento' => ['required', 'date', 'before:today'],
            'nivel_id' => ['required', 'exists:niveles,id'],
            'grado_interes' => ['required', 'max:40'],
            'acepta' => ['accepted'],
        ], ['acepta.accepted' => 'Debe autorizar el tratamiento de sus datos personales (Ley N.º 29733).']);
        unset($d['acepta']);
        SolicitudAdmision::create($d + ['estado' => 'nueva']);

        return back()->with('ok', 'Su solicitud fue enviada. La secretaría del colegio se comunicará con usted.');
    }

    public function contacto()
    {
        return view('sitio.contacto');
    }

    public function enviarContacto(Request $request)
    {
        $d = $request->validate([
            'nombre' => ['required', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'max:15'],
            'asunto' => ['required', 'max:150'],
            'mensaje' => ['required', 'min:10', 'max:3000'],
        ]);
        MensajeContacto::create($d + ['leido' => false]);

        return back()->with('ok', 'Gracias por escribirnos. Le responderemos a la brevedad.');
    }
}
