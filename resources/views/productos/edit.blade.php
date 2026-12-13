<x-app-layout>
    <x-slot name="header">Editar producto</x-slot>

    @php
        $stock = (int) $producto->lotes()->sum('cantidad');
        $nLotes = $producto->lotes()->where('cantidad', '>', 0)->count();
        $estado = $stock == 0 ? 'sin' : ($stock < $producto->stock_minimo ? 'bajo' : 'ok');
    @endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="small fw-bold text-primary text-uppercase mb-1">Gestión de productos</div>
            <h4 class="fw-bold mb-1">Editar producto</h4>
            <p class="text-muted small mb-0">Actualiza los datos de <strong>{{ $producto->nombre }}</strong>.</p>
        </div>

    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-circle me-1"></i> No se pudo guardar el producto.</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('productos.update', $producto) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3">
            {{-- Formulario --}}
            <div class="col-lg-8">
                <div class="ds-card p-0">
                    <div class="p-3 border-bottom d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:44px;height:44px;background:#CCFBF1;color:#0F766E;">
                            <i class="bi bi-box-seam fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Información del producto</h5>
                            <p class="text-muted small mb-0">Los campos marcados con * son obligatorios.</p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        <div class="row g-4">
                            <div class="col-12">
                                <label for="nombre" class="form-label fw-semibold">Nombre del producto *</label>
                                <input type="text" id="nombre" name="nombre" maxlength="255" required
                                       class="form-control @error('nombre') is-invalid @enderror"
                                       value="{{ old('nombre', $producto->nombre) }}">
                                @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="categoria_id" class="form-label fw-semibold">Categoría *</label>
                                <select id="categoria_id" name="categoria_id" required
                                        class="form-select @error('categoria_id') is-invalid @enderror">
                                    <option value="">Selecciona una categoría</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}"
                                            @selected((string) old('categoria_id', $producto->categoria_id) === (string) $categoria->id)>
                                            {{ $categoria->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('categoria_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="unidad_medida" class="form-label fw-semibold">Unidad de medida *</label>
                                <input type="text" id="unidad_medida" name="unidad_medida" maxlength="50" required
                                       class="form-control @error('unidad_medida') is-invalid @enderror"
                                       value="{{ old('unidad_medida', $producto->unidad_medida) }}">
                                @error('unidad_medida') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="stock_minimo" class="form-label fw-semibold">Stock mínimo *</label>
                                <input type="number" id="stock_minimo" name="stock_minimo" min="0" step="1" required
                                       class="form-control @error('stock_minimo') is-invalid @enderror"
                                       value="{{ old('stock_minimo', $producto->stock_minimo) }}">
                                <div class="form-text">Bajo este valor se genera la alerta de reposición.</div>
                                @error('stock_minimo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>


                            <div class="col-12">
                                <label for="descripcion" class="form-label fw-semibold">Descripción</label>
                                <textarea id="descripcion" name="descripcion" rows="4" maxlength="250"
                                          class="form-control @error('descripcion') is-invalid @enderror"
                                          placeholder="Marca, presentación o uso del producto...">{{ old('descripcion', $producto->descripcion) }}</textarea>
                                <div class="form-text">Opcional. Máximo 250 caracteres.</div>
                                @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="border-top p-3 d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                        <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg me-1"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-ds-primary text-white">
                            <i class="bi bi-check-lg me-1"></i> Guardar cambios
                        </button>
                    </div>
                </div>
            </div>

            {{-- Resumen --}}
            <div class="col-lg-4">
                <div class="ds-card p-0 overflow-hidden">
                    <div style="height:70px;background:linear-gradient(120deg,#2563EB,#0EA5A4);"></div>
                    <div class="p-3 p-md-4">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white mb-3"
                             style="width:52px;height:52px;margin-top:-48px;border:3px solid #fff;background:linear-gradient(135deg,#3B82F6,#14B8A6);">
                            <i class="bi bi-box-seam fs-4"></i>
                        </div>

                        <div class="fw-bold">{{ $producto->nombre }}</div>
                        <div class="text-muted small mb-3">Código {{ str_pad($producto->id, 3, '0', STR_PAD_LEFT) }}</div>

                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Stock actual</span>
                            <span class="fw-semibold">{{ number_format($stock, 0, ',', '.') }} {{ $producto->unidad_medida }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Lotes con stock</span>
                            <span class="fw-semibold">{{ $nLotes }}</span>
                        </div>
                        <div class="d-flex justify-content-between small align-items-center">
                            <span class="text-muted">Estado</span>
                            @if ($estado === 'sin')
                                <span class="badge rounded-pill ds-badge-danger px-3 py-2">Sin stock</span>
                            @elseif ($estado === 'bajo')
                                <span class="badge rounded-pill ds-badge-warn px-3 py-2">Stock bajo</span>
                            @else
                                <span class="badge rounded-pill ds-badge-ok px-3 py-2">En stock</span>
                            @endif
                        </div>

                        <hr>
                        <p class="text-muted small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            El stock no se edita aquí: cambia con las recepciones, las salidas y los ajustes.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>