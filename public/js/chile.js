(function () {
    function limpiarRut(v) { return v.replace(/[^0-9kK]/g, '').toUpperCase(); }

    function dvRut(cuerpo) {
        let suma = 0, factor = 2;
        for (let i = cuerpo.length - 1; i >= 0; i--) {
            suma += parseInt(cuerpo[i], 10) * factor;
            factor = factor === 7 ? 2 : factor + 1;
        }
        const r = 11 - (suma % 11);
        return r === 11 ? '0' : (r === 10 ? 'K' : String(r));
    }

    function rutValido(v) {
        const l = limpiarRut(v);
        if (!/^[1-9]\d{6,7}[0-9K]$/.test(l)) return false;
        return dvRut(l.slice(0, -1)) === l.slice(-1);
    }

    function formatearRut(v) {
        const l = limpiarRut(v);
        return l.slice(0, -1).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + l.slice(-1);
    }

    function telefonoNacional(v) {
        let d = v.replace(/\D/g, '');
        if (d.startsWith('0056')) d = d.slice(4);
        else if (d.startsWith('56') && d.length === 11) d = d.slice(2);
        return /^[2-9]\d{8}$/.test(d) ? d : null;
    }

    function formatearTelefono(v) {
        const n = telefonoNacional(v);
        if (!n) return v;
        if (n[0] === '9' || n[0] === '2') return '+56 ' + n[0] + ' ' + n.slice(1, 5) + ' ' + n.slice(5);
        return '+56 ' + n.slice(0, 2) + ' ' + n.slice(2, 5) + ' ' + n.slice(5);
    }

    function validar(input) {
        const tipo = input.dataset.formato;
        const valor = input.value.trim();
        let mensaje = '';

        if (valor !== '') {
            if (tipo === 'rut' && !rutValido(valor)) {
                mensaje = 'RUT no válido. Ejemplo: 12.345.678-5';
            }
            if (tipo === 'telefono' && !telefonoNacional(valor)) {
                mensaje = 'Teléfono no válido. Debe tener 9 dígitos, ej.: +56 9 1234 5678';
            }
            if (tipo === 'correo' && valor !== valor.toLowerCase()) {
                mensaje = 'El correo debe escribirse en minúsculas.';
            }
        }

        input.setCustomValidity(mensaje);
    }

    document.addEventListener('input', function (e) {
        if (e.target.dataset && e.target.dataset.formato) validar(e.target);
    });

    // Al salir del campo se ordena el formato
    document.addEventListener('focusout', function (e) {
        const el = e.target;
        if (!el.dataset || !el.dataset.formato) return;

        if (el.dataset.formato === 'rut' && rutValido(el.value)) el.value = formatearRut(el.value);
        if (el.dataset.formato === 'telefono' && telefonoNacional(el.value)) el.value = formatearTelefono(el.value);

        validar(el);
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-formato]').forEach(validar);
    });
})();