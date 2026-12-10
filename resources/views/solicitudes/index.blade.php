<x-app-layout>
    <x-slot name="header">Solicitudes</x-slot>

    @php
        $estados = \App\Models\Solicitud::ESTADOS;
        $pendientes = $conteos->get('pendiente', 0);
        $puedeAtender = auth()->user()->hasAnyRole(['admin', 'bodega']);
        $filas = max(count(old('productos', [])), 1);
    @endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1">{{ $esAsistente ? 'Mis solicitudes' : 'Solicitudes de insumos' }}</h4>
            <p class="text-muted small mb-0">
                {{ $esAsistente ? 'Pide insumos a bodega y sigue el estado de cada pedido.' : 'Pedidos de insumos del equipo clínico.' }}
            </p>
        </div>

        @if ($esAsistente)
            <button type="button" class="btn btn-ds-primary text-white" data-bs-toggle="offcanvas" data-bs-target="#panelSolicitud">
                <i class="bi bi-plus-lg me-1"></i> Nueva solicitud
            </button>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($puedeAtender && $pendientes > 0)
        <div class="alert alert-primary d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <span>
                <i class="bi bi-hourglass-split me-1"></i>
                Hay <strong>{{ $pendientes }}</strong> {{ $pendientes == 1 ? 'solicitud pendiente' : 'solicitudes pendientes' }} de atender.
            </span>
            <a href="{{ route('solicitudes.index', ['estado' => 'pendiente']) }}" class="btn btn-sm btn-primary">Ver pendientes</a>
        </div>
    @endif

    {{-- Resumen --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['Total', $conteos->sum(), '#3B82F6', '#DBEAFE', 'bi-bag', null],
            ['Pendientes', $conteos->get('pendiente', 0), '#B45309', '#FEF3C7', 'bi-hourglass-split', 'pendiente'],
            ['Atendidas', $conteos->get('atendida', 0), '#16A34A', '#DCFCE7', 'bi-check-circle', 'atendida'],
            ['Rechazadas', $conteos->get('rechazada', 0), '#DC2626', '#FEE2E2', 'bi-x-circle', 'rechazada'],
        ] as [$titulo, $valor, $color, $bg, $icono, $estado])
            <div class="col-6 col-xl-3">
                <a href="{{ route('solicitudes.index', $estado ? ['estado' => $estado] : []) }}"
                   class="ds-card p-3 d-flex justify-content-between align-items-center h-100 text-decoration-none text-reset">
                    <div>
                        <div class="text-muted small">{{ $titulo }}</div>
                        <div class="fs-3 fw-bold" style="color:{{ $color }};">{{ $valor }}</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:44px;height:44px;background:{{ $bg }};color:{{ $color }};">
                        <i class="bi {{ $icono }} fs-5"></i>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Tabla --}}
    <div class="ds-card p-0 overflow-hidden">
        <div class="p-3 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div class="fw-bold">Listado</div>
            <form method="GET" class="d-flex gap-2 align-items-center">
                <select name="estado" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:170px;">
                    <option value="">Todos los estados</option>
                    @foreach ($estados as $clave => $datos)
                        <option value="{{ $clave }}" @selected(request('estado') === $clave)>{{ $datos['texto'] }}</option>
                    @endforeach
                </select>
                @if (request('estado'))
                    <a href="{{ route('solicitudes.index') }}" class="btn btn-sm btn-outline-secondary" title="Quitar filtro"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small" style="background:#F8FAFC;">
                        <th class="ps-3 py-3 fw-semibold">Código</th>
                        <th class="py-3 fw-semibold">Fecha</th>
                        @unless ($esAsistente)<th class="py-3 fw-semibold">Solicitante</th>@endunless
                        <th class="py-3 fw-semibold">Insumos</th>
                        <th class="py-3 fw-semibold">Estado</th>
                        <th class="py-3 pe-3 fw-semibold text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($solicitudes as $s)
                        @php $e = $estados[$s->estado]; @endphp
                        <tr>
                            <td class="ps-3 text-muted text-nowrap">
                                {{ $s->codigo }}
                                @if ($s->origen === 'chat')
                                    <i class="bi bi-chat-dots ms-1" title="Pedida por chat"></i>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $s->created_at->format('d-m-Y H:i') }}</td>
                            @unless ($esAsistente)<td>{{ $s->user->name ?? '-' }}</td>@endunless
                            <td class="small">
                                {{ \Illuminate\Support\Str::limit($s->items->map(fn ($i) => $i->cantidad_solicitada . ' × ' . ($i->producto->nombre ?? '-'))->implode(', '), 70) }}
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['color'] }};font-weight:500;">
                                    <i class="bi {{ $e['icono'] }} me-1"></i> {{ $e['texto'] }}
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                @if ($puedeAtender && $s->estaPendiente())
                                    <a href="{{ route('solicitudes.show', $s) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-clipboard-check me-1"></i> Atender
                                    </a>
                                @else
                                    <a href="{{ route('solicitudes.show', $s) }}" class="btn btn-sm btn-outline-secondary" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $esAsistente ? 5 : 6 }}" class="text-center py-5">
                                <i class="bi bi-bag fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-semibold">No hay solicitudes</div>
                                <div class="text-muted small mt-1">
                                    {{ $esAsistente ? 'Usa «Nueva solicitud» o el chat para pedir insumos.' : 'Cuando el equipo pida insumos aparecerán aquí.' }}
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($solicitudes->hasPages())
            <div class="p-3 border-top">{{ $solicitudes->links() }}</div>
        @endif
    </div>

    {{-- Panel lateral: nueva solicitud (asistente) --}}
    @if ($esAsistente)
        <div class="offcanvas offcanvas-end" tabindex="-1" id="panelSolicitud" aria-labelledby="tituloPanelSolicitud"
             style="--bs-offcanvas-width: min(480px, 100vw);">

            <form action="{{ route('solicitudes.store') }}" method="POST" class="d-flex flex-column h-100">
                @csrf

                <div class="offcanvas-header border-bottom align-items-start p-4" style="background:#F8FAFC;">
                    <div>
                        <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">Nueva solicitud</div>
                        <h4 class="fw-bold mb-1" id="tituloPanelSolicitud">Pedir insumos a bodega</h4>
                        <p class="text-muted small mb-0">Bodega recibirá un aviso y preparará tu pedido.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>

                <div class="offcanvas-body p-4" style="min-height:0;">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold">Insumos</span>
                        <button type="button" id="btn-agregar-fila" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus-lg"></i> Agregar insumo
                        </button>
                    </div>

                    <div id="filas-solicitud">
                        @for ($i = 0; $i < $filas; $i++)
                            @include('solicitudes._fila', [
                                'productos' => $productos,
                                'productoId' => old("productos.$i", $i === 0 && $pedirId ? $pedirId : null),
                                'cantidad' => old("cantidades.$i", 1),
                            ])
                        @endfor
                    </div>

                    <div class="mb-2 mt-3">
                        <label for="sol-motivo" class="form-label fw-semibold">
                            Para qué atención o paciente <span class="text-danger">*</span>
                        </label>
                        <textarea id="sol-motivo" name="motivo" rows="3" maxlength="500"
                                  class="form-control @error('motivo') is-invalid @enderror"
                                  placeholder="Ej.: atención del paciente Pérez, box 2" required>{{ old('motivo') }}</textarea>
                        @error('motivo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="p-3 border-top bg-light d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancelar</button>
                    <button type="submit" class="btn btn-ds-primary text-white flex-grow-1 py-2">
                        <i class="bi bi-send me-1"></i> Enviar solicitud
                    </button>
                </div>
            </form>
        </div>

        <template id="plantilla-fila-solicitud">
            @include('solicitudes._fila', ['productos' => $productos, 'productoId' => null, 'cantidad' => 1])
        </template>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const panelEl = document.getElementById('panelSolicitud');
                const contenedor = document.getElementById('filas-solicitud');
                const plantilla = document.getElementById('plantilla-fila-solicitud');

                function ajustarFila(fila) {
                    const sel = fila.querySelector('.select-producto');
                    const cant = fila.querySelector('.input-cantidad');
                    const disp = Number((sel.selectedOptions[0] || {dataset: {}}).dataset.disp || 0);

                    if (disp > 0) {
                        cant.max = disp;
                        if (Number(cant.value) > disp) cant.value = disp;
                    } else {
                        cant.removeAttribute('max');
                    }
                }

                function numerar() {
                    const filas = contenedor.querySelectorAll('.fila-item');
                    filas.forEach(function (fila, i) {
                        fila.querySelector('.numero-fila').textContent = i + 1;
                        fila.querySelector('.btn-quitar-fila').disabled = filas.length === 1;
                        ajustarFila(fila);
                    });
                }

                document.getElementById('btn-agregar-fila').addEventListener('click', function () {
                    contenedor.appendChild(plantilla.content.cloneNode(true));
                    numerar();
                });

                contenedor.addEventListener('click', function (e) {
                    const boton = e.target.closest('.btn-quitar-fila');
                    if (!boton) return;

                    if (contenedor.querySelectorAll('.fila-item').length > 1) {
                        boton.closest('.fila-item').remove();
                        numerar();
                    }
                });

                contenedor.addEventListener('change', function (e) {
                    if (e.target.classList.contains('select-producto')) ajustarFila(e.target.closest('.fila-item'));
                });

                numerar();

                @if ($errors->any() || $pedirId)
                    bootstrap.Offcanvas.getOrCreateInstance(panelEl).show();
                @endif
            });
        </script>
    @endif
</x-app-layout>