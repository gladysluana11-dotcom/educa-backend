<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Comunicado;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComunicadoService
{
    public function listar(): LengthAwarePaginator
    {
        return Comunicado::with('autor')->orderByDesc('id')->paginate(15);
    }

    public function crear(Request $request): Comunicado
    {
        $datos = $this->validar($request);
        $comunicado = Comunicado::create($datos + [
            'user_id' => $request->user()->id,
            'fecha_publicacion' => $datos['publicado'] ? now() : null,
        ]);
        Auditoria::registrar('crear', 'comunicados', $comunicado, $comunicado->titulo);

        return $comunicado->load('autor');
    }

    public function actualizar(Request $request, Comunicado $comunicado): Comunicado
    {
        $datos = $this->validar($request);
        if ($datos['publicado'] && ! $comunicado->fecha_publicacion) {
            $datos['fecha_publicacion'] = now();
        }
        $comunicado->update($datos);
        Auditoria::registrar('actualizar', 'comunicados', $comunicado, $comunicado->titulo);

        return $comunicado->refresh()->load('autor');
    }

    public function eliminar(Comunicado $comunicado): void
    {
        Auditoria::registrar('eliminar', 'comunicados', $comunicado, $comunicado->titulo);
        $comunicado->delete();
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'contenido' => ['required', 'string', 'max:10000'],
            'dirigido_a' => ['required', Rule::in(Comunicado::DESTINOS)],
        ]);
        $datos['publicado'] = $request->boolean('publicado');

        return $datos;
    }
}
