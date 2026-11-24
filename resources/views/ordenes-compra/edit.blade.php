<x-app-layout>
    <x-slot name="header">Órdenes de compra</x-slot>

    @php
        $filasEdit = old('productos') !== null
            ? collect(old('productos'))->map(fn ($p, $i) => ['producto' => $p, 'cantidad' => old("cantidades.$i"), 'precio' => old("precios.$i")])->values()
            : $orden->items->map(fn ($it) => ['producto' => $it->producto_id, 'cantidad' => $it->cantidad, 'precio' => $it->precio_unitario])->values();
    @endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Editar orden {{ $orden->codigo }}</h4>
            <p class="text-muted small mb-0">
                Modifica los datos y los productos. Luego guarda los cambios o envíala a revisión.
            </p>
        </div>

        <a href="{{ route('ordenes-compra.show', $orden) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Volver al detalle
        </a>
    </div>

    @if ($orden->estado === 'rechazada')
        <div class="alert alert-danger">
            <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1"></i> Esta orden fue rechazada</div>
            <div>{{ $orden->motivo_rechazo }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-circle me-1"></i>
                Revisa los datos ingresados.
            </div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('ordenes-compra.update', $orden) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="ds-card p-3 p-md-4 mb-3">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center" style="background:#DBEAFE;color:#3B82F6;width:30px;height:30px;">1</span>
                <span class="fw-semibold">Información general</span>
            </div>

            <div class="row g-3">
                <div class="col-md-7">
                    <label for="proveedor_id" class="form-label fw-semibold">
                        Proveedor <span class="text-danger">*</span>
                    </label>
                    <select id="proveedor_id" name="proveedor_id"
                            class="form-select @error('proveedor_id') is-invalid @enderror" required>
                        <option value="">Selecciona un proveedor</option>
                        @foreach ($proveedores as $proveedor)
                            <option value="{{ $proveedor->id }}" @selected(old('proveedor_id', $orden->proveedor_id) == $proveedor->id)>
                                {{ $proveedor->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('proveedor_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-5">
                    <label for="fecha" class="form-label fw-semibold">
                        Fecha <span class="text-danger">*</span>
                    </label>
                    <input type="date" id="fecha" name="fecha"
                           class="form-control @error('fecha') is-invalid @enderror"
                           value="{{ old('fecha', \Carbon\Carbon::parse($orden->fecha)->format('Y-m-d')) }}" required>
                    @error('fecha')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="notas" class="form-label fw-semibold">Notas u observaciones</label>
                    <textarea id="notas" name="notas" rows="2"
                              class="form-control @error('notas') is-invalid @enderror"
                              placeholder="Indicaciones para el proveedor, condiciones de entrega, etc.">{{ old('notas', $orden->notas) }}</textarea>
                    @error('notas')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="ds-card p-3 p-md-4 mb-3">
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
                @foreach ($filasEdit as $fila)
                    @include('ordenes-compra._fila', [
                        'productos' => $productos,
                        'productoId' => $fila['producto'],
                        'cantidad' => $fila['cantidad'],
                        'precio' => $fila['precio'],
                    ])
                @endforeach
            </div>

            <div class="text-muted small mb-3">
                <i class="bi bi-info-circle me-1"></i>
                El precio unitario es opcional. Si lo dejas vacío, esa línea no suma al total estimado.
            </div>

            <div class="row justify-content-end">
                <div class="col-md-6 col-lg-5">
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
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2 mb-4">
            <a href="{{ route('ordenes-compra.show', $orden) }}" class="btn btn-outline-secondary">
                Cancelar
            </a>
            <button type="submit" name="accion" value="guardar" class="btn btn-outline-primary">
                <i class="bi bi-save me-1"></i> Guardar cambios
            </button>
            <button type="submit" name="accion" value="revision" class="btn btn-ds-primary text-white">
                <i class="bi bi-send me-1"></i> Guardar y enviar a revisión
            </button>
        </div>
    </form>

    <template id="plantilla-fila-orden">
        @include('ordenes-compra._fila', [
            'productos' => $productos,
            'productoId' => null,
            'cantidad' => 1,
            'precio' => '',
        ])
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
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
        });
    </script>
</x-app-layout>