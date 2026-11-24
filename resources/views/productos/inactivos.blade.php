<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Productos desactivados
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="m-0">Productos desactivados</h4>
                <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary">Volver a productos activos</a>
            </div>

            <div class="bg-white p-3 rounded shadow-sm">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Unidad</th>
                            <th>Stock actual</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $producto)
                            <tr>
                                <td>{{ $producto->nombre }}</td>
                                <td>{{ $producto->categoria->nombre ?? '-' }}</td>
                                <td>{{ $producto->unidad_medida }}</td>
                                <td>{{ $producto->lotes_sum_cantidad ?? 0 }}</td>
                                <td>
                                    <form action="{{ route('productos.reactivar', $producto) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success">Reactivar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No hay productos desactivados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {{ $productos->links() }}
            </div>
        </div>
    </div>
</x-app-layout>