<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Comunicado;
use App\Services\ComunicadoService;
use Illuminate\Http\Request;

/**
 * CU-19 Publicar comunicados. RF-COM-01.
 */
class ComunicadoController extends Controller
{
    public function __construct(private ComunicadoService $comunicados) {}

    public function index()
    {
        return view('sistema.comunicados.index', ['comunicados' => $this->comunicados->listar()]);
    }

    public function create()
    {
        return view('sistema.comunicados.form', ['comunicado' => new Comunicado(['dirigido_a' => 'todos', 'publicado' => true])]);
    }

    public function store(Request $request)
    {
        $this->comunicados->crear($request);

        return redirect()->route('sistema.comunicados.index')->with('ok', 'Comunicado guardado.');
    }

    public function edit(Comunicado $comunicado)
    {
        return view('sistema.comunicados.form', compact('comunicado'));
    }

    public function update(Request $request, Comunicado $comunicado)
    {
        $this->comunicados->actualizar($request, $comunicado);

        return redirect()->route('sistema.comunicados.index')->with('ok', 'Comunicado actualizado.');
    }

    public function destroy(Comunicado $comunicado)
    {
        $this->comunicados->eliminar($comunicado);

        return back()->with('ok', 'Comunicado eliminado.');
    }
}
