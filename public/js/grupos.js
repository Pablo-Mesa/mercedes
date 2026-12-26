/**
 * public/js/grupos.js
 * - En grupos/index: actualiza en vivo el listado de empresas al cambiar el Punto de Control.
 * - En grupos/form (creación): actualiza en vivo el Punto de Control bloqueado.
 * - En grupos/tarifas: avisa y vuelve a /grupos si el usuario cambia a otro Punto de Control.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('tablaGruposBody');
    const inputDisplay = document.getElementById('punto_control_display');
    const inputHidden = document.getElementById('id_punto_control_hidden');
    const panelTarifasAnclado = document.querySelector('[data-grupo-punto-id]');

    if (!tbody && !inputDisplay && !panelTarifasAnclado) return;

    const basePath = window.APP_BASE_PATH || '';
    const esc = window.escapeHtml || ((v) => String(v ?? ''));
    const showToast = window.showToast || (() => {});

    document.addEventListener('solver:contexto-cambiado', async (e) => {
        const nuevoPuntoId = Number(e.detail?.puntoControlId || 0);

        // 1. Caso vista anclada a una empresa (grupos/tarifas) -> volver a /grupos
        if (panelTarifasAnclado) {
            const puntoDelGrupo = Number(panelTarifasAnclado.dataset.grupoPuntoId || 0);
            if (puntoDelGrupo > 0 && nuevoPuntoId !== puntoDelGrupo) {
                showToast('Cambiaste de Punto de Control. Volviendo a Empresas...', 'warning');
                setTimeout(() => {
                    window.location.href = `${basePath}/grupos`;
                }, 800);
            }
            return;
        }

        // 2. Caso formulario de creación (grupos/form) -> actualizar campo bloqueado al instante
        const esCreacion = !document.querySelector('input[name="id"]');
        if (inputDisplay && inputHidden && esCreacion && e.detail) {
            inputDisplay.value = e.detail.puntoTitulo || '';
            inputHidden.value = String(e.detail.puntoControlId || '');
        }

        // 3. Caso listado (grupos/index) -> recargar filas vía fetch
        if (!tbody || typeof window.solverFetch !== 'function') return;

        try {
            const data = await window.solverFetch('/grupos/listar');
            const grupos = Array.isArray(data.grupos) ? data.grupos : [];

            if (grupos.length === 0) {
                tbody.innerHTML =
                    '<tr><td colspan="7" style="text-align: center; padding: 20px;">No hay empresas registradas en este punto de control.</td></tr>';
                return;
            }

            tbody.innerHTML = grupos.map((g) => {
                const id = parseInt(g.id_grupo, 10) || 0;
                const iconoArchivo = g.icono ? esc(g.icono) : 'default.png';
                const iconoHtml = `<img src="${esc(basePath)}/public/uploads/grupos/${iconoArchivo}" alt="Icono" class="avatar-sm">`;
                const estadoHtml = Number(g.activo) === 1
                    ? '<span class="badge badge-success">Activo</span>'
                    : '<span class="badge badge-danger">Inactivo</span>';

                return `
                    <tr>
                        <td>${id}</td>
                        <td>${esc(g.punto_titulo || 'Sin asignar')}</td>
                        <td><strong>${esc(g.nombre)}</strong></td>
                        <td>${iconoHtml}</td>
                        <td>${esc(g.descripcion || '-')}</td>
                        <td>${estadoHtml}</td>
                        <td class="actions-cell">
                            <a href="${esc(basePath)}/grupos/editar?id=${id}" class="btn btn-small">Editar</a>
                            <a href="${esc(basePath)}/grupos/asignar_tarifas?id=${id}" class="btn btn-small">Tarifas</a>
                            <a href="${esc(basePath)}/turnos?id=${id}" class="btn btn-small mt-1">Gestionar Turnos</a>
                        </td>
                    </tr>`;
            }).join('');
        } catch (err) {
            console.error('Error actualizando tabla de empresas:', err);
        }
    });
});
