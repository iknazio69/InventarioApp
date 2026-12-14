document.addEventListener('submit', function (e) {
    const form = e.target;

    // Si otra validación (confirm, fetch del chat) ya canceló el envío, no hacer nada
    if (e.defaultPrevented || form.method.toLowerCase() === 'get' || 'permitirReenvio' in form.dataset) {
        return;
    }

    // Segundo envío mientras el primero está en curso
    if (form.dataset.enviando === '1') {
        e.preventDefault();
        return;
    }

    form.dataset.enviando = '1';

    // setTimeout para que el navegador lea primero los valores de los botones
    setTimeout(function () {
        form.querySelectorAll('button[type=submit], button:not([type]), input[type=submit]').forEach(function (b) {
            b.disabled = true;
            if (b.tagName === 'BUTTON' && !b.dataset.original) {
                b.dataset.original = b.innerHTML;
                b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Enviando...';
            }
        });
    }, 0);
});

// Al volver con el botón "Atrás" el navegador restaura la página bloqueada
window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('form[data-enviando]').forEach(function (form) {
        delete form.dataset.enviando;
        form.querySelectorAll('button[disabled]').forEach(function (b) {
            b.disabled = false;
            if (b.dataset.original) { b.innerHTML = b.dataset.original; delete b.dataset.original; }
        });
    });
});