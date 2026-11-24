<x-app-layout>
    <x-slot name="header">Lotes</x-slot>

    @include('lotes._encabezado', [
        'titulo' => 'Nuevo lote manual',
        'subtitulo' => 'Para mercadería que no viene de una orden de compra. El sistema crea la orden automáticamente.',
        'icono' => 'bi-box-seam',
        'activa' => 'registrar',
    ])

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <form action="{{ route('lotes.store') }}" method="POST" enctype="multipart/form-data" class="ds-card p-0">
                @csrf

                <div class="p-3 border-bottom d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#DBEAFE;">
                        <i class="bi bi-box-seam fs-5" style="color:#3B82F6"></i>
                    </div>
                    <div>
                        <div class="fw-semibold">Información del lote</div>
                        <div class="text-muted small">Completa los datos marcados como obligatorios.</div>
                    </div>
                </div>

                {{-- Producto y cantidad --}}
                <div class="p-3 border-bottom">
                    <div class="text-muted fw-semibold mb-3" style="font-size:.7rem;letter-spacing:.08em;">PRODUCTO Y CANTIDAD</div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="producto_id" class="form-label small">Producto <span class="text-danger">*</span></label>
                            <select id="producto_id" name="producto_id" class="form-select" required>
                                <option value="">Seleccionar producto</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}"
                                            data-unidad="{{ $producto->unidad_medida }}"
                                            data-vence="{{ $producto->requiere_vencimiento ? '1' : '0' }}"
                                            @selected(old('producto_id') == $producto->id)>
                                        {{ $producto->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="cantidad" class="form-label small">Cantidad <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" id="cantidad" name="cantidad" class="form-control" min="1" step="1"
                                       placeholder="0" value="{{ old('cantidad') }}" required>
                                <span class="input-group-text bg-white text-muted small" id="unidad-texto">unidades</span>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label for="numero_lote" class="form-label small">N° de lote <span class="text-danger">*</span></label>
                            <input type="text" id="numero_lote" name="numero_lote" class="form-control"
                                   placeholder="Ej. LT-2026-018" value="{{ old('numero_lote') }}" maxlength="255" required>
                        </div>
                    </div>
                </div>

                {{-- Vencimiento --}}
                <div class="p-3 border-bottom">
                    <div class="text-muted fw-semibold mb-3" style="font-size:.7rem;letter-spacing:.08em;">VIGENCIA</div>

                    <div id="bloque-vencimiento" style="max-width:280px;">
                        <label for="fecha_vencimiento" class="form-label small">Fecha de vencimiento <span class="text-danger">*</span></label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" class="form-control"
                               min="{{ date('Y-m-d') }}" value="{{ old('fecha_vencimiento') }}">
                    </div>

                    <div id="sin-vencimiento" class="text-muted small d-none">
                        <i class="bi bi-info-circle me-1"></i> Este producto no tiene fecha de vencimiento.
                    </div>

                    <div class="text-muted small mt-2">
                        <i class="bi bi-calendar-check me-1"></i> Fecha de ingreso: hoy ({{ date('d-m-Y') }}).
                    </div>
                </div>

                {{-- Origen --}}
                <div class="p-3">
                    <div class="text-muted fw-semibold mb-3" style="font-size:.7rem;letter-spacing:.08em;">ORIGEN DEL INGRESO</div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="motivo" class="form-label small">Motivo <span class="text-danger">*</span></label>
                            <select id="motivo" name="motivo" class="form-select" required>
                                <option value="">Seleccionar motivo</option>
                                @foreach ($motivos as $clave => $texto)
                                    <option value="{{ $clave }}" @selected(old('motivo') === $clave)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="proveedor_id" class="form-label small">Proveedor <span class="text-muted">(opcional)</span></label>
                            <select id="proveedor_id" name="proveedor_id" class="form-select">
                                <option value="">Sin proveedor</option>
                                @foreach ($proveedores as $proveedor)
                                    <option value="{{ $proveedor->id }}" @selected(old('proveedor_id') == $proveedor->id)>{{ $proveedor->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="observacion" class="form-label small">
                                Detalle <span class="text-danger d-none" id="obs-asterisco">*</span>
                                <span class="text-muted">(obligatorio si el motivo es «Otro»)</span>
                            </label>
                            <textarea id="observacion" name="observacion" rows="2" maxlength="500" class="form-control"
                                      placeholder="Ej.: donación de la clínica Sur, guía de traslado N° 123">{{ old('observacion') }}</textarea>
                        </div>

                        <div class="col-12">
                            <label for="documento" class="form-label small">Documento de respaldo <span class="text-muted">(opcional · PDF, JPG o PNG, máx. 4 MB)</span></label>
                            <input type="file" id="documento" name="documento" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                </div>

                <div class="p-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('lotes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-ds-primary text-white">
                        <i class="bi bi-check-lg me-1"></i> Guardar lote
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="ds-card p-3 mb-3" style="background:#F0FDFA;border-color:#CCFBF1;">
                <div class="d-flex gap-2">
                    <i class="bi bi-lightbulb fs-5" style="color:#14B8A6"></i>
                    <div>
                        <div class="fw-semibold small mb-1">¿Qué pasa al guardar?</div>
                        <ul class="small text-muted ps-3 mb-0">
                            <li>Todo lote tiene una orden de compra: se crea una orden <strong>manual</strong> ya en estado Recibida.</li>
                            <li>Se registra la entrada en Movimientos, con tu usuario.</li>
                            <li>El stock del producto aumenta con este lote.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="ds-card p-3">
                <div class="fw-semibold mb-1">Próximos a vencer</div>
                <p class="text-muted small">Lotes con stock que vencen en los próximos 30 días.</p>

                @forelse ($proximos as $item)
                    @php
                        $dias = (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($item->fecha_vencimiento));
                        $color = $dias <= 7 ? '#DC2626' : '#D97706';
                    @endphp
                    <div class="d-flex justify-content-between align-items-center py-2 border-top">
                        <div>
                            <div class="fw-semibold small">{{ $item->producto->nombre }}</div>
                            <div class="text-muted" style="font-size:.72rem;">
                                {{ $item->numero_lote ?? 'Sin número' }} · {{ \Carbon\Carbon::parse($item->fecha_vencimiento)->format('d-m-Y') }}
                            </div>
                        </div>
                        <span class="badge rounded-pill" style="background:{{ $color }}1A;color:{{ $color }};">{{ $dias }} {{ $dias == 1 ? 'día' : 'días' }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0 border-top pt-3">No hay lotes por vencer en los próximos 30 días.</p>
                @endforelse
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const producto = document.getElementById('producto_id');
            const unidad = document.getElementById('unidad-texto');
            const fecha = document.getElementById('fecha_vencimiento');
            const bloqueFecha = document.getElementById('bloque-vencimiento');
            const sinVence = document.getElementById('sin-vencimiento');
            const motivo = document.getElementById('motivo');
            const observacion = document.getElementById('observacion');
            const asterisco = document.getElementById('obs-asterisco');

            function actualizarProducto() {
                const op = producto.selectedOptions[0];
                const vence = !op || op.value === '' || op.dataset.vence === '1';

                unidad.textContent = (op && op.dataset.unidad) ? op.dataset.unidad : 'unidades';
                fecha.required = vence;
                bloqueFecha.classList.toggle('d-none', !vence);
                sinVence.classList.toggle('d-none', vence);
            }

            function actualizarMotivo() {
                const esOtro = motivo.value === 'otro';
                observacion.required = esOtro;
                asterisco.classList.toggle('d-none', !esOtro);
            }

            producto.addEventListener('change', actualizarProducto);
            motivo.addEventListener('change', actualizarMotivo);

            actualizarProducto();
            actualizarMotivo();
        });
    </script>
</x-app-layout>