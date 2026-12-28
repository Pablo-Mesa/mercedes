// public/js/dashboard-sse.js
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('sse-dashboard-root');
    if (!root) return;

    const basePath = window.APP_BASE_PATH || '';
    const ahora = new Date();
    const anioActual = ahora.getFullYear();
    const mesActual = ahora.getMonth() + 1;

    const anioVista = parseInt(root.dataset.anio || String(anioActual), 10);
    const mesVista = parseInt(root.dataset.mes || String(mesActual), 10);

    // 1. Reactividad ante cambios de Ejercicio (Año) o Punto de Control en el topbar
    document.addEventListener('solver:contexto-cambiado', (event) => {
        const nuevoAnio = parseInt(event.detail?.anio || String(anioVista), 10);
        let mesDestino = mesVista;

        if (nuevoAnio === anioActual && mesDestino > mesActual) {
            mesDestino = mesActual;
        }

        const nextParams = new URLSearchParams({
            mes: String(mesDestino)
        });

        window.location.href = `${basePath}/dashboard?${nextParams.toString()}`;
    });

    // 2. Solo conectar SSE si se está viendo el año y mes reales actuales
    if (anioVista !== anioActual || mesVista !== mesActual) return;

    if (typeof NotificadorAudio !== 'undefined') {
        NotificadorAudio.inicializar('alerta-audio-bloqueado');
    }

    const params = new URLSearchParams({
        mes: String(mesVista),
        ultimo_id: root.dataset.ultimoId || '0'
    });

    if (root.dataset.grupoId) {
        params.append('grupo_id', root.dataset.grupoId);
    }

    const eventSource = new EventSource(`${root.dataset.streamUrl}?${params.toString()}`);

    eventSource.addEventListener('actualizar_dashboard', () => {
        if (typeof NotificadorAudio !== 'undefined') {
            NotificadorAudio.bip();
        }
        setTimeout(() => {
            window.location.reload();
        }, 450);
    });

    window.addEventListener('beforeunload', () => eventSource.close());
});
