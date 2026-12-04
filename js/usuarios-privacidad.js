// Ocultar lo ya mostrado al vencer el permiso y al abandonar la página.
(() => {
    const content = document.querySelector('[data-usuarios-privados]');
    if (!content) return;
    const remaining = Number(content.dataset.segundos);
    const deadline = Date.now() + remaining * 1000;
    const lock = () => {
        content.hidden = true;
        window.location.replace('/softwarekush/pages/usuarios.php');
    };
    if (!Number.isFinite(remaining) || remaining <= 0) { lock(); return; }
    window.setTimeout(lock, remaining * 1000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && Date.now() >= deadline) lock();
    });
    // Evitar que el botón Atrás restaure una copia visible de datos privados.
    window.addEventListener('pagehide', () => { content.hidden = true; });
    window.addEventListener('pageshow', event => {
        if (event.persisted || Date.now() >= deadline) lock();
    });
})();
