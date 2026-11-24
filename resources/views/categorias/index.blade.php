<x-app-layout>
    <x-slot name="header">Categorías</x-slot>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-tags text-primary me-2"></i>Categorías</h4>
            <p class="text-muted small mb-0">Aquí puedes ver, crear y gestionar las categorías de productos de tu inventario.</p>
        </div>
        <button type="button" class="btn btn-ds-primary text-white" data-bs-toggle="modal" data-bs-target="#modalNuevaCategoria">
            <i class="bi bi-plus-lg"></i> Nueva categoría
        </button>
    </div>

    <div class="ds-card p-0">
        <div class="p-3 border-bottom">
            <div class="input-group" style="max-width: 420px;">
                <span class="input-group-text bg-white border-end-0">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" id="buscarCategoria" class="form-control border-start-0" placeholder="Buscar categoría...">
            </div>
        </div>

        <table class="table table-hover align-middle mb-0" id="tablaCategorias">
            <thead>
                <tr class="text-muted small">
                    <th class="ps-3 fw-normal">Nombre</th>
                    <th class="fw-normal">Productos</th>
                    <th class="fw-normal">Estado</th>
                    <th class="fw-normal text-end pe-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categorias as $categoria)
                    @php
                        $colores = ['#DBEAFE:#3B82F6', '#F3E8FF:#9333EA', '#DCFCE7:#16A34A', '#FEF3C7:#D97706', '#FCE7F3:#DB2777', '#F1F5F9:#64748B'];
                        [$bg, $fg] = explode(':', $colores[$categoria->id % count($colores)]);
                    @endphp
                    <tr class="fila-categoria" data-nombre="{{ strtolower($categoria->nombre) }}">
                        <td class="ps-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:38px;height:38px;background:{{ $bg }};flex-shrink:0;">
                                    <i class="bi bi-emoji-smile" style="color:{{ $fg }}"></i>
                                </div>
                                <span class="fw-semibold">{{ $categoria->nombre }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge rounded-pill" style="background:#F1F5F9;color:#334155;">
                                {{ $categoria->productos_count }} {{ Str::plural('producto', $categoria->productos_count) }}
                            </span>
                        </td>
                        <td><span class="badge rounded-pill ds-badge-ok px-3 py-2">Activa</span></td>
                        <td class="text-end pe-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditar{{ $categoria->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('categorias.destroy', $categoria) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta categoría?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="modalEditar{{ $categoria->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('categorias.update', $categoria) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title">Editar categoría</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label">Nombre</label>
                                        <input type="text" name="nombre" class="form-control" value="{{ $categoria->nombre }}" required>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-ds-primary text-white">Actualizar</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No hay categorías registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $categorias->links() }}</div>

    <div class="modal fade" id="modalNuevaCategoria" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('categorias.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Nueva categoría</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" placeholder="ej: Anestesia, Guantes, Endodoncia" required autofocus>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-ds-primary text-white">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('buscarCategoria').addEventListener('input', function (e) {
            const texto = e.target.value.toLowerCase();
            document.querySelectorAll('.fila-categoria').forEach(fila => {
                fila.style.display = fila.dataset.nombre.includes(texto) ? '' : 'none';
            });
        });
    </script>
</x-app-layout>