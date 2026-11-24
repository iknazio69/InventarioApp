
<x-app-layout>
    <x-slot name="header">Auditoría</x-slot>

    @php
        $eventos = \App\Models\Bitacora::EVENTOS;
        $titulos = [
            'login' => 'Inicios de sesión',
            'logout' => 'Cierres de sesión',
            'login_fallido' => 'Intentos fallidos',
            'bloqueo' => 'Bloqueos temporales'
        ];
    @endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <div>
            <div class="small fw-bold text-primary text-uppercase mb-1">Auditoría</div>
            <h3 class="fw-bold mb-1">Accesos al sistema</h3>
            <p class="text-muted mb-0">Quién entró, quién lo intentó y cuántas veces, con fecha y hora.</p>
        </div>

        <a href="{{ route('auditoria.accesos.exportar', request()->query()) }}" class="btn btn-ds-primary text-white">
            <i class="bi bi-download me-1"></i> Exportar CSV
        </a>
    </div>

    @include('auditoria._pestanas', ['activa' => 'accesos'])

    {{-- Resumen --}}
    <div class="row g-3 mb-4">
        @foreach ($titulos as $clave => $titulo)
            @php $e = $eventos[$clave]; @endphp
            <div class="col-6 col-xl-3">
                <a href="{{ route('auditoria.accesos', array_merge(request()->except('page'), ['evento' => $clave])) }}"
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
    </div>

    {{-- Filtros --}}
    <div class="ds-card p-3 mb-3">
        <form method="GET" action="{{ route('auditoria.accesos') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label class="form-label small text-muted">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" class="form-control" placeholder="Usuario o correo..." value="{{ request('buscar') }}">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small text-muted">Evento</label>
                <select name="evento" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($titulos as $clave => $titulo)
                        <option value="{{ $clave }}" @selected(request('evento') === $clave)>{{ $titulo }}</option>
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
            <div class="col-6 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-ds-primary text-white flex-grow-1">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('auditoria.accesos') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Intentos fallidos y último acceso --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="ds-card p-0 overflow-hidden h-100">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Intentos fallidos por correo</div>
                    <div class="text-muted small">Cuántas veces intentó entrar cada usuario (5 seguidos bloquean el acceso)</div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th class="ps-3 fw-normal">Correo</th>
                                <th class="fw-normal text-center">Intentos</th>
                                <th class="fw-normal text-center">Bloqueos</th>
                                <th class="fw-normal pe-3">Último intento</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($intentos as $i)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $i->correo ?? '-' }}</td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill px-3" style="background:{{ $i->intentos >= 5 ? '#FEE2E2' : '#F1F5F9' }};color:{{ $i->intentos >= 5 ? '#DC2626' : '#475569' }};">
                                            {{ $i->intentos }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $i->bloqueos }}</td>
                                    <td class="text-muted small text-nowrap pe-3">{{ \Carbon\Carbon::parse($i->ultimo_intento)->format('d-m-Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Sin intentos fallidos en el período.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="ds-card p-0 overflow-hidden h-100">
                <div class="p-3 border-bottom">
                    <div class="fw-bold">Último acceso por usuario</div>
                    <div class="text-muted small">Quién ha entrado y cuántas veces</div>
                </div>

                @forelse ($ultimosAccesos as $a)
                    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                             style="width:34px;height:34px;background:linear-gradient(135deg,#3B82F6,#14B8A6);font-size:.75rem;">
                            {{ strtoupper(substr($a->usuario->name ?? '?', 0, 1)) }}
                        </div>
                        <div class="flex-grow-1">
                            <div class="small fw-semibold">{{ $a->usuario->name ?? '-' }}</div>
                            <div class="text-muted" style="font-size:.72rem;">
                                {{ ucfirst($a->usuario?->getRoleNames()->first() ?? '') }} · {{ $a->veces }} {{ $a->veces == 1 ? 'acceso' : 'accesos' }}
                            </div>
                        </div>
                        <div class="text-muted small text-nowrap">{{ \Carbon\Carbon::parse($a->ultimo)->format('d-m-Y H:i') }}</div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Sin accesos en el período.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Registro completo --}}
    <div class="ds-card p-0 overflow-hidden">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div class="fw-bold">Registro de accesos</div>
            <span class="badge rounded-pill px-3 py-2" style="background:#F1F5F9;color:#475569;">
                {{ number_format($registros->total(), 0, ',', '.') }} registros
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small" style="background:#F8FAFC;">
                        <th class="ps-3 py-3 fw-semibold">Fecha y hora</th>
                        <th class="py-3 fw-semibold">Evento</th>
                        <th class="py-3 fw-semibold">Usuario</th>
                        <th class="py-3 fw-semibold">Dispositivo</th>
                        <th class="py-3 pe-3 fw-semibold">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registros as $r)
                        @php $e = $eventos[$r->evento] ?? ['texto' => $r->evento, 'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-circle']; @endphp
                        <tr>
                            <td class="ps-3 text-nowrap">
                                <div>{{ $r->created_at->format('d-m-Y') }}</div>
                                <div class="text-muted small">{{ $r->created_at->format('H:i:s') }}</div>
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['color'] }};font-weight:500;">
                                    <i class="bi {{ $e['icono'] }} me-1"></i> {{ $e['texto'] }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $r->usuario_nombre ?? $r->correo ?? '-' }}</div>
                                <div class="text-muted small">
                                    @if ($r->usuario_nombre) {{ $r->correo }} @endif
                                    @if ($r->usuario_rol) · {{ ucfirst($r->usuario_rol) }} @endif
                                </div>
                            </td>
                            <td class="text-muted text-nowrap">{{ $r->dispositivo }}</td>
                            <td class="pe-3">{{ $r->descripcion }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-door-open fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-semibold">No hay accesos registrados</div>
                                <div class="text-muted small mt-1">Aparecerán aquí a medida que los usuarios entren al sistema.</div>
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
