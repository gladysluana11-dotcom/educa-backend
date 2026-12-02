<?php

namespace App\Http\Controllers;

use App\Http\Requests\MensajeContactoRequest;
use App\Http\Requests\SolicitudAdmisionRequest;
use App\Models\Comunicado;
use App\Models\Nivel;
use App\Services\PublicoService;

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

    public function enviarAdmision(SolicitudAdmisionRequest $request, PublicoService $publico)
    {
        $publico->enviarAdmision($request->validated());

        return back()->with('ok', 'Su solicitud fue enviada. La secretaría del colegio se comunicará con usted.');
    }

    public function contacto()
    {
        return view('sitio.contacto');
    }

    public function enviarContacto(MensajeContactoRequest $request, PublicoService $publico)
    {
        $publico->enviarContacto($request->validated());

        return back()->with('ok', 'Gracias por escribirnos. Le responderemos a la brevedad.');
    }
}
