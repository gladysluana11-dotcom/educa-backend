@if($p->lastPage() > 1)
    <div class="paginacion">
        @if($p->onFirstPage())
            <span class="btn btn-sm btn-sec" style="opacity:.5">Anterior</span>
        @else
            <a class="btn btn-sm btn-sec" href="{{ $p->previousPageUrl() }}">Anterior</a>
        @endif
        <span class="muted">Página {{ $p->currentPage() }} de {{ $p->lastPage() }} · {{ $p->total() }} registros</span>
        @if($p->hasMorePages())
            <a class="btn btn-sm btn-sec" href="{{ $p->nextPageUrl() }}">Siguiente</a>
        @else
            <span class="btn btn-sm btn-sec" style="opacity:.5">Siguiente</span>
        @endif
    </div>
@endif
