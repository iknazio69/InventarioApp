<x-app-layout>
    <x-slot name="header">Productos</x-slot>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">Productos</h4>
            <p class="text-muted small mb-0">
                Gestiona el inventario de insumos y materiales dentales.
            </p>
        </div>

        @hasanyrole('admin|bodega')
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('categorias.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-tags"></i> Categorías
                </a>

                <a href="{{ route('productos.inactivos') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-archive"></i> Desactivados
                </a>

                <button type="button" class="btn btn-ds-primary text-white"
                        data-bs-toggle="offcanvas" data-bs-target="#panelNuevoProducto">
                    <i class="bi bi-plus-lg"></i> Agregar producto
                </button>
            </div>
        @endhasanyrole
    </div>

    <!-- Tarjetas de resumen -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total de productos</div>
                    <div class="fs-3 fw-bold">{{ $total }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#DBEAFE;">
                    <i class="bi bi-box-seam-fill" style="color:#3B82F6"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">En stock</div>
                    <div class="fs-3 fw-bold" style="color:#15803D">{{ $enStock }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#DCFCE7;">
                    <i class="bi bi-check-circle-fill" style="color:#15803D"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Stock bajo</div>
                    <div class="fs-3 fw-bold" style="color:#B45309">{{ $stockBajo }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#FEF3C7;">
                    <i class="bi bi-exclamation-triangle-fill" style="color:#B45309"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Sin stock</div>
                    <div class="fs-3 fw-bold" style="color:#B91C1C">{{ $sinStock }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#FEE2E2;">
                    <i class="bi bi-x-circle-fill" style="color:#B91C1C"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Buscador -->
    <div class="ds-card p-3 mb-3">
        <form method="GET" style="max-width: 420px;">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" name="buscar" class="form-control border-start-0"
                       placeholder="Buscar producto o categoría..."
                       value="{{ request('buscar') }}">
            </div>
        </form>
    </div>

    <!-- Tabla -->
    <div class="ds-card p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th class="ps-3 fw-normal">Código</th>
                        <th class="fw-normal">Producto</th>
                        <th class="fw-normal">Categoría</th>
                        <th class="fw-normal">Stock</th>
                        <th class="fw-normal">Estado</th>
                        <th class="fw-normal text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $producto)
                        @php
                            $stock = $producto->lotes_sum_cantidad ?? 0;
                            $estado = $stock == 0 ? 'sin' : ($stock < $producto->stock_minimo ? 'bajo' : 'ok');
                        @endphp
                        <tr>
                            <td class="ps-3 text-muted">{{ str_pad($producto->id, 3, '0', STR_PAD_LEFT) }}</td>
                            <td class="fw-semibold">{{ $producto->nombre }}</td>
                            <td>
                                @if ($producto->categoria)
                                    <span class="badge rounded-pill" style="background:#EFF6FF;color:#3B82F6;font-weight:500;">{{ $producto->categoria->nombre }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>{{ $stock }} <span class="text-muted small">{{ $producto->unidad_medida }}</span></td>
                            <td>
                                @if ($estado === 'sin')
                                    <span class="badge rounded-pill ds-badge-danger px-3 py-2">Sin stock</span>
                                @elseif ($estado === 'bajo')
                                    <span class="badge rounded-pill ds-badge-warn px-3 py-2">Stock bajo</span>
                                @else
                                    <span class="badge rounded-pill ds-badge-ok px-3 py-2">En stock</span>
                                @endif
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                @hasanyrole('admin|bodega')
                                    <a href="{{ route('productos.edit', $producto) }}" class="btn btn-sm btn-outline-secondary" title="Editar producto">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <div class="dropdown d-inline">
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}' aria-label="Más acciones">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <form action="{{ route('productos.destroy', $producto) }}" method="POST" onsubmit="return confirm('¿Desactivar este producto?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-warning">
                                                        <i class="bi bi-eye-slash me-2"></i>Desactivar
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                    <span class="badge rounded-pill" style="background:#F1F5F9;color:#64748B;">
                                        <i class="bi bi-eye me-1"></i> Solo lectura
                                    </span>
                                @endhasanyrole
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No se encontraron productos.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="text-muted small">Mostrando {{ $productos->firstItem() ?? 0 }} - {{ $productos->lastItem() ?? 0 }} de {{ $productos->total() }} productos</span>
        {{ $productos->links() }}
    </div>

    {{-- Panel lateral: Agregar producto --}}
    @hasanyrole('admin|bodega')
        <div class="offcanvas offcanvas-end" tabindex="-1" id="panelNuevoProducto"
             aria-labelledby="tituloPanelProducto"
             style="--bs-offcanvas-width: min(480px, 100vw);">

            <form action="{{ route('productos.store') }}" method="POST" class="d-flex flex-column h-100">
                @csrf

                <div class="offcanvas-header border-bottom align-items-start p-4" style="background:#F8FAFC;">
                    <div>
                        <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">
                            Nuevo producto
                        </div>
                        <h4 class="fw-bold mb-1" id="tituloPanelProducto">Agregar producto</h4>
                        <p class="text-muted small mb-0">
                            Registra un nuevo insumo para controlar el inventario dental.
                        </p>
                    </div>

                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>

                <div class="offcanvas-body p-4" style="min-height:0;">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <div class="fw-bold mb-1">
                                <i class="bi bi-exclamation-circle me-1"></i>
                                No se pudo guardar el producto.
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="prod-nombre" class="form-label fw-semibold">
                            Nombre del producto <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="prod-nombre" name="nombre"
                               class="form-control @error('nombre') is-invalid @enderror"
                               placeholder="Ej. Guantes de nitrilo"
                               value="{{ old('nombre') }}" maxlength="255" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="prod-categoria" class="form-label fw-semibold">
                            Categoría <span class="text-danger">*</span>
                        </label>
                        <select id="prod-categoria" name="categoria_id"
                                class="form-select @error('categoria_id') is-invalid @enderror" required>
                            <option value="">Selecciona una categoría</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected(old('categoria_id') == $categoria->id)>
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('categoria_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="prod-unidad" class="form-label fw-semibold">
                                Unidad de medida <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="prod-unidad" name="unidad_medida"
                                   class="form-control @error('unidad_medida') is-invalid @enderror"
                                   placeholder="Ej. caja, ml"
                                   value="{{ old('unidad_medida') }}" maxlength="50" required>
                            @error('unidad_medida')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-6">
                            <label for="prod-stock-minimo" class="form-label fw-semibold">
                                Stock mínimo <span class="text-danger">*</span>
                            </label>
                            <input type="number" id="prod-stock-minimo" name="stock_minimo"
                                   class="form-control @error('stock_minimo') is-invalid @enderror"
                                   placeholder="Ej. 10"
                                   value="{{ old('stock_minimo', 0) }}" min="0" step="1" required>
                            @error('stock_minimo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <div class="form-text mt-0">
                                <i class="bi bi-info-circle me-1"></i>
                                El stock mínimo se usa para detectar cuándo es necesario reponer existencias.
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="prod-descripcion" class="form-label fw-semibold">Descripción</label>
                        <textarea id="prod-descripcion" name="descripcion"
                                  class="form-control @error('descripcion') is-invalid @enderror"
                                  rows="4" maxlength="250"
                                  placeholder="Agrega detalles como marca, presentación o uso del producto...">{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Campo opcional. Máximo 250 caracteres.</div>
                    </div>
                </div>

                <div class="p-3 border-top bg-light d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-ds-primary text-white flex-grow-1 py-2">
                        <i class="bi bi-check-lg me-1"></i>
                        Guardar producto
                    </button>
                </div>
            </form>
        </div>
    @endhasanyrole

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const panel = document.getElementById('panelNuevoProducto');

            @if ($errors->any())
                if (panel) bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            @endif
        });
    </script>
</x-app-layout>