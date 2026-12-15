(function () {
    const modal = document.getElementById('modalDetalleDiarioRider');
    const btnCerrar = document.getElementById('cerrarModalDetalleDiario');
    const titulo = document.getElementById('modalDetalleTitulo');
    const subtitulo = document.getElementById('modalDetalleSubtitulo');
    const tbody = document.getElementById('modalDetalleBody');
    const tfoot = document.getElementById('modalDetalleFoot');

    if (!modal || !btnCerrar || !tbody || !tfoot) return;

    const rangoSemana = modal.getAttribute('data-rango-semana') || '';
    const formatoGs = (valor) => 'Gs. ' + Math.round(Number(valor || 0)).toLocaleString('es-PY');

    document.querySelectorAll('.js-btn-detalle-diario').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.getAttribute('data-detalle');
            if (!raw) return;

            const data = JSON.parse(raw);
            titulo.textContent = '📅 ' + data.rider;
            subtitulo.innerHTML = 'Empresa: <strong>' + data.empresa + '</strong>'
                + (rangoSemana ? ' &bull; Semana ' + rangoSemana : '');

            tbody.innerHTML = data.dias.map((d) => {
                const sinMov = Number(d.servicios) === 0;
                const rowStyle = sinMov ? 'style="opacity: 0.55;"' : '';
                return '<tr ' + rowStyle + '>'
                    + '<td class="rs-text-left"><strong>' + d.dia + '</strong></td>'
                    + '<td class="rs-text-center">' + d.fecha + '</td>'
                    + '<td class="rs-text-center">' + d.servicios + '</td>'
                    + '<td class="rs-text-right">' + formatoGs(d.bruto) + '</td>'
                    + '<td class="rs-text-right rs-monto-desc">- ' + formatoGs(d.descuento) + '</td>'
                    + '<td class="rs-text-right rs-monto-ok">' + formatoGs(d.neto) + '</td>'
                    + '</tr>';
            }).join('');

            tfoot.innerHTML = '<tr>'
                + '<td colspan="2" class="rs-text-left">TOTAL SEMANAL</td>'
                + '<td class="rs-text-center">' + data.totales.servicios + '</td>'
                + '<td class="rs-text-right">' + formatoGs(data.totales.bruto) + '</td>'
                + '<td class="rs-text-right rs-monto-desc">- ' + formatoGs(data.totales.descuento) + '</td>'
                + '<td class="rs-text-right rs-monto-ok">' + formatoGs(data.totales.neto) + '</td>'
                + '</tr>';

            modal.style.display = 'flex';
        });
    });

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
