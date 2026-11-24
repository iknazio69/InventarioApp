
<x-app-layout>
    <x-slot name="header">
        Proveedores
    </x-slot>

    <div class="py-4">

        {{-- Encabezado --}}
        <div class="mb-4">

            <div class="small fw-bold text-primary text-uppercase mt-3 mb-2">
                Gestión de proveedores
            </div>

            <h3 class="fw-bold mb-1">Editar proveedor</h3>

            <p class="text-muted mb-0">
                Actualiza la información de contacto del proveedor seleccionado.
            </p>
        </div>

        {{-- Errores --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <div class="fw-semibold mb-1">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Revisa los siguientes campos:
                </div>

                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <form action="{{ route('proveedores.update', $proveedor) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-4">

                {{-- Formulario --}}
                <div class="col-12 col-lg-8">
                    <div class="ds-card p-3 p-md-4">

                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="rounded-3 d-flex align-items-center justify-content-center"
                                 style="width:46px;height:46px;background:#DBEAFE;color:#2563EB;">
                                <i class="bi bi-building-gear fs-4"></i>
                            </div>

                            <div>
                                <h5 class="fw-bold mb-1">Información del proveedor</h5>
                                <p class="text-muted small mb-0">
                                    Modifica los datos que necesites actualizar.
                                </p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="nombre" class="form-label fw-semibold">
                                Nombre del proveedor <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                   id="nombre"
                                   name="nombre"
                                   class="form-control @error('nombre') is-invalid @enderror"
                                   value="{{ old('nombre', $proveedor->nombre) }}"
                                   maxlength="255"
                                   required
                                   autofocus>

                            @error('nombre')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="rut" class="form-label fw-semibold">
                                    RUT
                                </label>

                                <input type="text"
                                       id="rut"
                                       name="rut"
                                       class="form-control @error('rut') is-invalid @enderror"
                                       value="{{ old('rut', $proveedor->rut) }}"
                                       placeholder="Ej.: 12.345.678-9"
                                       maxlength="20">

                                @error('rut')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="telefono" class="form-label fw-semibold">
                                    Teléfono
                                </label>

                                <input type="text"
                                       id="telefono"
                                       name="telefono"
                                       class="form-control @error('telefono') is-invalid @enderror"
                                       value="{{ old('telefono', $proveedor->telefono) }}"
                                       placeholder="Ej.: +56 9 1234 5678"
                                       maxlength="30">

                                @error('telefono')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-3 mb-3">
                            <label for="email" class="form-label fw-semibold">
                                Correo electrónico
                            </label>

                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $proveedor->email) }}"
                                   placeholder="proveedor@empresa.cl"
                                   maxlength="255">

                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-2">
                            <label for="direccion" class="form-label fw-semibold">
                                Dirección
                            </label>

                            <input type="text"
                                   id="direccion"
                                   name="direccion"
                                   class="form-control @error('direccion') is-invalid @enderror"
                                   value="{{ old('direccion', $proveedor->direccion) }}"
                                   placeholder="Calle, número, comuna o ciudad"
                                   maxlength="255">

                            @error('direccion')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-muted small mt-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Los campos marcados con <span class="text-danger">*</span> son obligatorios.
                        </div>
                    </div>
                </div>

                {{-- Panel informativo --}}
                <div class="col-12 col-lg-4">
                    <div class="ds-card p-3 p-md-4 mb-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center mb-3"
                             style="width:48px;height:48px;background:#FEF3C7;color:#D97706;">
                            <i class="bi bi-pencil-square fs-4"></i>
                        </div>

                        <h6 class="fw-bold">Editando proveedor</h6>

                        <p class="text-muted small mb-3">
                            Estás modificando los datos de:
                        </p>

                        <div class="fw-semibold mb-1">
                            {{ $proveedor->nombre }}
                        </div>

                        <div class="text-muted small">
                            RUT: {{ $proveedor->rut ?: 'No registrado' }}
                        </div>
                    </div>

                    <div class="ds-card p-3 p-md-4">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-info-circle fs-5 text-primary"></i>
                            <span class="fw-semibold">Recomendación</span>
                        </div>

                        <p class="text-muted small mb-0">
                            Mantén actualizados el teléfono, correo y dirección para facilitar la gestión de compras.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Botones --}}
            <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2 mt-4">
                <a href="{{ route('proveedores.index') }}"
                   class="btn btn-outline-secondary px-4">
                    Cancelar
                </a>

                <button type="submit" class="btn btn-ds-primary text-white px-4">
                    <i class="bi bi-check-lg me-1"></i>
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
