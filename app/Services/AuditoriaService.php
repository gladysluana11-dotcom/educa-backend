<?php

namespace App\Services;

use App\Models\Auditoria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class AuditoriaService
{
    public function buscar(Request $request): LengthAwarePaginator
    {
        $request->validate([
            'modulo' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return Auditoria::with('usuario')
            ->when($request->filled('modulo'), fn ($q) => $q->where('modulo', $request->modulo))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('created_at', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('created_at', '<=', $request->hasta))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
    }

    public function modulos()
    {
        return Auditoria::select('modulo')->distinct()->orderBy('modulo')->pluck('modulo');
    }
}
