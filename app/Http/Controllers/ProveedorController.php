<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use App\Rules\RutChileno;
use App\Rules\TelefonoChileno;
use App\Support\Chile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProveedorController extends Controller
{
    public function index()
    {
        $proveedores = Proveedor::latest()->paginate(10);

        return view('proveedores.index', compact('proveedores'));
    }

    public function store(Request $request)
    {
        $this->normalizar($request);

        $request->validate($this->reglas(), $this->mensajes());

        Proveedor::create($request->only(['nombre', 'rut', 'telefono', 'email', 'direccion']));

        return redirect()->route('proveedores.index')->with('success', 'Proveedor creado correctamente.');
    }

    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.edit', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $this->normalizar($request);

        $request->validate($this->reglas($proveedor), $this->mensajes());

        $proveedor->update($request->only(['nombre', 'rut', 'telefono', 'email', 'direccion']));

        return redirect()->route('proveedores.index')->with('success', 'Proveedor actualizado correctamente.');
    }

    public function destroy(Proveedor $proveedor)
    {
        $proveedor->delete();

        return redirect()->route('proveedores.index')->with('success', 'Proveedor eliminado correctamente.');
    }

    // Deja el RUT y el teléfono en un formato único antes de validar.
    // Si no son válidos se dejan tal cual, para que la regla muestre el error.
    private function normalizar(Request $request): void
    {
        if (Chile::rutValido($request->rut)) {
            $request->merge(['rut' => Chile::formatearRut($request->rut)]);
        }

        if (Chile::telefonoNacional($request->telefono)) {
            $request->merge(['telefono' => Chile::formatearTelefono($request->telefono)]);
        }
    }

    private function reglas(?Proveedor $proveedor = null): array
    {
        return [
            'nombre' => 'required|string|max:255',
            'rut' => ['bail', 'nullable', 'string', 'max:20', new RutChileno, Rule::unique('proveedores', 'rut')->ignore($proveedor?->id)],
            'telefono' => ['nullable', 'string', 'max:30', new TelefonoChileno],
            'email' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:255',
        ];
    }

    private function mensajes(): array
    {
        return [
            'rut.unique' => 'Ya existe un proveedor con este RUT.',
        ];
    }
}