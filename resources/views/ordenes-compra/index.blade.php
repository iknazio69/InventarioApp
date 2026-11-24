
<x-app-layout>
    <x-slot name="header">Órdenes de compra</x-slot>

    @php
        $estados = \App\Models\OrdenCompra::ESTADOS;
        $esAdmin = auth()->user()->hasRole('admin');
        $porRevisar = $conteos->get('en_revision', 0);
    @endphp

    {{-- Encabezado --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Órdenes de compra</h4>
            <p class="text-muted small mb-0">
                Crea las órdenes, envíalas a revisión y descarga las aprobadas.
            </p>
        </div>

        @hasanyrole('admin|comprador')
            <button type="button" class="btn btn-ds-primary text-white"
                    data-bs-toggle="offcanvas" data-bs-target="#panelNuevaOrden">
                <i class="bi bi-plus-lg me-1"></i>
                Nueva orden
            </button>
        @endhasanyrole
    </div>

    {{-- Mensajes --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Aviso para el administrador --}}
    @if ($esAdmin && $porRevisar > 0)
        <div class="alert alert-primary d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <span>
                <i class="bi bi-hourglass-split me-1"></i>
                Hay <strong>{{ $porRevisar }}</strong>
                {{ $porRevisar == 1 ? 'orden pendiente' : 'órdenes pendientes' }} de tu revisión.
            </span>
            <a href="{{ route('ordenes-compra.index', ['estado' => 'en_revision']) }}" class="btn btn-sm btn-primary">
                Revisar
            </a>
        </div>
    @endif

    {{-- Resumen --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['titulo' => 'Total de órdenes', 'valor' => $conteos->sum(), 'color' => '#3B82F6', 'bg' => '#DBEAFE', 'icono' => 'bi-receipt', 'estado' => null],
            ['titulo' => 'En revisión', 'valor' => $conteos->get('en_revision', 0), 'color' => '#2563EB', 'bg' => '#DBEAFE', 'icono' => 'bi-hourglass-split', 'estado' => 'en_revision'],
            ['titulo' => 'Rechazadas', 'valor' => $conteos->get('rechazada', 0), 'color' => '#DC2626', 'bg' => '#FEE2E2', 'icono' => 'bi-x-circle', 'estado' => 'rechazada'],
            ['titulo' => 'Aprobadas', 'valor' => $conteos->get('aprobada', 0), 'color' => '#16A34A', 'bg' => '#DCFCE7', 'icono' => 'bi-check-circle', 'estado' => 'aprobada'],
        ] as $c)
            <div class="col-6 col-xl-3">
                <a href="{{ route('ordenes-compra.index', $c['estado'] ? ['estado' => $c['estado']] : []) }}"
                   class="ds-card p-3 d-flex justify-content-between align-items-center h-100 text-decoration-none text-reset">
                    <div>
                        <div class="text-muted small">{{ $c['titulo'] }}</div>
                        <div class="fs-3 fw-bold" style="color:{{ $c['color'] }};">{{ $c['valor'] }}</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:44px;height:44px;background:{{ $c['bg'] }};color:{{ $c['color'] }};">
                        <i class="bi {{ $c['icono'] }} fs-5"></i>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Tabla --}}
    <div class="ds-card p-0 overflow-hidden">
        <div class="p-3 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h5 class="fw-bold mb-1">Listado de órdenes</h5>
                <p class="text-muted small mb-0">{{ $ordenes->total() }} órdenes {{ request('estado') ? 'con este estado' : 'registradas' }}</p>
            </div>

            <form method="GET" class="d-flex gap-2 align-items-center">
                <select name="estado" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:170px;">
                    <option value="">Todos los estados</option>
                    @foreach ($estados as $clave => $datos)
                        <option value="{{ $clave }}" @selected(request('estado') === $clave)>{{ $datos['texto'] }}</option>
                    @endforeach
                </select>

                @if (request('estado'))
                    <a href="{{ route('ordenes-compra.index') }}" class="btn btn-sm btn-outline-secondary" title="Quitar filtro">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th class="ps-3 fw-normal">Código</th>
                        <th class="fw-normal">Fecha</th>
                        <th class="fw-normal">Proveedor</th>
                        <th class="fw-normal">Creada por</th>
                        <th class="fw-normal">Estado</th>
                        <th class="fw-normal text-end pe-3">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($ordenes as $orden)
                        @php
                            $e = $estados[$orden->estado] ?? ['texto' => ucfirst($orden->estado), 'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-circle'];
                        @endphp
                        <tr>
                            {{-- Código y tipo de orden --}}
                            <td class="ps-3 text-muted text-nowrap">
                                {{ $orden->codigo }}

                                @if ($orden->esManual())
                                    <span class="badge rounded-pill ms-1" style="background:#F3E8FF;color:#7E22CE;font-weight:500;">
                                        Manual
                                    </span>
                                @endif
                            </td>

                            <td class="text-nowrap">
                                <i class="bi bi-calendar3 text-muted me-1"></i>
                                {{ \Carbon\Carbon::parse($orden->fecha)->format('d-m-Y') }}
                            </td>

                            <td class="fw-semibold">{{ $orden->proveedor->nombre ?? 'Sin proveedor' }}</td>

                            <td class="text-muted">{{ $orden->user->name ?? '-' }}</td>

                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['color'] }};font-weight:500;">
                                    <i class="bi {{ $e['icono'] }} me-1"></i> {{ $e['texto'] }}
                                </span>
                            </td>

                            <td class="text-end pe-3 text-nowrap">
                                @if ($esAdmin && $orden->estado === 'en_revision')
                                    <a href="{{ route('ordenes-compra.show', $orden) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-clipboard-check me-1"></i> Revisar
                                    </a>
                                @else
                                    <a href="{{ route('ordenes-compra.show', $orden) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                @endif

                                {{-- Recibir orden --}}
                                @hasanyrole('admin|bodega')
                                    @if ($orden->puedeRecibirse())
                                        <a href="{{ route('ordenes-compra.recepcion', $orden) }}"
                                           class="btn btn-sm btn-ds-primary text-white"
                                           title="Recibir orden">
                                            <i class="bi bi-box-seam me-1"></i> Recibir
                                        </a>
                                    @endif
                                @endhasanyrole

                                {{-- Descargar PDF solo para órdenes no manuales --}}
                                @if (in_array($orden->estado, ['aprobada', 'enviada', 'recibida']) && ! $orden->esManual())
                                    <a href="{{ route('ordenes-compra.pdf', $orden) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Descargar PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                @endif

                                @hasanyrole('admin|comprador')
                                    @if ($orden->puedeEditarse())
                                        <a href="{{ route('ordenes-compra.edit', $orden) }}"
                                           class="btn btn-sm btn-outline-secondary" title="Editar orden">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form action="{{ route('ordenes-compra.destroy', $orden) }}" method="POST"
                                              class="d-inline" onsubmit="return confirm('¿Eliminar esta orden de compra?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar orden">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endhasanyrole
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-receipt display-6 text-muted"></i>
                                <p class="fw-semibold mt-3 mb-1">No hay órdenes de compra</p>
                                <p class="text-muted small mb-3">
                                    {{ request('estado') ? 'No hay órdenes con este estado.' : 'Registra una nueva orden para comenzar.' }}
                                </p>

                                @if (! request('estado'))
                                    @hasanyrole('admin|comprador')
                                        <button type="button" class="btn btn-ds-primary text-white"
                                                data-bs-toggle="offcanvas" data-bs-target="#panelNuevaOrden">
                                            <i class="bi bi-plus-lg me-1"></i>
                                            Crear primera orden
                                        </button>
                                    @endhasanyrole
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ordenes->hasPages())
            <div class="p-3 border-top">
                {{ $ordenes->links() }}
            </div>
        @endif
    </div>

    {{-- Panel lateral: Nueva orden de compra --}}
    @hasanyrole('admin|comprador')
        @php $filas = max(count(old('productos', [])), 1); @endphp

        <div class="offcanvas offcanvas-end" tabindex="-1" id="panelNuevaOrden"
             aria-labelledby="tituloPanelOrden"
             style="--bs-offcanvas-width: min(680px, 100vw);">

            <form action="{{ route('ordenes-compra.store') }}" method="POST" class="d-flex flex-column h-100">
                @csrf

                <div class="offcanvas-header border-bottom align-items-start p-4" style="background:#F8FAFC;">
                    <div>
                        <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">
                            Nueva solicitud
                        </div>
                        <h4 class="fw-bold mb-1" id="tituloPanelOrden">Generar orden de compra</h4>
                        <p class="text-muted small mb-0">
                            Guárdala como borrador o envíala a revisión del administrador.
                        </p>
                    </div>

                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>

                <div class="offcanvas-body p-4" style="min-height:0;">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <div class="fw-bold mb-1">
                                <i class="bi bi-exclamation-circle me-1"></i>
                                Revisa los datos ingresados.
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- 1. Información general --}}
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center" style="background:#DBEAFE;color:#3B82F6;width:30px;height:30px;">1</span>
                        <span class="fw-semibold">Información general</span>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label for="orden-proveedor" class="form-label fw-semibold">
                                Proveedor <span class="text-danger">*</span>
                            </label>
                            <select id="orden-proveedor" name="proveedor_id"
                                    class="form-select @error('proveedor_id') is-invalid @enderror" required>
                                <option value="">Selecciona un proveedor</option>
                                @foreach ($proveedores as $proveedor)
                                    <option value="{{ $proveedor->id }}" @selected(old('proveedor_id') == $proveedor->id)>
                                        {{ $proveedor->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('proveedor_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="orden-fecha" class="form-label fw-semibold">
                                Fecha <span class="text-danger">*</span>
                            </label>
                            <input type="date" id="orden-fecha" name="fecha"
                                   class="form-control @error('fecha') is-invalid @enderror"
                                   value="{{ old('fecha', date('Y-m-d')) }}" required>
                            @error('fecha')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="orden-notas" class="form-label fw-semibold">Notas u observaciones</label>
                        <textarea id="orden-notas" name="notas" rows="2"
                                  class="form-control @error('notas') is-invalid @enderror"
                                  placeholder="Indicaciones para el proveedor, condiciones de entrega, etc.">{{ old('notas') }}</textarea>
                        @error('notas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr>

                    {{-- 2. Productos --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center" style="background:#DBEAFE;color:#3B82F6;width:30px;height:30px;">2</span>
                            <span class="fw-semibold">Productos de la orden</span>
                        </div>

                        <button type="button" id="btn-agregar-fila" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus-lg"></i> Agregar producto
                        </button>
                    </div>

                    <div id="filas-orden">
                        @for ($i = 0; $i < $filas; $i++)
                            @include('ordenes-compra._fila', [
                                'productos' => $productos,
                                'productoId' => old("productos.$i"),
                                'cantidad' => old("cantidades.$i", 1),
                                'precio' => old("precios.$i"),
                            ])
                        @endfor
                    </div>

                    <div class="text-muted small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        El precio unitario es opcional. Si lo dejas vacío, esa línea no suma al total estimado.
                    </div>

                    {{-- Resumen --}}
                    <div class="ds-card p-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Cantidad de productos</span>
                            <span class="fw-semibold" id="resumen-cantidad">1</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top pt-2">
                            <span class="fw-bold">Total estimado</span>
                            <span class="fs-5 fw-bold" style="color:#3B82F6;" id="resumen-total">$0</span>
                        </div>
                    </div>
                </div>

                <div class="p-3 border-top bg-light d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">
                        Cancelar
                    </button>
                    <button type="submit" name="accion" value="borrador" class="btn btn-outline-primary">
                        Guardar borrador
                    </button>
                    <button type="submit" name="accion" value="revision" class="btn btn-ds-primary text-white flex-grow-1 py-2">
                        <i class="bi bi-send me-1"></i>
                        Enviar a revisión
                    </button>
                </div>
            </form>
        </div>

        <template id="plantilla-fila-orden">
            @include('ordenes-compra._fila', [
                'productos' => $productos,
                'productoId' => null,
                'cantidad' => 1,
                'precio' => '',
            ])
        </template>
    @endhasanyrole

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const panel = document.getElementById('panelNuevaOrden');
            if (!panel) return;

            const contenedor = document.getElementById('filas-orden');
            const plantilla = document.getElementById('plantilla-fila-orden');
            const resumenCantidad = document.getElementById('resumen-cantidad');
            const resumenTotal = document.getElementById('resumen-total');

            function actualizar() {
                const filas = contenedor.querySelectorAll('.fila-item');
                let total = 0;

                filas.forEach(function (fila, i) {
                    fila.querySelector('.numero-fila').textContent = i + 1;
                    fila.querySelector('.btn-quitar-fila').disabled = filas.length === 1;

                    const cantidad = Number(fila.querySelector('.input-cantidad').value) || 0;
                    const precio = Number(fila.querySelector('.input-precio').value) || 0;
                    total += cantidad * precio;
                });

                resumenCantidad.textContent = filas.length;
                resumenTotal.textContent = total.toLocaleString('es-CL', {
                    style: 'currency',
                    currency: 'CLP',
                    maximumFractionDigits: 0
                });
            }

            document.getElementById('btn-agregar-fila').addEventListener('click', function () {
                contenedor.appendChild(plantilla.content.cloneNode(true));
                actualizar();
            });

            contenedor.addEventListener('click', function (e) {
                const boton = e.target.closest('.btn-quitar-fila');
                if (!boton) return;

                if (contenedor.querySelectorAll('.fila-item').length > 1) {
                    boton.closest('.fila-item').remove();
                    actualizar();
                }
            });

            contenedor.addEventListener('input', function (e) {
                if (e.target.classList.contains('input-cantidad') || e.target.classList.contains('input-precio')) {
                    actualizar();
                }
            });

            actualizar();

            @if ($errors->any())
                bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            @endif
        });
    </script>
</x-app-layout>
