<x-app-layout>
    <x-slot name="header">Auditoría</x-slot>

    @php
        $eventos = \App\Models\Bitacora::EVENTOS;
        $titulos = ['creado' => 'Creaciones', 'modificado' => 'Modificaciones', 'eliminado' => 'Eliminaciones'];
        $formato = fn ($v) => $v === null ? '—' : (is_bool($v) ? ($v ? 'Sí' : 'No') : (is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)));
    @endphp

    <style>
        .fila-detalle { cursor: pointer; }
        .fila-detalle .chev { transition: transform .2s; }
        .fila-detalle[aria-expanded="true"] .chev { transform: rotate(180deg); }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <div>
            <div class="small fw-bold text-primary text-uppercase mb-1">Auditoría</div>
            <h3 class="fw-bold mb-1">Actividad del sistema</h3>
            <p class="text-muted mb-0">Quién creó, modificó o eliminó información, sin importar su rol.</p>
        </div>

        <a href="{{ route('auditoria.actividad.exportar', request()->query()) }}" class="btn btn-ds-primary text-white">
            <i class="bi bi-download me-1"></i> Exportar CSV
        </a>
    </div>

    @include('auditoria._pestanas', ['activa' => 'actividad'])

    {{-- Resumen --}}
    <div class="row g-3 mb-4">
        @foreach ($titulos as $clave => $titulo)
            @php $e = $eventos[$clave]; @endphp
            <div class="col-6 col-xl-3">
                <a href="{{ route('auditoria.actividad', array_merge(request()->except('page'), ['evento' => $clave])) }}"
                   class="ds-card h-100 p-3 d-flex justify-content-between align-items-center text-decoration-none text-reset">
                    <div>
                        <div class="text-muted small fw-semibold">{{ $titulo }}</div>
                        <div class="fs-3 fw-bold" style="color:{{ $e['color'] }};">{{ number_format($conteos->get($clave, 0), 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:42px;height:42px;background:{{ $e['bg'] }};color:{{ $e['color'] }};">
                        <i class="bi {{ $e['icono'] }} fs-5"></i>
                    </div>
                </a>
            </div>
        @endforeach

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Usuarios con actividad</div>
                    <div class="fs-3 fw-bold">{{ $usuariosActivos }}</div>
                </div>
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:42px;height:42px;background:#DBEAFE;color:#2563EB;">
                    <i class="bi bi-people fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="ds-card p-3 mb-3">
        <form method="GET" action="{{ route('auditoria.actividad') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label class="form-label small text-muted">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" class="form-control" placeholder="Ej.: Guantes, OC-0003..." value="{{ request('buscar') }}">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small text-muted">Acción</label>
                <select name="evento" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($titulos as $clave => $titulo)
                        <option value="{{ $clave }}" @selected(request('evento') === $clave)>{{ $titulo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small text-muted">Módulo</label>
                <select name="modulo" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($modulos as $modulo)
                        <option value="{{ $modulo }}" @selected(request('modulo') === $modulo)>{{ $modulo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small text-muted">Usuario</label>
                <select name="user_id" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($usuarios as $u)
                        <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label small text-muted">Rol</label>
                <select name="rol" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol }}" @selected(request('rol') === $rol)>{{ ucfirst($rol) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small text-muted">Desde</label>
                <input type="date" name="desde" class="form-control" value="{{ request('desde') }}">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small text-muted">Hasta</label>
                <input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}">
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-ds-primary text-white flex-grow-1">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('auditoria.actividad') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Registro --}}
    <div class="ds-card p-0 overflow-hidden">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <div class="fw-bold">Registro de actividad</div>
                <div class="text-muted small">Haz click en una fila para ver los valores de antes y después</div>
            </div>
            <span class="badge rounded-pill px-3 py-2" style="background:#F1F5F9;color:#475569;">
                {{ number_format($registros->total(), 0, ',', '.') }} registros
            </span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="text-muted small" style="background:#F8FAFC;">
                        <th class="ps-3 py-3 fw-semibold">Fecha y hora</th>
                        <th class="py-3 fw-semibold">Usuario</th>
                        <th class="py-3 fw-semibold">Acción</th>
                        <th class="py-3 fw-semibold">Descripción</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registros as $r)
                        @php
                            $e = $eventos[$r->evento] ?? ['texto' => $r->evento, 'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-circle'];
                            $campos = array_unique(array_merge(array_keys($r->antes ?? []), array_keys($r->despues ?? [])));
                        @endphp
                        <tr class="fila-detalle collapsed" data-bs-toggle="collapse" data-bs-target="#detalle{{ $r->id }}" aria-expanded="false">
                            <td class="ps-3 text-nowrap">
                                <div>{{ $r->created_at->format('d-m-Y') }}</div>
                                <div class="text-muted small">{{ $r->created_at->format('H:i:s') }}</div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                                         style="width:34px;height:34px;background:linear-gradient(135deg,#3B82F6,#14B8A6);font-size:.75rem;">
                                        {{ strtoupper(substr($r->usuario_nombre ?? 'S', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="small fw-semibold text-nowrap">{{ $r->usuario_nombre ?? 'Sistema' }}</div>
                                        <div class="text-muted" style="font-size:.72rem;">{{ ucfirst($r->usuario_rol ?? '') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['color'] }};font-weight:500;">
                                    <i class="bi {{ $e['icono'] }} me-1"></i> {{ $e['texto'] }}
                                </span>
                                <div class="text-muted small mt-1">{{ $r->modulo }}</div>
                            </td>
                            <td>{{ $r->descripcion }}</td>
                            <td class="text-end pe-3"><i class="bi bi-chevron-down chev text-muted"></i></td>
                        </tr>
                        <tr>
                            <td colspan="5" class="p-0 border-0">
                                <div class="collapse" id="detalle{{ $r->id }}">
                                    <div class="m-3 p-3 rounded-3" style="background:#F8FAFC;border:1px solid #EEF0F4;">

                                        <div class="text-muted small mb-2">
                                            <i class="bi bi-display me-1"></i> {{ $r->dispositivo }}
                                        </div>

                                        @if (count($campos))
                                            <table class="table table-sm mb-0">
                                                <thead>
                                                    <tr class="text-muted small">
                                                        <th class="fw-normal">Campo</th>
                                                        @if ($r->antes !== null)<th class="fw-normal">Antes</th>@endif
                                                        @if ($r->despues !== null)<th class="fw-normal">{{ $r->evento === 'creado' ? 'Datos registrados' : 'Después' }}</th>@endif
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($campos as $campo)
                                                        <tr>
                                                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $campo)) }}</td>
                                                            @if ($r->antes !== null)<td>{{ $formato($r->antes[$campo] ?? null) }}</td>@endif
                                                            @if ($r->despues !== null)<td class="fw-semibold">{{ $formato($r->despues[$campo] ?? null) }}</td>@endif
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        @else
                                            <div class="text-muted small">Sin valores asociados.</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-clock-history fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-semibold">No hay actividad registrada</div>
                                <div class="text-muted small mt-1">Los cambios aparecerán aquí a medida que se realicen.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 p-3 border-top">
            <span class="text-muted small">
                Mostrando <strong>{{ $registros->firstItem() ?? 0 }}</strong> a <strong>{{ $registros->lastItem() ?? 0 }}</strong>
                de <strong>{{ $registros->total() }}</strong> registros
            </span>
            <div>{{ $registros->links() }}</div>
        </div>
    </div>
</x-app-layout>