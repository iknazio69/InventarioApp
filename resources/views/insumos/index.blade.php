<x-app-layout>
    <x-slot name="header">Insumos</x-slot>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1">Insumos disponibles</h4>
            <p class="text-muted small mb-0">Lo que hay para pedir a bodega. No se cuentan los lotes vencidos.</p>
        </div>
        <a href="{{ route('solicitudes.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-bag me-1"></i> Mis solicitudes
        </a>
    </div>

    <div class="ds-card p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label small text-muted">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" class="form-control" placeholder="Insumo o categoría..." value="{{ request('buscar') }}">
                </div>
            </div>
            <div class="col-8 col-md-4">
                <label class="form-label small text-muted">Categoría</label>
                <select name="categoria" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($categorias as $c)
                        <option value="{{ $c->id }}" @selected(request('categoria') == $c->id)>{{ $c->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-ds-primary text-white flex-grow-1">Filtrar</button>
                <a href="{{ route('insumos.index') }}" class="btn btn-outline-secondary" title="Limpiar"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>

    <div class="ds-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small" style="background:#F8FAFC;">
                        <th class="ps-3 py-3 fw-semibold">Insumo</th>
                        <th class="py-3 fw-semibold">Categoría</th>
                        <th class="py-3 fw-semibold text-end">Disponible</th>
                        <th class="py-3 fw-semibold">Estado</th>
                        <th class="py-3 pe-3 fw-semibold text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $p)
                        @php
                            $disp = (int) ($p->disponible ?? 0);
                            [$texto, $color, $bg] = $disp <= 0
                                ? ['Sin stock', '#DC2626', '#FEE2E2']
                                : ($disp <= $p->stock_minimo ? ['Pocas unidades', '#B45309', '#FEF3C7'] : ['Disponible', '#16A34A', '#DCFCE7']);
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $p->nombre }}</div>
                                <div class="text-muted small">{{ $p->unidad_medida }}</div>
                            </td>
                            <td>
                                @if ($p->categoria)
                                    <span class="badge rounded-pill" style="background:#EFF6FF;color:#3B82F6;font-weight:500;">{{ $p->categoria->nombre }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">{{ $disp }}</td>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $bg }};color:{{ $color }};font-weight:500;">{{ $texto }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('solicitudes.index', ['pedir' => $p->id]) }}"
                                   class="btn btn-sm btn-ds-primary text-white {{ $disp <= 0 ? 'disabled' : '' }}">
                                    <i class="bi bi-bag-plus me-1"></i> Pedir
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No se encontraron insumos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $productos->links() }}</div>
</x-app-layout>