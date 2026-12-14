<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class EvitarDobleEnvio
{
    public function handle(Request $request, Closure $next, int $segundos = 5)
    {
        if (! $request->isMethod('post') || $request->expectsJson()) {
            return $next($request);
        }

        $clave = 'doble-envio:' . sha1(
            ($request->user()?->id ?? $request->ip())
            . '|' . $request->path()
            . '|' . json_encode(Arr::except($request->input(), ['_token']))
        );

        if (! Cache::add($clave, 1, $segundos)) {
            return back()->withInput()->with('error', 'Esta operación ya se envió. Revisa el listado antes de repetirla.');
        }

        return $next($request);
    }
}