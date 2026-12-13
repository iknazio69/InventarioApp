
<x-app-layout>
    <x-slot name="header">Movimientos</x-slot>

    {{-- Mensajes --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>No se pudo registrar el movimiento.</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Encabezado --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <div class="small fw-bold text-primary text-uppercase mb-2">
                Control de Movimientos
            </div>

            <h3 class="fw-bold mb-1">Movimientos</h3>

            <p class="text-muted mb-0">
                Consulta y controla las entradas, salidas y ajustes del inventario.
            </p>
        </div>

        @hasanyrole('admin|bodega')
            <button type="button"
                    class="btn btn-ds-primary text-white px-3 py-2"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#panelNuevoMovimiento">
                <i class="bi bi-plus-lg me-1"></i>
                Nuevo movimiento
            </button>
        @endhasanyrole
    </div>

    {{-- Tarjetas de resumen --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Movimientos este mes</div>
                        <div class="fs-3 fw-bold mt-2">
                            {{ number_format($resumen->total_movimientos ?? 0, 0, ',', '.') }}
                        </div>
                        <div class="text-muted small mt-1">Registros realizados</div>
                    </div>

                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:42px;height:42px;background:#DBEAFE;color:#2563EB;">
                        <i class="bi bi-arrow-left-right fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Unidades ingresadas</div>
                        <div class="fs-3 fw-bold mt-2" style="color:#16A34A;">
                            {{ number_format($resumen->total_entradas ?? 0, 0, ',', '.') }}
                        </div>
                        <div class="text-muted small mt-1">Entradas del mes</div>
                    </div>

                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:42px;height:42px;background:#DCFCE7;color:#16A34A;">
                        <i class="bi bi-box-arrow-in-down fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Unidades retiradas</div>
                        <div class="fs-3 fw-bold mt-2" style="color:#2563EB;">
                            {{ number_format($resumen->total_salidas ?? 0, 0, ',', '.') }}
                        </div>
                        <div class="text-muted small mt-1">Salidas del mes</div>
                    </div>

                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:42px;height:42px;background:#DBEAFE;color:#2563EB;">
                        <i class="bi bi-box-arrow-up fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Ajustes realizados</div>
                        <div class="fs-3 fw-bold mt-2" style="color:#D97706;">
                            {{ number_format($resumen->total_ajustes ?? 0, 0, ',', '.') }}
                        </div>
                        <div class="text-muted small mt-1">Registros del mes</div>
                    </div>

                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:42px;height:42px;background:#FEF3C7;color:#D97706;">
                        <i class="bi bi-sliders fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtro por recepción --}}
    @if ($recepcionFiltro)
        <div class="alert alert-info d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-2">
            <span>
                <i class="bi bi-info-circle me-1"></i>
                Mostrando los movimientos de la orden
                <strong>{{ $recepcionFiltro->codigo }}</strong>.
            </span>

            <a href="{{ route('movimientos.index') }}"
               class="btn btn-sm btn-outline-secondary">
                Quitar filtro
            </a>
        </div>
    @endif

    {{-- Historial y filtros --}}
    <div class="ds-card p-0 overflow-hidden">
        <div class="p-3 p-md-4 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Historial de movimientos</h5>
                    <p class="text-muted small mb-0">
                        Revisa los detalles de cada operación registrada.
                    </p>
                </div>

                <span class="badge rounded-pill px-3 py-2"
                      style="background:#F1F5F9;color:#475569;">
                    {{ number_format($movimientos->total(), 0, ',', '.') }} registros
                </span>
            </div>

            <form method="GET" action="{{ route('movimientos.index') }}">
                @if (request('recepcion'))
                    <input type="hidden" name="recepcion" value="{{ request('recepcion') }}">
                @endif

                <div class="row g-3 align-items-end">
                    <div class="col-12 col-lg-4">
                        <label class="form-label small fw-semibold text-muted">Buscar producto</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search text-muted"></i>
                            </span>
                            <input type="text" name="buscar" class="form-control"
                                   placeholder="Nombre del producto..."
                                   value="{{ request('buscar') }}">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <label class="form-label small fw-semibold text-muted">Tipo de movimiento</label>
                        <select name="tipo" class="form-select">
                            <option value="">Todos los tipos</option>
                            <option value="entrada" @selected(request('tipo') == 'entrada')>Entrada</option>
                            <option value="salida" @selected(request('tipo') == 'salida')>Salida</option>
                            <option value="ajuste" @selected(request('tipo') == 'ajuste')>Ajuste</option>
                        </select>
                    </div>

                    <div class="col-6 col-sm-3 col-lg-2">
                        <label class="form-label small fw-semibold text-muted">Desde</label>
                        <input type="date" name="desde" class="form-control"
                               value="{{ request('desde') }}">
                    </div>

                    <div class="col-6 col-sm-3 col-lg-2">
                        <label class="form-label small fw-semibold text-muted">Hasta</label>
                        <input type="date" name="hasta" class="form-control"
                               value="{{ request('hasta') }}">
                    </div>

                    <div class="col-12 col-lg-2 d-flex gap-2">
                        <button type="submit" class="btn btn-ds-primary text-white flex-grow-1">
                            <i class="bi bi-funnel me-1"></i>
                            Filtrar
                        </button>

                        <a href="{{ route('movimientos.index') }}"
                           class="btn btn-outline-secondary"
                           title="Limpiar filtros"
                           aria-label="Limpiar filtros">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Tabla --}}
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small" style="background:#F8FAFC;">
                        <th class="ps-3 ps-md-4 py-3 fw-semibold">Movimiento</th>
                        <th class="py-3 fw-semibold">Producto</th>
                        <th class="py-3 fw-semibold">Lote</th>
                        <th class="py-3 fw-semibold">Tipo</th>
                        <th class="py-3 fw-semibold text-end">Cantidad</th>
                        <th class="py-3 fw-semibold">Usuario</th>
                        <th class="py-3 fw-semibold">Motivo</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($movimientos as $movimiento)
                        @php
                            $config = [
                                'entrada' => [
                                    'bg' => '#DCFCE7',
                                    'fg' => '#16A34A',
                                    'icono' => 'bi-arrow-down-circle',
                                    'texto' => 'Entrada',
                                    'signo' => '+',
                                ],
                                'salida' => [
                                    'bg' => '#DBEAFE',
                                    'fg' => '#2563EB',
                                    'icono' => 'bi-arrow-up-circle',
                                    'texto' => 'Salida',
                                    'signo' => '-',
                                ],
                                'ajuste' => [
                                    'bg' => '#FEF3C7',
                                    'fg' => '#B45309',
                                    'icono' => 'bi-sliders',
                                    'texto' => 'Ajuste',
                                    'signo' => '',
                                ],
                            ][$movimiento->tipo] ?? [
                                'bg' => '#F1F5F9',
                                'fg' => '#475569',
                                'icono' => 'bi-arrow-left-right',
                                'texto' => ucfirst($movimiento->tipo),
                                'signo' => '',
                            ];

                            $nombreUsuario = $movimiento->user->name ?? 'Usuario eliminado';
                            $inicialUsuario = strtoupper(substr($nombreUsuario, 0, 1));
                        @endphp

                        <tr>
                            <td class="ps-3 ps-md-4 py-3">
                                <div class="fw-semibold text-nowrap">
                                    #MOV-{{ str_pad($movimiento->id, 5, '0', STR_PAD_LEFT) }}
                                </div>
                                <div class="text-muted small mt-1 text-nowrap">
                                    {{ $movimiento->created_at->format('d-m-Y') }}
                                    · {{ $movimiento->created_at->format('H:i') }}
                                </div>
                            </td>

                            <td class="py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                         style="width:38px;height:38px;background:#F1F5F9;color:#64748B;">
                                        <i class="bi bi-box-seam fs-5"></i>
                                    </div>

                                    <div>
                                        <div class="fw-semibold">
                                            {{ $movimiento->producto->nombre ?? 'Producto eliminado' }}
                                        </div>
                                        <div class="text-muted small">
                                            {{ $movimiento->producto->categoria->nombre ?? 'Sin categoría' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3">
                                @if ($movimiento->lote)
                                    <span class="badge fw-normal"
                                          style="background:#F1F5F9;color:#475569;">
                                        {{ $movimiento->lote->numero_lote ?? '#' . $movimiento->lote->id }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td class="py-3">
                                <span class="badge rounded-pill px-3 py-2"
                                      style="background:{{ $config['bg'] }};color:{{ $config['fg'] }};">
                                    <i class="bi {{ $config['icono'] }} me-1"></i>
                                    {{ $config['texto'] }}
                                </span>
                            </td>

                            <td class="py-3 text-end text-nowrap">
                                <span class="fw-bold" style="color:{{ $config['fg'] }};">
                                    {{ $config['signo'] }}{{ number_format($movimiento->cantidad, 0, ',', '.') }}
                                </span>
                                <span class="text-muted small">und.</span>
                            </td>

                            <td class="py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                                         style="width:34px;height:34px;background:linear-gradient(135deg,#3B82F6,#14B8A6);font-size:.75rem;">
                                        {{ $inicialUsuario }}
                                    </div>

                                    <div>
                                        <div class="small fw-semibold text-nowrap">
                                            {{ $nombreUsuario }}
                                        </div>
                                        <div class="text-muted small">
                                            @if ($movimiento->user)
                                                {{ ucfirst($movimiento->user->getRoleNames()->first() ?? '') }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3" style="min-width:160px;max-width:240px;">
                                <span title="{{ $movimiento->motivo }}">
                                    {{ $movimiento->motivo ?: 'Sin motivo especificado' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-semibold">No se encontraron movimientos</div>
                                <div class="text-muted small mt-1">
                                    Prueba cambiando los filtros de búsqueda.
                                </div>

                                @if (request()->hasAny(['buscar', 'tipo', 'desde', 'hasta', 'recepcion']))
                                    <a href="{{ route('movimientos.index') }}"
                                       class="btn btn-sm btn-outline-secondary mt-3">
                                        Limpiar filtros
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paginación --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 p-3 p-md-4 border-top">
            <span class="text-muted small">
                Mostrando
                <strong>{{ $movimientos->firstItem() ?? 0 }}</strong>
                a <strong>{{ $movimientos->lastItem() ?? 0 }}</strong>
                de <strong>{{ $movimientos->total() }}</strong> movimientos
            </span>

            <div>{{ $movimientos->links() }}</div>
        </div>
    </div>

    {{-- Panel lateral: Nuevo movimiento --}}
    @hasanyrole('admin|bodega')
        @php
            $datosLotes = $lotes->map(fn ($l) => [
                'id' => $l->id,
                'producto' => $l->producto_id,
                'numero' => $l->numero_lote ?? ('#' . $l->id),
                'stock' => (int) $l->cantidad,
                'vence' => $l->fecha_vencimiento ? \Carbon\Carbon::parse($l->fecha_vencimiento)->format('Y-m-d') : null,
            ])->values();

            $filasAntiguas = collect(old('productos', ['']))->map(fn ($p, $i) => [
                'producto' => $p ?: '',
                'lote' => old("lotes.$i") ?? '',
                'cantidad' => old("cantidades.$i") ?? '',
            ])->values();
        @endphp

        <div class="offcanvas offcanvas-end" tabindex="-1" id="panelNuevoMovimiento"
             aria-labelledby="tituloPanelMovimiento"
             style="--bs-offcanvas-width: min(640px, 100vw);">

            <form action="{{ route('movimientos.store') }}" method="POST" class="d-flex flex-column h-100">
                @csrf

                <div class="offcanvas-header border-bottom align-items-start p-4" style="background:#F8FAFC;">
                    <div>
                        <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">
                            Nuevo movimiento
                        </div>
                        <h4 class="fw-bold mb-1" id="tituloPanelMovimiento">Registrar movimientos</h4>
                        <p class="text-muted small mb-0">
                            Salidas y ajustes de stock, con varios productos a la vez. Las entradas se registran desde las órdenes de compra o como lote manual.
                        </p>
                    </div>

                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>

                <div class="offcanvas-body p-4" style="min-height:0;">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-exclamation-circle me-1"></i> No se pudo registrar:
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div id="mov-error-cliente" class="alert alert-danger d-none"></div>

                    {{-- Tipo --}}
                    <label class="form-label fw-semibold">Tipo de movimiento</label>

                    <div class="row g-2 mb-3">
                        @foreach ([
                            'salida' => ['Salida', 'bi-box-arrow-up', '#2563EB'],
                            'ajuste' => ['Ajuste', 'bi-sliders', '#D97706'],
                        ] as $tipo => $datos)
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="tipo" id="tipo_{{ $tipo }}"
                                       value="{{ $tipo }}" autocomplete="off"
                                       @checked(old('tipo', 'salida') === $tipo) required>

                                <label class="btn btn-outline-secondary w-100 py-3" for="tipo_{{ $tipo }}">
                                    <i class="bi {{ $datos[1] }} d-block fs-5 mb-1" style="color:{{ $datos[2] }};"></i>
                                    {{ $datos[0] }}
                                </label>
                            </div>
                        @endforeach
                    </div>

                    {{-- Productos --}}
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div>
                            <span class="fw-semibold">Productos</span>
                            <span class="badge rounded-pill ms-1" id="mov-contador" style="background:#F1F5F9;color:#475569;">1 producto</span>
                        </div>

                        <button type="button" id="btn-agregar-mov" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus-lg"></i> Agregar producto
                        </button>
                    </div>

                    <div class="form-text mb-2" id="mov-ayuda-tipo"></div>

                    <div id="filas-movimiento"></div>

                    {{-- Motivo --}}
                    <div class="mt-3 mb-2">
                        <label for="motivo" class="form-label fw-semibold">Motivo</label>

                        <textarea name="motivo" id="motivo" rows="2" maxlength="255"
                                  class="form-control @error('motivo') is-invalid @enderror"
                                  placeholder="Describe el motivo del movimiento...">{{ old('motivo') }}</textarea>

                        @error('motivo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="p-3 border-top bg-light d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancelar</button>

                    <button type="submit" id="btn-registrar-mov" class="btn btn-ds-primary text-white flex-grow-1 py-2">
                        <i class="bi bi-check-lg me-1"></i> Registrar movimientos
                    </button>
                </div>
            </form>
        </div>

        <template id="plantilla-fila-mov">
            <div class="mov-fila rounded-3 p-3 mb-2" style="background:#F8FAFC;border:1px solid #EEF0F4;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-muted text-uppercase" style="letter-spacing:.06em;">
                        Producto <span class="mov-num">1</span>
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-mov" title="Quitar producto">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>

                <div class="row g-2">
                    <div class="col-8">
                        <label class="form-label small mb-1">Producto</label>
                        <select name="productos[]" class="form-select mov-producto" required>
                            <option value="">Selecciona un producto</option>
                            @foreach ($productos as $p)
                                <option value="{{ $p->id }}" data-unidad="{{ $p->unidad_medida }}">{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-4">
                        <label class="form-label small mb-1">Cantidad</label>
                        <input type="number" name="cantidades[]" class="form-control mov-cantidad"
                               min="1" step="1" placeholder="0" required>
                        <div class="small text-muted mov-unidad"></div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small mb-1">Lote <span class="text-danger">*</span></label>
                        <select name="lotes[]" class="form-select mov-lote">
                            <option value="">Selecciona un producto primero</option>
                        </select>
                        <div class="mov-aviso d-none"></div>
                    </div>
                </div>
            </div>
        </template>
    @endhasanyrole

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const panel = document.getElementById('panelNuevoMovimiento');
            if (!panel) return;

            const lotes = @json($datosLotes ?? []);
            const filasIniciales = @json($filasAntiguas ?? []);

            const contenedor = document.getElementById('filas-movimiento');
            const plantilla = document.getElementById('plantilla-fila-mov');
            const contador = document.getElementById('mov-contador');
            const ayudaTipo = document.getElementById('mov-ayuda-tipo');
            const errorCliente = document.getElementById('mov-error-cliente');
            const botonAgregar = document.getElementById('btn-agregar-mov');
            const botonRegistrar = document.getElementById('btn-registrar-mov');
            const MAXIMO_FILAS = 30;

            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);

            lotes.forEach(function (l) {
                l.dias = l.vence ? Math.round((new Date(l.vence + 'T00:00:00') - hoy) / 86400000) : null;
            });

            const fechaLocal = function (f) { return f.split('-').reverse().join('-'); };

            function tipoActual() {
                const r = panel.querySelector('input[name="tipo"]:checked');
                return r ? r.value : 'salida';
            }

            function textoDias(l) {
                if (l.dias === null) return 'no vence';
                if (l.dias < 0) return 'venció el ' + fechaLocal(l.vence);
                if (l.dias === 0) return 'vence hoy';
                return 'vence el ' + fechaLocal(l.vence) + ' (en ' + l.dias + (l.dias === 1 ? ' día' : ' días') + ')';
            }

            // Primero los que vencen antes, luego los que no vencen, al final los vencidos
            function lotesDe(productoId) {
                if (!productoId) return [];

                const porFecha = function (a, b) {
                    if (a.dias === b.dias) return 0;
                    if (a.dias === null) return 1;
                    if (b.dias === null) return -1;
                    return a.dias - b.dias;
                };

                const delProducto = lotes.filter(function (l) { return String(l.producto) === String(productoId); });
                const vigentes = delProducto.filter(function (l) { return l.dias === null || l.dias >= 0; }).sort(porFecha);
                const vencidos = delProducto.filter(function (l) { return l.dias !== null && l.dias < 0; }).sort(porFecha);

                return vigentes.concat(vencidos);
            }

            function sugerido(lista) {
                return lista.find(function (l) { return l.dias === null || l.dias >= 0; }) || null;
            }

            function reconstruirLotes(fila, seleccion) {
                const sel = fila.querySelector('.mov-lote');
                const productoId = fila.querySelector('.mov-producto').value;
                const lista = lotesDe(productoId);
                const salida = tipoActual() === 'salida';
                const sug = salida ? sugerido(lista) : null;
                const previo = seleccion !== undefined ? String(seleccion) : sel.value;

                sel.replaceChildren();

                const inicial = document.createElement('option');
                inicial.value = '';
                inicial.textContent = !productoId
                    ? 'Selecciona un producto primero'
                    : (lista.length === 0
                        ? 'No hay lotes disponibles para este producto'
                        : 'Selecciona el lote');
                sel.appendChild(inicial);

                lista.forEach(function (l) {
                    const op = document.createElement('option');
                    op.value = l.id;

                    let prefijo = '';
                    if (sug && l.id === sug.id) prefijo = '★ Sugerido · ';
                    else if (l.dias !== null && l.dias < 0) prefijo = '⚠ VENCIDO · ';

                    op.textContent = prefijo + 'Lote ' + l.numero + ' · stock ' + l.stock + ' · ' + textoDias(l);
                    sel.appendChild(op);
                });

                if (previo && lista.some(function (l) { return String(l.id) === previo; })) {
                    sel.value = previo;
                } else if (sug && !previo) {
                    sel.value = String(sug.id);
                }

                sel.required = true;
            }

            function actualizarUnidad(fila) {
                const op = fila.querySelector('.mov-producto').selectedOptions[0];
                fila.querySelector('.mov-unidad').textContent = (op && op.dataset.unidad) ? op.dataset.unidad : '';
            }

            function ajustarCantidad(fila) {
                const cant = fila.querySelector('.mov-cantidad');
                const l = lotes.find(function (x) { return String(x.id) === fila.querySelector('.mov-lote').value; });

                if (tipoActual() === 'salida' && l) cant.max = l.stock;
                else cant.removeAttribute('max');
            }

            function pintarAviso(fila) {
                const aviso = fila.querySelector('.mov-aviso');
                aviso.className = 'mov-aviso d-none';
                aviso.replaceChildren();

                if (tipoActual() !== 'salida') return;

                const productoId = fila.querySelector('.mov-producto').value;
                if (!productoId) return;

                const lista = lotesDe(productoId);
                if (!lista.length) return;

                const sug = sugerido(lista);
                const elegidoId = fila.querySelector('.mov-lote').value;
                const elegido = lista.find(function (l) { return String(l.id) === elegidoId; });
                const vencidos = lista.filter(function (l) { return l.dias !== null && l.dias < 0; });

                function mostrar(clase, texto, accion) {
                    aviso.className = 'mov-aviso alert alert-' + clase + ' py-1 px-2 small mt-2 mb-0';
                    aviso.appendChild(document.createTextNode(texto));

                    if (accion) {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'btn btn-sm btn-outline-secondary ms-2 py-0';
                        b.textContent = accion.texto;
                        b.addEventListener('click', accion.fn);
                        aviso.appendChild(b);
                    }
                }

                if (elegido && elegido.dias !== null && elegido.dias < 0) {
                    mostrar('danger', 'Este lote está vencido (' + textoDias(elegido) + '). Úsalo solo para registrar su baja e indica el motivo.');
                    return;
                }

                if (elegido && sug && elegido.id !== sug.id && sug.dias !== null && (elegido.dias === null || sug.dias < elegido.dias)) {
                    mostrar(
                        'warning',
                        'Hay un lote que vence antes: ' + sug.numero + ' (' + textoDias(sug) + ', ' + sug.stock + ' unidades).',
                        {
                            texto: 'Usar ese lote',
                            fn: function () {
                                fila.querySelector('.mov-lote').value = String(sug.id);
                                ajustarCantidad(fila);
                                pintarAviso(fila);
                            }
                        }
                    );
                    return;
                }

                if (elegido && sug && elegido.id === sug.id && sug.dias !== null && sug.dias <= 30) {
                    mostrar('warning', 'Lote próximo a vencer: ' + textoDias(sug) + '. Es el que corresponde usar primero.');
                    return;
                }

                if (vencidos.length) {
                    const unidades = vencidos.reduce(function (s, l) { return s + l.stock; }, 0);
                    mostrar('secondary', 'Este producto tiene ' + vencidos.length + (vencidos.length === 1 ? ' lote vencido' : ' lotes vencidos')
                        + ' con ' + unidades + ' unidades. No se sugieren: conviene darlos de baja.');
                    return;
                }

                if (elegido && sug && elegido.id === sug.id) {
                    mostrar('success', 'Es el lote que vence primero: corresponde usarlo antes que los demás.');
                }
            }

            function numerar() {
                const filas = contenedor.querySelectorAll('.mov-fila');

                filas.forEach(function (f, i) {
                    f.querySelector('.mov-num').textContent = i + 1;
                    f.querySelector('.btn-quitar-mov').disabled = filas.length === 1;
                });

                contador.textContent = filas.length + (filas.length === 1 ? ' producto' : ' productos');
                botonAgregar.disabled = filas.length >= MAXIMO_FILAS;
            }

            function textoAyudaTipo() {
                ayudaTipo.textContent = tipoActual() === 'salida'
                    ? 'Resta las cantidades del lote de cada fila. Se sugiere el lote que vence primero.'
                    : 'Corrige el stock: reemplaza la cantidad actual de cada lote por la que indiques.';
            }

            function crearFila(d) {
                const fila = plantilla.content.firstElementChild.cloneNode(true);

                if (d && d.producto) fila.querySelector('.mov-producto').value = String(d.producto);
                if (d && d.cantidad) fila.querySelector('.mov-cantidad').value = d.cantidad;

                contenedor.appendChild(fila);

                actualizarUnidad(fila);
                reconstruirLotes(fila, d && d.lote ? d.lote : '');
                ajustarCantidad(fila);
                pintarAviso(fila);
            }

            contenedor.addEventListener('change', function (e) {
                const fila = e.target.closest('.mov-fila');
                if (!fila) return;

                if (e.target.classList.contains('mov-producto')) {
                    actualizarUnidad(fila);
                    reconstruirLotes(fila, '');
                }

                if (e.target.classList.contains('mov-producto') || e.target.classList.contains('mov-lote')) {
                    ajustarCantidad(fila);
                    pintarAviso(fila);
                }
            });

            contenedor.addEventListener('click', function (e) {
                const boton = e.target.closest('.btn-quitar-mov');
                if (!boton) return;

                if (contenedor.querySelectorAll('.mov-fila').length > 1) {
                    boton.closest('.mov-fila').remove();
                    numerar();
                }
            });

            botonAgregar.addEventListener('click', function () {
                crearFila();
                numerar();
            });

            panel.querySelectorAll('input[name="tipo"]').forEach(function (r) {
                r.addEventListener('change', function () {
                    contenedor.querySelectorAll('.mov-fila').forEach(function (fila) {
                        reconstruirLotes(fila);
                        ajustarCantidad(fila);
                        pintarAviso(fila);
                    });

                    textoAyudaTipo();
                });
            });

            // Antes de enviar: en una salida, lo que pide cada lote entre todas las filas no puede superar su stock
            panel.querySelector('form').addEventListener('submit', function (e) {
                errorCliente.classList.add('d-none');

                if (tipoActual() === 'salida') {
                    const usado = {};
                    let mensaje = null;

                    contenedor.querySelectorAll('.mov-fila').forEach(function (fila) {
                        const id = fila.querySelector('.mov-lote').value;
                        const cant = Number(fila.querySelector('.mov-cantidad').value) || 0;
                        if (!id) return;

                        usado[id] = (usado[id] || 0) + cant;
                        const l = lotes.find(function (x) { return String(x.id) === id; });

                        if (l && usado[id] > l.stock && !mensaje) {
                            mensaje = 'El lote ' + l.numero + ' tiene ' + l.stock + ' unidades y entre las filas pides ' + usado[id] + '.';
                        }
                    });

                    if (mensaje) {
                        e.preventDefault();
                        errorCliente.textContent = mensaje;
                        errorCliente.classList.remove('d-none');
                        return;
                    }
                }

                // Evita registrar dos veces por un doble clic
                botonRegistrar.disabled = true;
            });

            window.addEventListener('pageshow', function () { botonRegistrar.disabled = false; });

            filasIniciales.forEach(function (d) { crearFila(d); });
            numerar();
            textoAyudaTipo();

            @if ($errors->any())
                bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            @endif
        });
    </script>

</x-app-layout>
