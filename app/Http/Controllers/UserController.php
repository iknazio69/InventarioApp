<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Bitacora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles')->latest()->paginate(10);
        return view('usuarios.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::all();
        return view('usuarios.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|lowercase|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
        ], [
            'email.lowercase' => 'El correo debe escribirse en minúsculas.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole($request->role);

        // Registrar asignación del rol en la bitácora
        Bitacora::registrar(
            'modificado',
            'asignó el rol «' . $request->role . '» al usuario «' . $user->name . '»',
            [
                'modulo' => 'Usuarios',
                'entidad_tipo' => User::class,
                'entidad_id' => $user->id,
                'despues' => ['rol' => $request->role],
            ]
        );

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario)
    {
        $roles = Role::all();
        return view('usuarios.edit', ['user' => $usuario, 'roles' => $roles]);
    }

    public function update(Request $request, User $usuario)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|lowercase|unique:users,email,' . $usuario->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
        ], [
            'email.lowercase' => 'El correo debe escribirse en minúsculas.',
        ]);

        $usuario->update([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password
                ? Hash::make($request->password)
                : $usuario->password,
        ]);

        // Obtener el rol anterior antes de modificarlo
        $rolAnterior = $usuario->getRoleNames()->first();

        // Actualizar el rol
        $usuario->syncRoles([$request->role]);

        // Registrar únicamente si el rol cambió
        if ($rolAnterior !== $request->role) {
            Bitacora::registrar(
                'modificado',
                "cambió el rol de «{$usuario->name}»: {$rolAnterior} → {$request->role}",
                [
                    'modulo' => 'Usuarios',
                    'entidad_tipo' => User::class,
                    'entidad_id' => $usuario->id,
                    'antes' => ['rol' => $rolAnterior],
                    'despues' => ['rol' => $request->role],
                ]
            );
        }

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $usuario->delete();

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}