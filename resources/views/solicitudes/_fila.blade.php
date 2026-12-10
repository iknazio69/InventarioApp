<div class="fila-item rounded-3 p-3 mb-2" style="background:#F8FAFC;border:1px solid #EEF0F4;">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small fw-bold text-muted text-uppercase" style="letter-spacing:.06em;">
            Insumo <span class="numero-fila">1</span>
        </span>
        <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila" title="Quitar">
            <i class="bi bi-trash"></i>
        </button>
    </div>

    <div class="row g-2">
        <div class="col-8">
            <select name="productos[]" class="form-select select-producto" required>
                <option value="" data-disp="0">Selecciona un insumo</option>
                @foreach ($productos as $p)
                    <option value="{{ $p->id }}" data-disp="{{ (int) $p->disponible }}" @selected($productoId == $p->id)>
                        {{ $p->nombre }} · {{ (int) $p->disponible }} disp.
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-4">
            <input type="number" name="cantidades[]" class="form-control input-cantidad" min="1" step="1"
                   value="{{ $cantidad }}" placeholder="Cant." required>
        </div>
    </div>
</div>