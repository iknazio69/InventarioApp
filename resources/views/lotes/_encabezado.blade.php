<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi {{ $icono }} text-primary me-2"></i>{{ $titulo }}</h4>
        <p class="text-muted small mb-0">{{ $subtitulo }}</p>
    </div>
</div>

<div class="d-inline-flex flex-wrap p-1 mb-3 gap-1 rounded-3" style="background:#E2E8F0;">
    @hasanyrole('admin|bodega')
        <a href="{{ route('lotes.create') }}" class="btn btn-sm {{ $activa === 'registrar' ? 'btn-light shadow-sm fw-semibold' : 'text-muted' }}">
            <i class="bi bi-plus-lg"></i> Nuevo lote manual
        </a>
    @endhasanyrole
    <a href="{{ route('lotes.index') }}" class="btn btn-sm {{ $activa === 'contenido' ? 'btn-light shadow-sm fw-semibold' : 'text-muted' }}">
        <i class="bi bi-archive"></i> Ver contenido de lotes
        <span class="badge rounded-pill" style="background:#F1F5F9;color:#475569;">{{ $totalLotes }}</span>
    </a>
</div>