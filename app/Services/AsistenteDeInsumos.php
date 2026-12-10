<?php

namespace App\Services;

use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AsistenteDeInsumos
{
    private const PREFIJOS = 'necesito|necesitamos|necesitaria|requiero|requerimos|quiero|queremos|solicito|solicitamos|solicitar|pedir|pido|pedimos|me puedes dar|me pueden dar|me das|dame|mandame|enviame|traeme|agrega|agregar|anota|por favor|porfavor|porfa|favor|oye|disculpa';

    private const NUMEROS = [
        'un' => 1, 'uno' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5,
        'seis' => 6, 'siete' => 7, 'ocho' => 8, 'nueve' => 9, 'diez' => 10, 'once' => 11,
        'doce' => 12, 'docena' => 12, 'quince' => 15, 'veinte' => 20,
    ];

    private const RELLENO = [
        'unidad', 'unidades', 'caja', 'cajas', 'paquete', 'paquetes', 'rollo', 'rollos', 'frasco', 'frascos',
        'tubo', 'tubos', 'bolsa', 'bolsas', 'pack', 'packs', 'set', 'sets', 'par', 'pares',
        'de', 'del', 'la', 'el', 'los', 'las', 'un', 'una', 'uno', 'unos', 'unas', 'mas', 'por', 'favor',
        'porfa', 'gracias', 'que', 'con', 'en', 'me', 'mi', 'mis', 'hay', 'tienen', 'tenemos', 'queda',
        'quedan', 'disponible', 'disponibles', 'stock', 'existencia', 'cuanto', 'cuantos', 'cuantas',
        'algun', 'alguna', 'algunos', 'algunas',
    ];

    public function __construct(private SolicitudesDeInsumos $solicitudes) {}

    public function responder(User $usuario, ?string $texto, ?string $accion, array $datos): array
    {
        $mensajes = $accion
            ? $this->alAccion($usuario, $accion, $datos)
            : (filled($texto) ? $this->alTexto($usuario, trim($texto)) : [$this->bienvenida($usuario)]);

        return ['mensajes' => $mensajes, 'carrito' => $this->carrito()];
    }

    // ---------- Botones ----------

    private function alAccion(User $u, string $accion, array $d): array
    {
        $id = (int) ($d['producto_id'] ?? 0);
        $motivo = is_string($d['motivo'] ?? null) ? $d['motivo'] : null;

        return match ($accion) {
            'inicio' => [$this->bienvenida($u)],
            'carrito' => [],
            'ayuda' => [$this->ayuda()],
            'nada' => [$this->msg('De acuerdo.')],
            'agregar' => $this->agregarPorId($id, (int) ($d['cantidad'] ?? 1)),
            'mas' => $this->ajustar($id, 1),
            'menos' => $this->ajustar($id, -1),
            'quitar' => $this->quitar($id),
            'vaciar' => $this->vaciar(),
            'motivo' => $this->fijarMotivo((string) $motivo),
            'enviar' => $this->enviar($u, $motivo),
            'mis_solicitudes' => $this->misSolicitudes($u),
            'cancelar_solicitud' => $this->cancelarSolicitud($u, (int) ($d['id'] ?? 0), (bool) ($d['confirmado'] ?? false)),
            default => [$this->msg('No entendí esa opción.', [], $this->menu())],
        };
    }

    // ---------- Texto libre ----------

    private function alTexto(User $u, string $texto): array
    {
        $norm = $this->normalizar($texto);

        // Si se le pidió el motivo, el siguiente texto es el motivo (salvo que sea una orden)
        if (session('chat.esperando_motivo') && ! $this->esComando($norm)) {
            return $this->fijarMotivo($texto);
        }

        $norm = trim(preg_replace('/^(hola|buenas( tardes| noches| dias)?|buen dia|buenos dias|hey)\b[\s,]*/', '', $norm));

        if ($norm === '') {
            return [$this->bienvenida($u)];
        }

        if (preg_match('/^(ayuda|menu|opciones|que puedes hacer|como funciona|como te uso)\b/', $norm)) {
            return [$this->ayuda()];
        }

        if (preg_match('/\b(mis solicitudes|mi solicitud|mis pedidos|mi pedido|historial|como va|en que quedo)\b/', $norm)) {
            return $this->misSolicitudes($u);
        }

        if (preg_match('/^(cancelar|anular)\b.*?(\d{1,6})\s*$/', $norm, $m)) {
            return $this->cancelarSolicitud($u, (int) $m[2], false);
        }

        if (preg_match('/^(cancelar|anular|vaciar|limpiar|borrar todo|empezar de nuevo)( todo| solicitud| pedido| carrito)?$/', $norm)) {
            return $this->vaciar();
        }

        if (preg_match('/^(quitar|sacar|eliminar|borrar|remover)\s+(.+)$/', $norm, $m)) {
            return $this->quitarPorNombre($m[2]);
        }

        if (preg_match('/^(enviar|envia|confirmar|confirmo|listo|ok|dale|mandar|manda|si|enviala|envialo)(\s+(la\s+)?(solicitud|pedido))?$/', $norm)) {
            return $this->enviar($u, null);
        }

        if (preg_match('/^(motivo|es para|para)\b/', $norm)) {
            return $this->fijarMotivo(preg_replace('/^\s*(motivo|es para|para)\s*[:\-]?\s*/iu', '', $texto));
        }

        [$parteItems, $motivo] = $this->separarMotivo($texto);
        $resultados = $this->buscarItems($parteItems);

        // «pasta para profilaxis»: si al dividir por «para» no se encuentra nada, se prueba con el texto completo
        if ($motivo !== null && ! $this->hayProductos($resultados)) {
            $completo = $this->buscarItems($texto);

            if ($this->hayProductos($completo)) {
                $resultados = $completo;
                $motivo = null;
            }
        }

        if (! $resultados) {
            return [$this->msg(
                'No te entendí del todo. Escribe, por ejemplo: «necesito 2 cajas de guantes y 1 resina para la atención de Pérez».',
                [],
                $this->menu()
            )];
        }

        $esConsulta = (str_contains($texto, '?')
                || preg_match('/\b(hay|tienen|tenemos|queda|quedan|disponible|disponibles|stock|existencia|cuanto|cuantos|cuantas)\b/', $norm))
            && ! preg_match('/\b(' . self::PREFIJOS . ')\b/', $norm);

        return $esConsulta ? $this->responderStock($resultados) : $this->agregarResultados($resultados, $motivo);
    }

    private function esComando(string $norm): bool
    {
        return (bool) preg_match('/^(ayuda|menu|cancelar|anular|vaciar|limpiar|mis solicitudes|empezar de nuevo)\b/', $norm);
    }

    private function hayProductos(array $resultados): bool
    {
        return collect($resultados)->contains(fn ($r) => $r['productos']->isNotEmpty());
    }

    // «2 guantes para la atención de Pérez» => ['2 guantes', 'la atención de Pérez']
    private function separarMotivo(string $texto): array
    {
        if (preg_match('/^(.*)\s+para\s+(.{3,})$/isu', $texto, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [$texto, null];
    }

    // ---------- Interpretar los insumos escritos ----------

    private function buscarItems(string $texto): array
    {
        $norm = $this->normalizar($texto);
        $norm = trim(preg_replace('/^((?:' . self::PREFIJOS . ')\b[\s,:]*)+/', '', $norm));

        $segmentos = preg_split('/\s*(?:,|;|\+|\by\b|\be\b|\bademas\b|\btambien\b)\s*/', $norm, -1, PREG_SPLIT_NO_EMPTY);
        $salida = [];

        foreach ($segmentos as $seg) {
            [$cantidad, $consulta] = $this->extraerCantidad($seg);
            $tokens = $this->tokens($consulta);

            if (! $tokens) {
                continue;
            }

            $salida[] = [
                'consulta' => $consulta,
                'cantidad' => $cantidad,
                'tokens' => $tokens,
                'productos' => $this->buscarProductos($tokens),
            ];
        }

        return $salida;
    }

    private function extraerCantidad(string $seg): array
    {
        if (preg_match('/\b(\d{1,3})\b/', $seg, $m)) {
            return [(int) $m[1], trim(preg_replace('/\b' . $m[1] . '\b/', ' ', $seg, 1))];
        }

        foreach (self::NUMEROS as $palabra => $valor) {
            if (preg_match('/\b' . $palabra . '\b/', $seg)) {
                return [$valor, trim(preg_replace('/\b' . $palabra . '\b/', ' ', $seg, 1))];
            }
        }

        return [null, trim($seg)];
    }

    private function tokens(string $consulta): array
    {
        $tokens = [];

        foreach (preg_split('/\s+/', trim($consulta), -1, PREG_SPLIT_NO_EMPTY) as $p) {
            if (in_array($p, self::RELLENO, true) || mb_strlen($p) < 3) {
                continue;
            }

            // «guantes» => «guante», para que coincida con singular y plural
            if (mb_strlen($p) > 4 && str_ends_with($p, 's')) {
                $p = mb_substr($p, 0, -1);
            }

            $tokens[] = $p;
        }

        return array_values(array_unique($tokens));
    }

    private function buscarProductos(array $tokens)
    {
        $q = $this->solicitudes->consultaDisponible();

        foreach ($tokens as $t) {
            $q->where(fn ($f) => $f->where('nombre', 'like', "%{$t}%")->orWhere('descripcion', 'like', "%{$t}%"));
        }

        return $q->orderBy('nombre')->limit(6)->get();
    }

    private function normalizar(string $t): string
    {
        $t = Str::lower(Str::ascii($t));
        $t = preg_replace('/[^a-z0-9\s,;+]/', ' ', $t);

        return trim(preg_replace('/\s+/', ' ', $t));
    }

    // ---------- Solicitud en preparación (se guarda en la sesión) ----------

    private function carritoSesion(): array
    {
        return session('chat.carrito', []);
    }

    private function guardarCarrito(array $c): void
    {
        session(['chat.carrito' => $c]);
    }

    private function carrito(): array
    {
        $c = $this->carritoSesion();
        $motivo = (string) session('chat.motivo', '');

        if (! $c) {
            return ['items' => [], 'motivo' => $motivo];
        }

        $productos = $this->solicitudes->consultaDisponible()->whereIn('id', array_keys($c))->get()->keyBy('id');
        $items = [];
        $limpio = [];

        foreach ($c as $id => $cantidad) {
            $p = $productos->get($id);

            if (! $p) {
                continue;
            }

            $disp = (int) ($p->disponible ?? 0);
            $cant = min((int) $cantidad, $disp);

            if ($cant < 1) {
                continue;
            }

            $limpio[$id] = $cant;
            $items[] = ['id' => $p->id, 'nombre' => $p->nombre, 'unidad' => $p->unidad_medida, 'cantidad' => $cant, 'disponible' => $disp];
        }

        $this->guardarCarrito($limpio);

        return ['items' => $items, 'motivo' => $motivo];
    }

    private function anadir($p, int $cantidad): array
    {
        $disp = (int) ($p->disponible ?? 0);

        if ($disp < 1) {
            return ["«{$p->nombre}»: sin stock disponible por ahora.", false];
        }

        $c = $this->carritoSesion();
        $actual = (int) ($c[$p->id] ?? 0);

        if ($actual >= $disp) {
            return ["«{$p->nombre}»: ya pediste todo lo disponible ({$disp}).", false];
        }

        $pedida = max(1, $cantidad);
        $nueva = min($actual + $pedida, $disp);
        $c[$p->id] = $nueva;
        $this->guardarCarrito($c);

        $linea = ($nueva - $actual) . ' × ' . $p->nombre . ($p->unidad_medida ? " ({$p->unidad_medida})" : '');

        if ($actual + $pedida > $disp) {
            $linea .= " — solo hay {$disp} disponibles";
        }

        return [$linea, true];
    }

    private function agregarPorId(int $id, int $cantidad): array
    {
        $p = $this->solicitudes->consultaDisponible()->find($id);

        if (! $p) {
            return [$this->msg('Ese insumo ya no está disponible en el catálogo.')];
        }

        [$linea, $ok] = $this->anadir($p, $cantidad);

        return $this->resumenAgregado([$linea], $ok);
    }

    private function agregarResultados(array $resultados, ?string $motivo): array
    {
        if ($motivo !== null) {
            session(['chat.motivo' => Str::limit($motivo, 500, '')]);
        }

        $lineas = [];
        $agrego = false;
        $otros = [];

        foreach ($resultados as $r) {
            $cantidad = $r['cantidad'] ?? 1;
            $productos = $r['productos'];
            $consulta = $this->normalizar($r['consulta']);
            $exacto = $productos->first(fn ($p) => $this->normalizar($p->nombre) === $consulta);

            if ($exacto || $productos->count() === 1) {
                [$linea, $ok] = $this->anadir($exacto ?? $productos->first(), $cantidad);
                $lineas[] = $linea;
                $agrego = $agrego || $ok;
            } elseif ($productos->count() > 1) {
                $botones = $productos->take(5)->map(fn ($p) => $this->btn(
                    $p->nombre . ' · ' . (int) ($p->disponible ?? 0) . ' disp.',
                    'agregar',
                    ['producto_id' => $p->id, 'cantidad' => $cantidad]
                ))->all();

                $otros[] = $this->msg("Encontré varios para «{$r['consulta']}». ¿Cuál necesitas?", [], $botones);
            } else {
                $otros[] = $this->noEncontrado($r);
            }
        }

        $mensajes = $lineas ? $this->resumenAgregado($lineas, $agrego) : [];

        return array_merge($mensajes, $otros);
    }

    private function resumenAgregado(array $lineas, bool $agregoAlgo): array
    {
        $botones = $agregoAlgo ? [$this->btn('Enviar solicitud', 'enviar'), $this->btn('Vaciar', 'vaciar')] : [];
        $mensajes = [$this->msg($agregoAlgo ? 'Agregué a tu solicitud:' : 'No pude agregar:', $lineas, $botones)];

        if ($agregoAlgo && ! session('chat.motivo')) {
            $mensajes[] = $this->msg('Cuando termines, dime para qué atención o paciente es (por ejemplo: «para la atención del paciente Pérez») y la envío a bodega.');
        }

        return $mensajes;
    }

    private function noEncontrado(array $r): array
    {
        $similares = $this->solicitudes->consultaDisponible()
            ->where(function ($q) use ($r) {
                foreach ($r['tokens'] as $t) {
                    $q->orWhere('nombre', 'like', "%{$t}%");
                }
            })
            ->orderBy('nombre')->limit(4)->get();

        if ($similares->isEmpty()) {
            return $this->msg("No encontré «{$r['consulta']}» en el catálogo.", [], [
                $this->btnUrl('Ver insumos', route('insumos.index', [], false)),
            ]);
        }

        $botones = $similares->map(fn ($p) => $this->btn(
            $p->nombre . ' · ' . (int) ($p->disponible ?? 0) . ' disp.',
            'agregar',
            ['producto_id' => $p->id, 'cantidad' => $r['cantidad'] ?? 1]
        ))->all();

        return $this->msg("No encontré exactamente «{$r['consulta']}». ¿Quisiste decir alguno de estos?", [], $botones);
    }

    private function responderStock(array $resultados): array
    {
        $lineas = [];
        $botones = [];
        $otros = [];

        foreach ($resultados as $r) {
            if ($r['productos']->isEmpty()) {
                $otros[] = $this->noEncontrado($r);
                continue;
            }

            foreach ($r['productos']->take(5) as $p) {
                $disp = (int) ($p->disponible ?? 0);
                $lineas[] = $p->nombre . ': ' . ($disp > 0 ? "{$disp} disponibles" : 'sin stock') . ($p->unidad_medida ? " ({$p->unidad_medida})" : '');

                if ($disp > 0 && count($botones) < 4) {
                    $botones[] = $this->btn('Pedir 1 · ' . Str::limit($p->nombre, 28), 'agregar', ['producto_id' => $p->id, 'cantidad' => 1]);
                }
            }
        }

        $salida = $lineas ? [$this->msg('Esto hay disponible:', $lineas, $botones)] : [];

        return array_merge($salida, $otros);
    }

    private function ajustar(int $id, int $delta): array
    {
        $c = $this->carritoSesion();

        if (! isset($c[$id])) {
            return [];
        }

        $p = $this->solicitudes->consultaDisponible()->find($id);
        $nueva = min(max($c[$id] + $delta, 0), (int) ($p->disponible ?? 0));

        if ($nueva < 1) {
            unset($c[$id]);
        } else {
            $c[$id] = $nueva;
        }

        $this->guardarCarrito($c);

        return [];
    }

    private function quitar(int $id): array
    {
        $c = $this->carritoSesion();
        unset($c[$id]);
        $this->guardarCarrito($c);

        return [];
    }

    private function quitarPorNombre(string $texto): array
    {
        $tokens = $this->tokens($texto);
        $c = $this->carritoSesion();

        if (! $tokens || ! $c) {
            return [$this->msg('No tienes nada que quitar de tu solicitud.')];
        }

        $coinciden = $this->solicitudes->consultaDisponible()->whereIn('id', array_keys($c))->get()
            ->filter(function ($p) use ($tokens) {
                $nombre = $this->normalizar($p->nombre);

                foreach ($tokens as $t) {
                    if (! str_contains($nombre, $t)) {
                        return false;
                    }
                }

                return true;
            });

        if ($coinciden->isEmpty()) {
            return [$this->msg("No encontré «{$texto}» en tu solicitud.")];
        }

        foreach ($coinciden as $p) {
            unset($c[$p->id]);
        }

        $this->guardarCarrito($c);

        return [$this->msg('Quité de tu solicitud: ' . $coinciden->pluck('nombre')->implode(', ') . '.')];
    }

    private function vaciar(): array
    {
        session()->forget(['chat.carrito', 'chat.motivo', 'chat.esperando_motivo']);

        return [$this->msg('Listo, vacié tu solicitud. Escríbeme lo que necesites cuando quieras.')];
    }

    private function fijarMotivo(string $texto): array
    {
        $motivo = Str::limit(trim($texto), 500, '');

        if (mb_strlen($motivo) < 3) {
            return [$this->msg('Cuéntame un poco más: ¿para qué atención o paciente lo necesitas?')];
        }

        session(['chat.motivo' => $motivo]);
        session()->forget('chat.esperando_motivo');

        if (! $this->carritoSesion()) {
            return [$this->msg('Anoté el motivo. Ahora dime qué insumos necesitas.')];
        }

        return [$this->msg('Anotado. Revisa tu solicitud y envíala cuando estés listo.', ["Motivo: {$motivo}"], [
            $this->btn('Enviar solicitud', 'enviar'),
            $this->btn('Vaciar', 'vaciar'),
        ])];
    }

    private function enviar(User $u, ?string $motivo): array
    {
        if ($motivo !== null && trim($motivo) !== '') {
            session(['chat.motivo' => Str::limit(trim($motivo), 500, '')]);
        }

        $c = $this->carritoSesion();

        if (! $c) {
            return [$this->msg('Tu solicitud está vacía. Escríbeme qué insumos necesitas.')];
        }

        $motivoFinal = trim((string) session('chat.motivo', ''));

        if (mb_strlen($motivoFinal) < 3) {
            session(['chat.esperando_motivo' => true]);

            return [$this->msg('Antes de enviar, dime: ¿para qué atención o paciente lo necesitas? Escríbelo y lo anoto.')];
        }

        try {
            $solicitud = $this->solicitudes->crear($u, $c, $motivoFinal, 'chat');
        } catch (ValidationException $e) {
            return [$this->msg('No pude enviar la solicitud: ' . $e->validator->errors()->first(), [], [$this->btn('Vaciar', 'vaciar')])];
        }

        session()->forget(['chat.carrito', 'chat.motivo', 'chat.esperando_motivo']);

        return [$this->msg(
            "Listo, envié la solicitud {$solicitud->codigo} a bodega. Te avisaré en la campana cuando la atiendan.",
            [],
            [$this->btn('Mis solicitudes', 'mis_solicitudes'), $this->btnUrl('Ver detalle', route('solicitudes.show', $solicitud, false))]
        )];
    }

    private function misSolicitudes(User $u): array
    {
        $ultimas = Solicitud::where('user_id', $u->id)->with('items')->latest()->limit(5)->get();

        if ($ultimas->isEmpty()) {
            return [$this->msg('Aún no has hecho solicitudes.')];
        }

        $lineas = $ultimas->map(fn ($s) => $s->codigo . ' · ' . Solicitud::ESTADOS[$s->estado]['texto']
            . ' · ' . $s->items->count() . ($s->items->count() === 1 ? ' insumo' : ' insumos') . ' · ' . $s->created_at->format('d-m H:i'))->all();

        $botones = $ultimas->where('estado', 'pendiente')->take(3)
            ->map(fn ($s) => $this->btn("Cancelar {$s->codigo}", 'cancelar_solicitud', ['id' => $s->id]))
            ->values()->all();

        $botones[] = $this->btnUrl('Ver todas', route('solicitudes.index', [], false));

        return [$this->msg('Tus últimas solicitudes:', $lineas, $botones)];
    }

    private function cancelarSolicitud(User $u, int $id, bool $confirmado): array
    {
        $s = Solicitud::where('user_id', $u->id)->find($id);

        if (! $s) {
            return [$this->msg('No encontré esa solicitud entre las tuyas.')];
        }

        if (! $s->estaPendiente()) {
            return [$this->msg("{$s->codigo} ya está " . Str::lower(Solicitud::ESTADOS[$s->estado]['texto']) . ' y no se puede cancelar.')];
        }

        if (! $confirmado) {
            return [$this->msg("¿Cancelo la solicitud {$s->codigo}?", [], [
                $this->btn('Sí, cancelar', 'cancelar_solicitud', ['id' => $s->id, 'confirmado' => true]),
                $this->btn('No', 'nada'),
            ])];
        }

        try {
            $this->solicitudes->cancelar($s, $u);
        } catch (ValidationException $e) {
            return [$this->msg($e->validator->errors()->first())];
        }

        return [$this->msg("Listo, cancelé {$s->codigo}.")];
    }

    // ---------- Mensajes fijos ----------

    private function bienvenida(User $u): array
    {
        $nombre = Str::of($u->name)->before(' ');
        $enPreparacion = count($this->carritoSesion());
        $extra = $enPreparacion
            ? " Tienes {$enPreparacion} " . ($enPreparacion === 1 ? 'insumo' : 'insumos') . ' en tu solicitud sin enviar.'
            : '';

        return $this->msg(
            "Hola {$nombre}, soy el asistente de insumos. Escríbeme lo que necesitas y lo preparo para bodega.{$extra}",
            [
                'Ejemplo: «2 cajas de guantes y 1 resina para la atención del paciente Pérez»',
                'También puedes preguntar: «¿hay anestesia?»',
            ],
            $this->menu()
        );
    }

    private function ayuda(): array
    {
        return $this->msg('Esto puedo hacer por ti:', [
            'Pedir insumos: «necesito 2 cajas de guantes y 1 resina» (sepáralos con coma o «y»)',
            'Indicar el motivo: «para la atención del paciente Pérez»',
            'Consultar stock: «¿hay anestesia?»',
            'Enviar: «enviar» o el botón de tu solicitud',
            'Ver tus pedidos: «mis solicitudes»',
            'Quitar algo: «quitar guantes» · Empezar de nuevo: «vaciar»',
        ], $this->menu());
    }

    private function menu(): array
    {
        return [
            $this->btn('Mis solicitudes', 'mis_solicitudes'),
            $this->btnUrl('Ver insumos', route('insumos.index', [], false)),
            $this->btn('Ayuda', 'ayuda'),
        ];
    }

    private function msg(string $texto, array $lineas = [], array $botones = []): array
    {
        return array_filter(['texto' => $texto, 'lineas' => $lineas, 'botones' => $botones]);
    }

    private function btn(string $texto, string $accion, array $datos = []): array
    {
        return ['texto' => $texto, 'accion' => $accion, 'datos' => $datos];
    }

    private function btnUrl(string $texto, string $url): array
    {
        return ['texto' => $texto, 'url' => $url];
    }
}