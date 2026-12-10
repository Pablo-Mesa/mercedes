// public/js/asistencias-sse.js
document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tabla-asistencias');
    const tbody = document.getElementById('tbody-asistencias');
    
    if (!tabla || !tbody) return;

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

    // Si el admin está viendo un historial de otro día, NO abrimos stream SSE
    if (fechaTabla !== fechaHoy) {
        return;
    }

    NotificadorAudio.inicializar('alerta-audio-bloqueado');

    const ultimoId = tabla.dataset.ultimoId || '0';
    const grupoId = tabla.dataset.grupoId || '0';
    const turnoId = tabla.dataset.turnoId || '0';

    const params = new URLSearchParams({
        ultimo_id: ultimoId,
        fecha: fechaTabla,
    });

    if (grupoId !== '0' && grupoId !== '') {
        params.append('grupo_id', grupoId);
    }
    if (turnoId !== '0' && turnoId !== '') {
        params.append('turno_id', turnoId);
    }

    const streamUrl = `${tabla.dataset.streamUrl}?${params.toString()}`;
    const eventSource = new EventSource(streamUrl);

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
        NotificadorAudio.bip();
    });

    window.addEventListener('beforeunload', () => {
        eventSource.close();
    });
});
