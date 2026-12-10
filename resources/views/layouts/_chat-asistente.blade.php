<style>
    #dsChatBoton {
        position: fixed; right: 20px; bottom: 20px; z-index: 1040;
        width: 56px; height: 56px; border-radius: 50%; border: 0; color: #fff; font-size: 1.5rem;
        background: linear-gradient(135deg, #3B82F6, #14B8A6);
        box-shadow: 0 6px 20px rgba(15, 23, 42, .25);
    }
    #dsChat {
        position: fixed; right: 20px; bottom: 90px; z-index: 1040;
        width: min(380px, calc(100vw - 24px)); height: min(600px, calc(100vh - 110px));
        display: none; flex-direction: column; background: #fff; border-radius: 16px; overflow: hidden;
        box-shadow: 0 12px 40px rgba(15, 23, 42, .28);
    }
    #dsChat.abierto { display: flex; }
    .ds-chat-cab { background: linear-gradient(135deg, #3B82F6, #14B8A6); }
    .ds-burbuja { max-width: 88%; padding: .5rem .75rem; border-radius: 14px; font-size: .85rem; word-break: break-word; }
    .ds-bot { background: #fff; border: 1px solid #E2E8F0; color: #1E293B; border-bottom-left-radius: 4px; }
    .ds-yo { background: #3B82F6; color: #fff; border-bottom-right-radius: 4px; }
    @media (max-width: 575.98px) {
        #dsChat { right: 8px; left: 8px; width: auto; }
    }
</style>

<button type="button" id="dsChatBoton" aria-label="Abrir asistente de insumos">
    <i class="bi bi-chat-left-text"></i>
</button>

<div id="dsChat" role="dialog" aria-label="Asistente de insumos">
    <div class="ds-chat-cab d-flex align-items-center gap-2 px-3 py-2 text-white">
        <i class="bi bi-chat-left-text fs-5"></i>
        <div class="flex-grow-1">
            <div class="fw-semibold small">Asistente de insumos</div>
            <div style="font-size:.7rem;opacity:.85;">Pide lo que necesitas a bodega</div>
        </div>
        <button type="button" id="dsChatCerrar" class="btn-close btn-close-white" aria-label="Cerrar"></button>
    </div>

    <div id="dsChatMensajes" class="flex-grow-1 p-3" style="overflow-y:auto;background:#F8FAFC;"></div>

    <div id="dsChatCarrito" class="border-top px-3 py-2 d-none" style="background:#fff;max-height:210px;overflow-y:auto;"></div>

    <form id="dsChatForm" class="d-flex gap-2 p-2 border-top" autocomplete="off">
        <input id="dsChatEntrada" type="text" class="form-control" placeholder="Escribe lo que necesitas..." maxlength="300">
        <button type="submit" class="btn btn-ds-primary text-white" aria-label="Enviar"><i class="bi bi-send"></i></button>
    </form>
</div>

<script>
    (function () {
        const boton = document.getElementById('dsChatBoton');
        const ventana = document.getElementById('dsChat');
        const cerrar = document.getElementById('dsChatCerrar');
        const zona = document.getElementById('dsChatMensajes');
        const carritoEl = document.getElementById('dsChatCarrito');
        const form = document.getElementById('dsChatForm');
        const entrada = document.getElementById('dsChatEntrada');

        const url = @json(route('chat.mensaje', [], false));
        const meta = document.querySelector('meta[name="csrf-token"]');
        const csrf = meta ? meta.content : '';
        const CLAVE = 'ds_chat_historial_{{ auth()->id() }}';

        let historial = [];
        try { historial = JSON.parse(sessionStorage.getItem(CLAVE) || '[]'); } catch (e) { historial = []; }

        let iniciado = false;
        let ocupado = false;

        // Todo el texto se inserta con textContent: nunca como HTML
        function el(tag, clase, texto) {
            const e = document.createElement(tag);
            if (clase) e.className = clase;
            if (texto !== undefined && texto !== null) e.textContent = texto;
            return e;
        }

        function guardar() {
            try { sessionStorage.setItem(CLAVE, JSON.stringify(historial.slice(-40))); } catch (e) {}
        }

        function abajo() { zona.scrollTop = zona.scrollHeight; }

        function pintarMensaje(m) {
            const fila = el('div', 'd-flex mb-2 ' + (m.de === 'yo' ? 'justify-content-end' : 'justify-content-start'));
            const burbuja = el('div', 'ds-burbuja ' + (m.de === 'yo' ? 'ds-yo' : 'ds-bot'));
            burbuja.appendChild(el('div', '', m.texto));

            if (m.lineas && m.lineas.length) {
                const ul = el('ul', 'small mb-0 mt-1 ps-3');
                m.lineas.forEach(function (l) { ul.appendChild(el('li', '', l)); });
                burbuja.appendChild(ul);
            }

            if (m.botones && m.botones.length) {
                const caja = el('div', 'd-flex flex-wrap gap-1 mt-2');

                m.botones.forEach(function (b) {
                    if (b.url) {
                        const a = el('a', 'btn btn-sm btn-outline-primary', b.texto);
                        a.href = b.url;
                        caja.appendChild(a);
                    } else {
                        const x = el('button', 'btn btn-sm btn-outline-primary', b.texto);
                        x.type = 'button';
                        x.addEventListener('click', function () { llamar({ accion: b.accion, datos: b.datos || {} }); });
                        caja.appendChild(x);
                    }
                });

                burbuja.appendChild(caja);
            }

            fila.appendChild(burbuja);
            zona.appendChild(fila);
        }

        function pintarCarrito(c) {
            const previo = document.getElementById('dsChatMotivo');
            const motivoPrevio = previo ? previo.value : '';

            carritoEl.replaceChildren();

            if (!c || !c.items || !c.items.length) {
                carritoEl.classList.add('d-none');
                return;
            }

            carritoEl.classList.remove('d-none');
            carritoEl.appendChild(el('div', 'small fw-semibold mb-1', 'Tu solicitud (' + c.items.length + ')'));

            c.items.forEach(function (it) {
                const f = el('div', 'd-flex align-items-center gap-1 mb-1');
                f.appendChild(el('div', 'flex-grow-1 small text-truncate', it.nombre));

                const menos = el('button', 'btn btn-sm btn-outline-secondary py-0 px-2', '−');
                const cant = el('span', 'small fw-semibold px-1', String(it.cantidad));
                const mas = el('button', 'btn btn-sm btn-outline-secondary py-0 px-2', '+');
                const quitar = el('button', 'btn btn-sm btn-outline-danger py-0 px-2', '✕');

                [menos, mas, quitar].forEach(function (b) { b.type = 'button'; });
                mas.disabled = it.cantidad >= it.disponible;

                menos.addEventListener('click', function () { llamar({ accion: 'menos', datos: { producto_id: it.id } }); });
                mas.addEventListener('click', function () { llamar({ accion: 'mas', datos: { producto_id: it.id } }); });
                quitar.addEventListener('click', function () { llamar({ accion: 'quitar', datos: { producto_id: it.id } }); });

                f.append(menos, cant, mas, quitar);
                carritoEl.appendChild(f);
            });

            const motivo = el('input', 'form-control form-control-sm mt-2');
            motivo.id = 'dsChatMotivo';
            motivo.maxLength = 500;
            motivo.placeholder = 'Para qué atención o paciente (obligatorio)';
            motivo.value = motivoPrevio || c.motivo || '';
            carritoEl.appendChild(motivo);

            const enviar = el('button', 'btn btn-sm btn-ds-primary text-white w-100 mt-2', 'Enviar solicitud a bodega');
            enviar.type = 'button';
            enviar.addEventListener('click', function () { llamar({ accion: 'enviar', datos: { motivo: motivo.value } }); });
            carritoEl.appendChild(enviar);
        }

        function agregarBot(texto) {
            const m = { de: 'bot', texto: texto };
            historial.push(m);
            pintarMensaje(m);
        }

        async function llamar(payload, etiqueta) {
            if (ocupado) return;
            ocupado = true;

            if (etiqueta) {
                const m = { de: 'yo', texto: etiqueta };
                historial.push(m);
                pintarMensaje(m);
            }

            const escribiendo = el('div', 'small text-muted mb-2', 'Escribiendo…');
            zona.appendChild(escribiendo);
            abajo();

            try {
                const r = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                escribiendo.remove();

                if (!r.ok) {
                    agregarBot(r.status === 419 ? 'Tu sesión expiró. Recarga la página.'
                        : (r.status === 403 ? 'No tienes permiso para usar el asistente.'
                        : (r.status === 429 ? 'Vas muy rápido. Espera unos segundos.'
                        : 'Hubo un problema. Inténtalo de nuevo.')));
                    return;
                }

                const data = await r.json();

                (data.mensajes || []).forEach(function (m) {
                    const x = Object.assign({ de: 'bot' }, m);
                    historial.push(x);
                    pintarMensaje(x);
                });

                pintarCarrito(data.carrito);
            } catch (e) {
                escribiendo.remove();
                agregarBot('No pude conectarme. Revisa tu conexión.');
            } finally {
                ocupado = false;
                guardar();
                abajo();
            }
        }

        function abrir() {
            ventana.classList.add('abierto');
            entrada.focus();

            if (!iniciado) {
                iniciado = true;
                historial.forEach(pintarMensaje);
                abajo();
                llamar(historial.length ? { accion: 'carrito' } : { accion: 'inicio' });
            }
        }

        boton.addEventListener('click', function () {
            if (ventana.classList.contains('abierto')) ventana.classList.remove('abierto'); else abrir();
        });

        cerrar.addEventListener('click', function () { ventana.classList.remove('abierto'); });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const t = entrada.value.trim();
            if (!t) return;
            entrada.value = '';
            llamar({ texto: t }, t);
        });
    })();
</script>