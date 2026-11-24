<x-app-layout>
    <x-slot name="header">Nueva categoría</x-slot>

    <div class="ds-card p-4" style="max-width:500px;">
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form action="{{ route('categorias.store') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" value="{{ old('nombre') }}" required>
            </div>
            <a href="{{ route('categorias.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-ds-primary text-white">Guardar</button>
        </form>
    </div>
</x-app-layout>