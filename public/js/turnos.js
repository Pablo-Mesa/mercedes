/**
 * public/js/turnos.js
 * - En /turnos (general): actualiza en vivo los paneles de empresas y turnos al cambiar el Punto de Control.
 * - En /turnos?id=X, /turnos/create y /turnos/edit: avisa y vuelve a /grupos si el usuario cambia a otro Punto de Control.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const generalContainer = document.getElementById('turnosGeneralContainer');
    const panelAnclado = document.querySelector('[data-grupo-punto-id]');

    if (!generalContainer && !panelAnclado) return;

    const basePath = window.APP_BASE_PATH || '';
    const esc = window.escapeHtml || ((v) => String(v ?? ''));
    const showToast = window.showToast || (() => {});

    document.addEventListener('solver:contexto-cambiado', async (e) => {
        const nuevoPuntoId = Number(e.detail?.puntoControlId || 0);

        // 1. Vistas ancladas a una empresa (turnos/index o turnos/form) -> volver a /grupos
        if (panelAnclado) {
            const puntoDelGrupo = Number(panelAnclado.dataset.grupoPuntoId || 0);
            if (puntoDelGrupo > 0 && nuevoPuntoId !== puntoDelGrupo) {
                showToast('Cambiaste de Punto de Control. Volviendo a Empresas...', 'warning');
                setTimeout(() => {
                    window.location.href = `${basePath}/grupos`;
                }, 800);
            }
            return;
        }

        // 2. Vista general (/turnos) -> actualizar paneles en vivo sin recargar
        if (!generalContainer) return;

        try {
            const res = await fetch(`${basePath}/turnos/listar`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            });
            const data = await res.json();
            const grupos = Array.isArray(data.grupos) ? data.grupos : [];

            if (grupos.length === 0) {
                generalContainer.innerHTML =
                    '<div class="alert alert-info">No hay empresas registradas en este Punto de Control.</div>';
                return;
            }

            generalContainer.innerHTML = grupos.map((g) => {
                const iconoGrupoHtml = g.icono
                    ? `<img src="${esc(basePath)}/public/uploads/grupos/${esc(g.icono)}" alt="Icono grupo" class="avatar-sm mr-2">`
                    : '';
                const badgeGrupoHtml = Number(g.activo) === 1
                    ? '<span class="badge badge-success">Activo</span>'
                    : '<span class="badge badge-danger">Inactivo</span>';

                const turnos = Array.isArray(g.turnos) ? g.turnos : [];
                let contenidoTurnosHtml = '';

                if (turnos.length > 0) {
                    const filasHtml = turnos.map((t) => {
                        const iconoTurnoHtml = t.url_icono
                            ? `<img src="${esc(t.url_icono)}" alt="Icono turno" class="avatar-sm">`
                            : '';
                        const badgeTurnoHtml = Number(t.is_active ?? 1) === 1
                            ? '<span class="badge badge-success">Activo</span>'
                            : '<span class="badge badge-danger">Inactivo</span>';

                        return `
                            <tr>
                                <td>${esc(t.turno)}</td>
                                <td>${esc(t.hora_inicio)}</td>
                                <td>${esc(t.hora_fin)}</td>
                                <td>${iconoTurnoHtml}</td>
                                <td>${badgeTurnoHtml}</td>
                            </tr>`;
                    }).join('');

                    contenidoTurnosHtml = `
                        <div class="panel table-panel" tabindex="0" role="region" aria-label="Tabla de turnos del grupo">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Turno</th>
                                        <th>Hora Inicio</th>
                                        <th>Hora Fin</th>
                                        <th>Icono</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>${filasHtml}</tbody>
                            </table>
                        </div>`;
                } else {
                    contenidoTurnosHtml =
                        '<div class="alert alert-info">Este grupo no tiene turnos registrados.</div>';
                }

                return `
                    <div class="panel mb-1">
                        <div class="panel-header d-flex align-bottom" style="justify-content: space-between; align-items: center;">
                            <div class="d-flex align-bottom" style="align-items: center;">
                                ${iconoGrupoHtml}
                                <h3 style="margin: 0;">${esc(g.nombre)}</h3>
                            </div>
                            <div>${badgeGrupoHtml}</div>
                        </div>
                        ${contenidoTurnosHtml}
                    </div>`;
            }).join('');
        } catch (err) {
            console.error('Error actualizando vista general de turnos:', err);
        }
    });
});
