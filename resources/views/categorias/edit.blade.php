<x-app-layout>
    <x-slot name="header">Editar categoría</x-slot>

    <div class="ds-card p-4" style="max-width:500px;">
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form action="{{ route('categorias.update', $categoria) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" value="{{ old('nombre', $categoria->nombre) }}" required>
            </div>
            <a href="{{ route('categorias.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-ds-primary text-white">Actualizar</button>
        </form>
    </div>
</x-app-layout>