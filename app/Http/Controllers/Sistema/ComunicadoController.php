<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Comunicado;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-19 Publicar comunicados. RF-COM-01.
 */
class ComunicadoController extends Controller
{
    public function index()
    {
        return view('sistema.comunicados.index', [
            'comunicados' => Comunicado::with('autor')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('sistema.comunicados.form', ['comunicado' => new Comunicado(['dirigido_a' => 'todos', 'publicado' => true])]);
    }

    public function store(Request $request)
    {
        $d = $this->validar($request);
        $c = Comunicado::create($d + [
            'user_id' => $request->user()->id,
            'fecha_publicacion' => $d['publicado'] ? now() : null,
        ]);
        Auditoria::registrar('crear', 'comunicados', $c, $c->titulo);

        return redirect()->route('sistema.comunicados.index')->with('ok', 'Comunicado guardado.');
    }

    public function edit(Comunicado $comunicado)
    {
        return view('sistema.comunicados.form', compact('comunicado'));
    }

    public function update(Request $request, Comunicado $comunicado)
    {
        $d = $this->validar($request);
        if ($d['publicado'] && ! $comunicado->fecha_publicacion) {
            $d['fecha_publicacion'] = now();
        }
        $comunicado->update($d);
        Auditoria::registrar('actualizar', 'comunicados', $comunicado, $comunicado->titulo);

        return redirect()->route('sistema.comunicados.index')->with('ok', 'Comunicado actualizado.');
    }

    public function destroy(Comunicado $comunicado)
    {
        Auditoria::registrar('eliminar', 'comunicados', $comunicado, $comunicado->titulo);
        $comunicado->delete();

        return back()->with('ok', 'Comunicado eliminado.');
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'titulo' => ['required', 'max:150'],
            'contenido' => ['required', 'max:10000'],
            'dirigido_a' => ['required', Rule::in(Comunicado::DESTINOS)],
        ]);
        $d['publicado'] = $request->boolean('publicado');

        return $d;
    }
}
