<x-app-layout>
    <x-slot name="header">Notificaciones</x-slot>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1">Notificaciones</h4>
            <p class="text-muted small mb-0">Avisos del sistema según tu rol. Al abrir uno, se marca como leído.</p>
        </div>

        @if ($totalNoLeidas > 0)
            <form method="POST" action="{{ route('notificaciones.leer-todas') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-check2-all me-1"></i> Marcar todas como leídas
                </button>
            </form>
        @endif
    </div>

    <div class="d-inline-flex p-1 mb-3 gap-1 rounded-3" style="background:#E2E8F0;">
        <a href="{{ route('notificaciones.index') }}"
           class="btn btn-sm {{ $filtro === 'todas' ? 'btn-light shadow-sm fw-semibold' : 'text-muted' }}">Todas</a>
        <a href="{{ route('notificaciones.index', ['filtro' => 'no_leidas']) }}"
           class="btn btn-sm {{ $filtro === 'no_leidas' ? 'btn-light shadow-sm fw-semibold' : 'text-muted' }}">
            No leídas <span class="badge rounded-pill" style="background:#F1F5F9;color:#475569;">{{ $totalNoLeidas }}</span>
        </a>
    </div>

    <div class="ds-card p-0 overflow-hidden">
        @include('layouts._notificaciones-lista', ['notificaciones' => $notificaciones])
    </div>

    <div class="mt-3">{{ $notificaciones->links() }}</div>
</x-app-layout>