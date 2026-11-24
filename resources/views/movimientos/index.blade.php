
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
                Mostrando movimientos de la recepción
                <strong>{{ $recepcionFiltro->numero_lote ?? '#' . $recepcionFiltro->id }}</strong>.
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
        <div class="offcanvas offcanvas-end" tabindex="-1" id="panelNuevoMovimiento"
             aria-labelledby="tituloPanelMovimiento"
             style="--bs-offcanvas-width: min(480px, 100vw);">

            <form action="{{ route('movimientos.store') }}" method="POST"
                  id="formNuevoMovimiento" class="d-flex flex-column h-100">
                @csrf

                <div class="offcanvas-header border-bottom align-items-start p-4"
                     style="background:#F8FAFC;">
                    <div>
                        <div class="small fw-bold text-primary text-uppercase mb-1"
                             style="letter-spacing:.08em;">
                            Nuevo movimiento
                        </div>
                        <h4 class="fw-bold mb-1" id="tituloPanelMovimiento">
                            Registrar movimiento
                        </h4>
                        <p class="text-muted small mb-0">
                            Registra una salida o un ajuste de inventario.
                            Las entradas se gestionan desde Lotes.
                        </p>
                    </div>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>

                <div class="offcanvas-body p-4" style="min-height:0;">

                    {{-- Tipo --}}
                    <label class="form-label fw-semibold">Tipo de movimiento</label>

                    <div class="row g-2 mb-3">
                        @foreach ([
                            'salida' => ['Salida', 'bi-box-arrow-up', '#2563EB'],
                            'ajuste' => ['Ajuste', 'bi-sliders', '#D97706'],
                        ] as $tipo => $datos)
                            <div class="col-6">
                                <input type="radio"
                                       class="btn-check"
                                       name="tipo"
                                       id="panel_tipo_{{ $tipo }}"
                                       value="{{ $tipo }}"
                                       autocomplete="off"
                                       @checked(old('tipo', 'salida') === $tipo)
                                       required>

                                <label class="btn btn-outline-secondary w-100 py-3"
                                       for="panel_tipo_{{ $tipo }}">
                                    <i class="bi {{ $datos[1] }} d-block fs-5 mb-1"
                                       style="color:{{ $datos[2] }};"></i>
                                    {{ $datos[0] }}
                                </label>
                            </div>
                        @endforeach
                    </div>

                    @error('tipo')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    {{-- Producto --}}
                    <div class="mb-3">
                        <label for="panel_producto_id" class="form-label fw-semibold">
                            Producto
                        </label>

                        <select name="producto_id" id="panel_producto_id"
                                class="form-select @error('producto_id') is-invalid @enderror"
                                required>
                            <option value="">Selecciona un producto</option>

                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id }}"
                                    @selected((string) old('producto_id') === (string) $producto->id)>
                                    {{ $producto->nombre }}
                                </option>
                            @endforeach
                        </select>

                        @error('producto_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Lote --}}
                    <div class="mb-3">
                        <label for="panel_lote_id" class="form-label fw-semibold">
                            Lote
                        </label>

                        <select name="lote_id" id="panel_lote_id"
                                class="form-select @error('lote_id') is-invalid @enderror"
                                required>
                            <option value="">Selecciona un producto primero</option>

                            @foreach ($lotes as $lote)
                                <option value="{{ $lote->id }}"
                                        data-producto="{{ $lote->producto_id }}"
                                        data-stock="{{ $lote->cantidad }}"
                                        @selected((string) old('lote_id') === (string) $lote->id)>
                                    {{ $lote->numero_lote ?? ('Lote #' . $lote->id) }}
                                    — {{ $lote->producto->nombre ?? 'Producto' }}
                                    (Stock: {{ $lote->cantidad }})
                                </option>
                            @endforeach
                        </select>

                        @error('lote_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div class="form-text">
                            Para ingresar mercadería nueva, utiliza Lotes → Registrar lote.
                        </div>
                    </div>

                    {{-- Cantidad --}}
                    <div class="mb-3">
                        <label for="panel_cantidad" class="form-label fw-semibold">
                            Cantidad
                        </label>

                        <input type="number" name="cantidad" id="panel_cantidad"
                               class="form-control @error('cantidad') is-invalid @enderror"
                               min="1" step="1" value="{{ old('cantidad', 1) }}"
                               required>

                        @error('cantidad')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div id="panel_ayuda_cantidad" class="form-text">
                            Indica cuántas unidades deseas descontar del lote.
                        </div>
                    </div>

                    {{-- Motivo --}}
                    <div class="mb-2">
                        <label for="panel_motivo" class="form-label fw-semibold">
                            Motivo
                        </label>

                        <textarea name="motivo" id="panel_motivo"
                                  class="form-control @error('motivo') is-invalid @enderror"
                                  rows="2"
                                  placeholder="Ej.: uso en atención, producto vencido, corrección de inventario">{{ old('motivo') }}</textarea>

                        @error('motivo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="p-3 border-top bg-light d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="offcanvas">
                        Cancelar
                    </button>

                    <button type="submit"
                            class="btn btn-ds-primary text-white flex-grow-1 py-2">
                        <i class="bi bi-check-lg me-1"></i>
                        Registrar movimiento
                    </button>
                </div>
            </form>
        </div>
    @endhasanyrole

    {{-- JavaScript: filtrado de lotes y panel --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const productoSelect = document.getElementById('panel_producto_id');
            const loteSelect = document.getElementById('panel_lote_id');
            const cantidadInput = document.getElementById('panel_cantidad');
            const ayudaCantidad = document.getElementById('panel_ayuda_cantidad');
            const panel = document.getElementById('panelNuevoMovimiento');
            const form = document.getElementById('formNuevoMovimiento');

            if (!productoSelect || !loteSelect || !panel || !form) {
                return;
            }

            const tipoRadios = form.querySelectorAll('input[name="tipo"]');

            const lotes = Array.from(loteSelect.options)
                .filter(option => option.value !== '')
                .map(option => ({
                    id: option.value,
                    producto: option.dataset.producto,
                    stock: Number(option.dataset.stock || 0),
                    texto: option.textContent.trim()
                }));

            const loteAnterior = @json(old('lote_id', ''));

            function obtenerTipo() {
                const seleccionado = form.querySelector('input[name="tipo"]:checked');
                return seleccionado ? seleccionado.value : 'salida';
            }

            function filtrarLotes() {
                const productoId = productoSelect.value;
                const tipo = obtenerTipo();
                const loteActual = loteSelect.value;

                loteSelect.innerHTML = '';

                const opcionInicial = document.createElement('option');
                opcionInicial.value = '';
                opcionInicial.textContent = productoId
                    ? '-- Selecciona un lote --'
                    : '-- Selecciona un producto primero --';

                loteSelect.appendChild(opcionInicial);

                let encontrados = 0;

                lotes.forEach(function (lote) {
                    if (lote.producto !== productoId || productoId === '') {
                        return;
                    }

                    // Las salidas solo pueden usar lotes con stock.
                    // Los ajustes también pueden seleccionar lotes agotados.
                    if (tipo === 'salida' && lote.stock <= 0) {
                        return;
                    }

                    const opcion = document.createElement('option');
                    opcion.value = lote.id;
                    opcion.dataset.producto = lote.producto;
                    opcion.dataset.stock = lote.stock;
                    opcion.textContent = lote.texto;

                    if (
                        String(lote.id) === String(loteActual) ||
                        String(lote.id) === String(loteAnterior)
                    ) {
                        opcion.selected = true;
                    }

                    loteSelect.appendChild(opcion);
                    encontrados++;
                });

                if (productoId && encontrados === 0) {
                    opcionInicial.textContent = tipo === 'salida'
                        ? 'No hay lotes con stock disponible'
                        : 'Este producto no tiene lotes registrados';
                }

                actualizarCantidad();
            }

            function actualizarCantidad() {
                const tipo = obtenerTipo();
                const opcion = loteSelect.options[loteSelect.selectedIndex];
                const stock = opcion ? Number(opcion.dataset.stock || 0) : 0;

                if (tipo === 'salida') {
                    cantidadInput.max = stock > 0 ? stock : '';
                    ayudaCantidad.textContent =
                        'Indica cuántas unidades deseas descontar del lote.';
                } else {
                    cantidadInput.removeAttribute('max');
                    ayudaCantidad.textContent =
                        'Indica el stock final que debe quedar en el lote.';
                }
            }

            productoSelect.addEventListener('change', function () {
                filtrarLotes();
            });

            loteSelect.addEventListener('change', actualizarCantidad);

            tipoRadios.forEach(function (radio) {
                radio.addEventListener('change', filtrarLotes);
            });

            filtrarLotes();

            @if ($errors->any())
                bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            @endif
        });
    </script>
</x-app-layout>
