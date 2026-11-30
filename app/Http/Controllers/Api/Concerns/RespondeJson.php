<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;

/** Respuesta uniforme { ok, mensaje, data, meta } (RNF-16). */
trait RespondeJson
{
    protected function ok($data = null, string $mensaje = '', ?array $meta = null, int $status = 200)
    {
        $r = ['ok' => true, 'mensaje' => $mensaje, 'data' => $data];
        if ($meta) {
            $r['meta'] = $meta;
        }

        return response()->json($r, $status);
    }

    protected function paginado(LengthAwarePaginator $p, callable $map)
    {
        return $this->ok($p->getCollection()->map($map)->values(), '', [
            'pagina' => $p->currentPage(), 'ultima_pagina' => $p->lastPage(), 'total' => $p->total(),
        ]);
    }
}
