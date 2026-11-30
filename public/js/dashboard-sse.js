// public/js/dashboard-sse.js
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('sse-dashboard-root');
    if (!root) return;

    const mesVista = parseInt(root.dataset.mes || '0', 10);
    const mesActual = new Date().getMonth() + 1;

    // Solo conectar SSE si se está viendo el mes actual
    if (mesVista !== mesActual) return;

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
