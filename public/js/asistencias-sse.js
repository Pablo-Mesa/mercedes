// public/js/asistencias-sse.js
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tabla-asistencias');
    const tbody = document.getElementById('tbody-asistencias');

    if (!tabla || !tbody) return;

    const basePath = window.APP_BASE_PATH || '';
    let eventSource = null;

    // Sincronizar opciones de Turno cuando cambia el selector de Empresa (o si es operaciones con grupo fijo)
    const selectGrupo = document.getElementById('grupo_id');
    const selectTurno = document.getElementById('turno_id');
    if (selectTurno) {
        const filtrarOpcionesTurno = () => {
            const grupoElegido = selectGrupo ? selectGrupo.value : (tabla.dataset.grupoId || '');
            Array.from(selectTurno.options).forEach((opt) => {
                if (!opt.value) return;
                const optGrupo = opt.dataset.grupoId || '';
                const visible = !grupoElegido || grupoElegido === '0' || optGrupo === grupoElegido;
                opt.hidden = !visible;
                opt.disabled = !visible;
            });

            const opcionActual = selectTurno.options[selectTurno.selectedIndex];
            if (opcionActual && opcionActual.disabled) {
                selectTurno.value = '';
            }
        };

        if (selectGrupo) {
            selectGrupo.addEventListener('change', filtrarOpcionesTurno);
        }
        filtrarOpcionesTurno();
    }

    const fechaTabla = tabla.dataset.fecha || '';

    // Obtener fecha de hoy en formato YYYY-MM-DD (hora local)
    const hoyObj = new Date();
    const anio = hoyObj.getFullYear();
    const mes = String(hoyObj.getMonth() + 1).padStart(2, '0');
    const dia = String(hoyObj.getDate()).padStart(2, '0');
    const fechaHoy = `${anio}-${mes}-${dia}`;

    // Reaccionar a cambios globales de Ejercicio (Año) o Punto de Control en el topbar
    document.addEventListener('solver:contexto-cambiado', (event) => {
        if (eventSource) {
            eventSource.close();
            eventSource = null;
        }

        const nuevoAnio = Number(event.detail?.anio || 0);
        let nuevaFecha = fechaTabla;

        if (nuevoAnio > 0 && (!nuevaFecha || Number(nuevaFecha.slice(0, 4)) !== nuevoAnio)) {
            nuevaFecha = (nuevoAnio === anio) ? fechaHoy : `${nuevoAnio}-01-01`;
        }

        const nextParams = new URLSearchParams();
        if (nuevaFecha) {
            nextParams.set('fecha', nuevaFecha);
        }

        window.location.href = `${basePath}/asistencias?${nextParams.toString()}`;
    });

    // Si el admin está viendo un historial de otro día, NO abrimos stream SSE
    if (fechaTabla !== fechaHoy) {
        return;
    }

    if (typeof NotificadorAudio !== 'undefined') {
        NotificadorAudio.inicializar('alerta-audio-bloqueado');
    }

    const ultimoId = tabla.dataset.ultimoId || '0';
    const grupoId = tabla.dataset.grupoId || '0';
    const turnoId = tabla.dataset.turnoId || '0';
    const puntoControlId = tabla.dataset.puntoControlId || '0';

    const params = new URLSearchParams({
        ultimo_id: ultimoId,
        fecha: fechaTabla,
    });

    if (puntoControlId !== '0' && puntoControlId !== '') {
        params.append('punto_control_id', puntoControlId);
    }
    if (grupoId !== '0' && grupoId !== '') {
        params.append('grupo_id', grupoId);
    }
    if (turnoId !== '0' && turnoId !== '') {
        params.append('turno_id', turnoId);
    }

    const streamUrl = `${tabla.dataset.streamUrl}?${params.toString()}`;
    eventSource = new EventSource(streamUrl);

    const escaparHtml = (texto) => {
        if (!texto) return '';
        const div = document.createElement('div');
        div.textContent = texto;
        return div.innerHTML;
    };

    const formatearFecha = (fechaIso) => {
        if (!fechaIso) return '';
        const partes = fechaIso.split('-');
        return partes.length === 3 ? `${partes[2]}-${partes[1]}-${partes[0]}` : fechaIso;
    };

    eventSource.addEventListener('nueva_llegada', (event) => {
        const a = JSON.parse(event.data);

        if (document.getElementById(`asistencia-${a.id}`)) return;

        const filaVacia = document.getElementById('fila-sin-asistencias');
        if (filaVacia) {
            filaVacia.remove();
        }

        let badgeHtml = '<span class="badge bg-secondary">N/D</span>';
        if (a.tipo === 'entrada') {
            badgeHtml = '<span class="badge badge-success">Entrada</span>';
        } else if (a.tipo === 'salida') {
            badgeHtml = '<span class="badge badge-info">Salida</span>';
        }

        const tr = document.createElement('tr');
        tr.id = `asistencia-${a.id}`;
        tr.classList.add('fila-nueva');
        tr.innerHTML = `
            <td>${escaparHtml(formatearFecha(a.fecha))}</td>
            <td>
                ${escaparHtml(a.punto_control_titulo)}
                <br>
                <small>
                    ${escaparHtml(a.grupo_nombre)}
                </small>
            </td>
            <td>${escaparHtml(a.rider_name)}</td>
            <td>
                ${badgeHtml}#${escaparHtml(a.hora)}
                <br>
                <small>${escaparHtml(a.dispositivo)}</small>
            </td>
            <td>${escaparHtml(a.observaciones)}</td>
        `;

        tbody.prepend(tr);
        if (typeof NotificadorAudio !== 'undefined') {
            NotificadorAudio.bip();
        }
    });

    window.addEventListener('beforeunload', () => {
        if (eventSource) {
            eventSource.close();
        }
    });
});
