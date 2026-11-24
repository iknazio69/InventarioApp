<div class="fila-item rounded-3 p-3 mb-2" style="background:#F8FAFC;border:1px solid #EEF0F4;">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small fw-bold text-muted text-uppercase" style="letter-spacing:.06em;">
            Producto <span class="numero-fila">1</span>
        </span>
        <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila" title="Quitar producto">
            <i class="bi bi-trash"></i>
        </button>
    </div>

    <div class="mb-2">
        <label class="form-label small">Producto <span class="text-danger">*</span></label>
        <select name="productos[]" class="form-select" required>
            <option value="">Selecciona un producto</option>
            @foreach ($productos as $producto)
                <option value="{{ $producto->id }}" @selected($productoId == $producto->id)>{{ $producto->nombre }}</option>
            @endforeach
        </select>
    </div>

    <div class="row g-2">
        <div class="col-6">
            <label class="form-label small">Cantidad <span class="text-danger">*</span></label>
            <input type="number" name="cantidades[]" class="form-control input-cantidad" min="1" step="1" value="{{ $cantidad }}" required>
        </div>
        <div class="col-6">
            <label class="form-label small">Precio unitario</label>
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" name="precios[]" class="form-control input-precio" min="0" step="0.01" value="{{ $precio }}" placeholder="0">
            </div>
        </div>
    </div>
</div>