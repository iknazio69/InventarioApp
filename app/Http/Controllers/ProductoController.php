<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Categoria;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::withSum('lotes', 'cantidad')->where('activo', true);

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $q->where('nombre', 'like', '%' . $request->buscar . '%')
                ->orWhereHas('categoria', function ($q2) use ($request) {
                    $q2->where('nombre', 'like', '%' . $request->buscar . '%');
                });
            });
        }

        $productos = $query->latest()->paginate(10)->withQueryString();

        // Estadísticas generales (sobre todos los productos activos, no solo la página actual)
        $todos = Producto::withSum('lotes', 'cantidad')->where('activo', true)->get();
        $total = $todos->count();
        $sinStock = $todos->filter(fn ($p) => ($p->lotes_sum_cantidad ?? 0) == 0)->count();
        $stockBajo = $todos->filter(fn ($p) => ($p->lotes_sum_cantidad ?? 0) > 0 && ($p->lotes_sum_cantidad ?? 0) < $p->stock_minimo)->count();
        $enStock = $total - $sinStock - $stockBajo;

        // Para el panel "Agregar producto"
        $categorias = Categoria::orderBy('nombre')->get();

        return view('productos.index', compact('productos', 'total', 'enStock', 'stockBajo', 'sinStock', 'categorias'));
    }

    public function inactivos()
    {
        $productos = Producto::withSum('lotes', 'cantidad')->where('activo', false)->latest()->paginate(10);
        return view('productos.inactivos', compact('productos'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'categoria_id' => 'nullable|exists:categorias,id',
            'unidad_medida' => 'required|string|max:50',
            'stock_minimo' => 'required|integer|min:0',
            'descripcion' => 'nullable|string',
        ]);

        Producto::create($request->all());

        return redirect()->route('productos.index')->with('success', 'Producto creado correctamente.');
    }

    public function edit(Producto $producto)
    {
        $categorias = Categoria::orderBy('nombre')->get();
        return view('productos.edit', compact('producto', 'categorias'));
    }

    public function update(Request $request, Producto $producto)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'categoria_id' => 'nullable|exists:categorias,id',
            'unidad_medida' => 'required|string|max:50',
            'stock_minimo' => 'required|integer|min:0',
            'descripcion' => 'nullable|string',
        ]);

        $producto->update($request->all());

        return redirect()->route('productos.index')->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto)
    {
        $producto->update(['activo' => false]);

        return redirect()->route('productos.index')->with('success', 'Producto desactivado correctamente.');
    }

    public function reactivar(Producto $producto)
    {
        $producto->update(['activo' => true]);

        return redirect()->route('productos.inactivos')->with('success', 'Producto reactivado correctamente.');
    }
}