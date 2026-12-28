// public/js/resumen_semanal.js
(function () {
    const basePath = window.APP_BASE_PATH || '';
    const root = document.getElementById('resumen-semanal-root');

    const esc = (valor) => {
        if (typeof window.escapeHtml === 'function') {
            return window.escapeHtml(valor ?? '');
        }
        const div = document.createElement('div');
        div.textContent = valor ?? '';
        return div.innerHTML;
    };

    // 1. Reactividad ante cambios de Ejercicio (Año) o Punto de Control en el topbar
    if (root) {
        const vistaActual = root.dataset.vista || 'empresas';
        const anioTopbarInicial = Number(root.dataset.anioActivo || 0);
        const semanaActual = root.dataset.semanaActual || '';

        document.addEventListener('solver:contexto-cambiado', (event) => {
            const nuevoAnio = Number(event.detail?.anio || 0);
            const rutaDestino = vistaActual === 'riders'
                ? `${basePath}/resumen-semanal/riders`
                : `${basePath}/resumen-semanal/empresas`;

            // Si cambió el Ejercicio (Año) respecto al año que tenía el topbar, dejar que el servidor resuelva W01 o semana actual
            if (nuevoAnio > 0 && anioTopbarInicial > 0 && nuevoAnio !== anioTopbarInicial) {
                window.location.href = rutaDestino;
                return;
            }

            // Si solo cambió el Punto de Control, conservar la misma semana (incluso semanas puente) y limpiar empresa
            const nextParams = new URLSearchParams();
            if (semanaActual) {
                nextParams.set('semana', semanaActual);
            }

            const qs = nextParams.toString();
            window.location.href = qs ? `${rutaDestino}?${qs}` : rutaDestino;
        });
    }


    // 2. Modal de 2 niveles (solo presente en views/resumen_semanal/riders.php)
    const modal = document.getElementById('modalDetalleDiarioRider');
    const btnCerrar = document.getElementById('cerrarModalDetalleDiario');
    const btnVolver = document.getElementById('btnVolverResumenDias');
    const titulo = document.getElementById('modalDetalleTitulo');
    const subtitulo = document.getElementById('modalDetalleSubtitulo');

    const vistaNivel1 = document.getElementById('vistaNivel1Dias');
    const tbody = document.getElementById('modalDetalleBody');
    const tfoot = document.getElementById('modalDetalleFoot');

    const vistaNivel2 = document.getElementById('vistaNivel2Servicios');
    const tbodyServicios = document.getElementById('modalServiciosDiaBody');
    const tfootServicios = document.getElementById('modalServiciosDiaFoot');

    if (!modal || !btnCerrar || !tbody || !tfoot) return;

    const rangoSemana = modal.getAttribute('data-rango-semana') || '';
    const formatoGs = (valor) => 'Gs. ' + Math.round(Number(valor || 0)).toLocaleString('es-PY');

    let contextoActual = null;

    const mostrarNivel1 = () => {
        if (!contextoActual) return;
        vistaNivel2.classList.add('hidden');
        vistaNivel1.classList.remove('hidden');
        btnVolver.classList.add('hidden');

        titulo.textContent = '📅 ' + contextoActual.rider;
        subtitulo.innerHTML = 'Empresa: <strong>' + esc(contextoActual.empresa) + '</strong>'
            + (rangoSemana ? ' &bull; Semana ' + esc(rangoSemana) : '');
    };

    const cargarNivel2Dia = async (diaObj) => {
        if (!contextoActual || !diaObj.fecha_iso) return;

        vistaNivel1.classList.add('hidden');
        vistaNivel2.classList.remove('hidden');
        btnVolver.classList.remove('hidden');

        titulo.textContent = '📋 ' + contextoActual.rider + ' — ' + diaObj.dia + ' ' + diaObj.fecha;
        subtitulo.innerHTML = 'Empresa: <strong>' + esc(contextoActual.empresa) + '</strong> &bull; Listado de servicios del día';

        tbodyServicios.innerHTML = '<tr><td colspan="8" class="rs-text-center" style="padding:20px;">Cargando servicios del día...</td></tr>';
        tfootServicios.innerHTML = '';

        try {
            const params = new URLSearchParams({
                rider_id: String(contextoActual.rider_id),
                fecha: diaObj.fecha_iso
            });
            if (Number(contextoActual.grupo_id) > 0) {
                params.set('grupo_id', String(contextoActual.grupo_id));
            }

            const resp = await fetch(basePath + '/resumen-semanal/detalle-dia?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const json = await resp.json();

            if (!resp.ok || !json.ok) {
                throw new Error(json.message || 'No se pudo obtener el detalle.');
            }

            if (!json.servicios.length) {
                tbodyServicios.innerHTML = '<tr><td colspan="8" class="empty-state">No hay servicios registrados en esta fecha.</td></tr>';
                return;
            }

            tbodyServicios.innerHTML = json.servicios.map((s, idx) => {
                const iconoAccion = s.accion_codigo === 'efectivo' ? '💵' : (s.accion_codigo === 'pos' ? '💳' : '📦');
                const badgeRend = Number(s.rendicion) === 1
                    ? '<span class="badge badge-success">✅ Rendido</span>'
                    : '<span class="badge badge-danger">⚠️ Pendiente</span>';

                return '<tr>'
                    + '<td class="rs-text-center">' + (idx + 1) + '</td>'
                    + '<td class="rs-text-center"><strong>' + esc(s.hora) + '</strong></td>'
                    + '<td class="rs-text-left"><strong>' + esc(s.grupo_nombre) + '</strong><br><small class="text-muted">' + esc(s.turno_nombre) + '</small></td>'
                    + '<td class="rs-text-center">' + iconoAccion + ' ' + esc(s.accion_nombre) + '</td>'
                    + '<td class="rs-text-right">' + formatoGs(s.total_factura) + '</td>'
                    + '<td class="rs-text-center">' + badgeRend + '</td>'
                    + '<td class="rs-text-right">' + formatoGs(s.bruto) + '</td>'
                    + '<td class="rs-text-right rs-monto-ok">' + formatoGs(s.neto) + '</td>'
                    + '</tr>';
            }).join('');

            tfootServicios.innerHTML = '<tr>'
                + '<td colspan="4" class="rs-text-left">TOTAL DEL DÍA (' + Number(json.totales.cantidad || 0) + ' servicios)</td>'
                + '<td class="rs-text-right">' + formatoGs(json.totales.factura) + '</td>'
                + '<td></td>'
                + '<td class="rs-text-right">' + formatoGs(json.totales.bruto) + '</td>'
                + '<td class="rs-text-right rs-monto-ok">' + formatoGs(json.totales.neto) + '</td>'
                + '</tr>';
        } catch (err) {
            tbodyServicios.innerHTML = '<tr><td colspan="8" class="rs-text-center rs-monto-desc" style="padding:20px;">Error al cargar los servicios del día.</td></tr>';
        }
    };

    document.querySelectorAll('.js-btn-detalle-diario').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.getAttribute('data-detalle');
            if (!raw) return;

            contextoActual = JSON.parse(raw);
            mostrarNivel1();

            tbody.innerHTML = contextoActual.dias.map((d, idx) => {
                const cant = Number(d.servicios);
                const rowStyle = cant === 0 ? 'style="opacity: 0.55;"' : '';
                const btnVerDia = cant > 0
                    ? '<button type="button" class="btn btn-primary btn-small js-ver-dia" data-dia-idx="' + idx + '">🔍 Ver (' + cant + ')</button>'
                    : '<span class="text-muted">—</span>';

                return '<tr ' + rowStyle + '>'
                    + '<td class="rs-text-left"><strong>' + esc(d.dia) + '</strong></td>'
                    + '<td class="rs-text-center">' + esc(d.fecha) + '</td>'
                    + '<td class="rs-text-center">' + cant + '</td>'
                    + '<td class="rs-text-right">' + formatoGs(d.bruto) + '</td>'
                    + '<td class="rs-text-right rs-monto-desc">- ' + formatoGs(d.descuento) + '</td>'
                    + '<td class="rs-text-right rs-monto-ok">' + formatoGs(d.neto) + '</td>'
                    + '<td class="rs-text-center">' + btnVerDia + '</td>'
                    + '</tr>';
            }).join('');

            tfoot.innerHTML = '<tr>'
                + '<td colspan="2" class="rs-text-left">TOTAL SEMANAL</td>'
                + '<td class="rs-text-center">' + Number(contextoActual.totales.servicios || 0) + '</td>'
                + '<td class="rs-text-right">' + formatoGs(contextoActual.totales.bruto) + '</td>'
                + '<td class="rs-text-right rs-monto-desc">- ' + formatoGs(contextoActual.totales.descuento) + '</td>'
                + '<td class="rs-text-right rs-monto-ok">' + formatoGs(contextoActual.totales.neto) + '</td>'
                + '<td></td>'
                + '</tr>';

            tbody.querySelectorAll('.js-ver-dia').forEach((btnDia) => {
                btnDia.addEventListener('click', () => {
                    const idx = Number(btnDia.getAttribute('data-dia-idx'));
                    cargarNivel2Dia(contextoActual.dias[idx]);
                });
            });

            modal.style.display = 'flex';
        });
    });

    btnVolver.addEventListener('click', mostrarNivel1);

    const cerrar = () => {
        modal.style.display = 'none';
    };

    btnCerrar.addEventListener('click', cerrar);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) cerrar();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.style.display === 'flex') cerrar();
    });
})();
