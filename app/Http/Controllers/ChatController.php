<?php

namespace App\Http\Controllers;

use App\Services\AsistenteDeInsumos;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function mensaje(Request $request, AsistenteDeInsumos $asistente)
    {
        $datos = $request->validate([
            'texto' => 'nullable|string|max:300',
            'accion' => 'nullable|string|max:30',
            'datos' => 'nullable|array',
        ]);

        return response()->json($asistente->responder(
            $request->user(),
            $datos['texto'] ?? null,
            $datos['accion'] ?? null,
            $datos['datos'] ?? []
        ));
    }
}