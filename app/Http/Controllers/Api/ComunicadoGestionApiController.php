<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\Comunicado;
use App\Services\ComunicadoService;
use Illuminate\Http\Request;

class ComunicadoGestionApiController extends Controller
{
    use RespondeJson;

    public function __construct(private ComunicadoService $comunicados) {}

    public function index()
    {
        return $this->paginado($this->comunicados->listar(), fn (Comunicado $comunicado) => self::fila($comunicado));
    }

    public function store(Request $request)
    {
        return $this->ok(self::fila($this->comunicados->crear($request)), 'Comunicado guardado.', status: 201);
    }

    public function update(Request $request, Comunicado $comunicado)
    {
        return $this->ok(self::fila($this->comunicados->actualizar($request, $comunicado)), 'Comunicado actualizado.');
    }

    public function destroy(Comunicado $comunicado)
    {
        $this->comunicados->eliminar($comunicado);

        return $this->ok(null, 'Comunicado eliminado.');
    }

    private static function fila(Comunicado $comunicado): array
    {
        return [
            'id' => $comunicado->id,
            'titulo' => $comunicado->titulo,
            'contenido' => $comunicado->contenido,
            'dirigido_a' => $comunicado->dirigido_a,
            'publicado' => $comunicado->publicado,
            'fecha_publicacion' => $comunicado->fecha_publicacion?->format('d/m/Y H:i'),
            'autor' => $comunicado->autor?->name,
        ];
    }
}
