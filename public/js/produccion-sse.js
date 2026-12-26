// public/js/produccion-sse.js
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('sse-produccion-root') || document.getElementById('tablaCompacta');
    if (!root) return;

    const modo = root.dataset.modo || root.dataset.sseModo;
    if (!modo) return;

    const basePath = root.dataset.basePath || window.APP_BASE_PATH || '';
    const fechaVista = root.dataset.fecha || '';
    const anioVistaActivo = Number(root.dataset.anioActivo || 0);
    const puntoControlId = root.dataset.puntoControlId || '0';

    const hoyObj = new Date();
    const anioHoy = hoyObj.getFullYear();
    const fechaHoy = `${anioHoy}-${String(hoyObj.getMonth() + 1).padStart(2, '0')}-${String(hoyObj.getDate()).padStart(2, '0')}`;

    let eventSource = null;

    // Reaccionar en vivo cuando el admin cambia Ejercicio (Año) o Punto de Control en el topbar
    if (modo === 'cards' || modo === 'tabla-admin') {
        document.addEventListener('solver:contexto-cambiado', (event) => {
            if (eventSource) {
                eventSource.close();
                eventSource = null;
            }

            const nuevoAnio = Number(event.detail?.anio || 0);
            let nuevaFecha = fechaVista;

            if (nuevoAnio > 0 && nuevoAnio !== anioVistaActivo) {
                nuevaFecha = (nuevoAnio === anioHoy) ? fechaHoy : `${nuevoAnio}-01-01`;
            }

            const nextParams = new URLSearchParams();
            if (nuevaFecha) {
                nextParams.set('fecha', nuevaFecha);
            }

            window.location.href = `${basePath}/produccion?${nextParams.toString()}`;
        });
    }

    // Solo conectar SSE si se está viendo la producción de HOY
    if (fechaVista !== fechaHoy) return;

    if (typeof NotificadorAudio !== 'undefined') {
        NotificadorAudio.inicializar('alerta-audio-bloqueado');
    }

    const ultimoId = root.dataset.ultimoId || 0;
    const params = new URLSearchParams({ ultimo_id: ultimoId, fecha: fechaVista });

    if (puntoControlId !== '0' && puntoControlId !== '') {
        params.append('punto_control_id', puntoControlId);
    }
    if (root.dataset.grupo) {
        params.append('grupo', root.dataset.grupo);
    }

    eventSource = new EventSource(`${root.dataset.streamUrl}?${params.toString()}`);

    const formatGs = (num) => Math.round(Number(num) || 0).toLocaleString('es-PY');
    const esc = (str) => {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    };

    eventSource.addEventListener('nueva_produccion', (event) => {
        const p = JSON.parse(event.data);
        const tarifa = Number(p.tarifa) || 0;
        const esPendiente = Number(p.rendicion) === 0;

        // 1. MODO TARJETAS (Admin / Operaciones)
        if (modo === 'cards') {

            let card = root.querySelector(`.card[data-rider-card="${p.id_rider}"]`);
            const esRiderNuevo = !card;
            if (!card) {
                card = document.createElement('div');
                card.className = 'card fila-nueva';
                card.dataset.riderCard = p.id_rider;
                card.dataset.servicios = '0';
                card.dataset.pendientes = '0';
                card.dataset.total = '0';
                card.innerHTML = `
                    <img src="${basePath}/public/uploads/riders/${esc(p.rider_foto)}" class="card-avatar">
                    <h3>${esc(p.rider_nombre)}</h3>
                    <div class="crow">
                        <p><span class="badge-hora mb-1 js-servicios-badge">📊 Servicios: 0</span></p>
                        <button class="btn-transparent btn-detalle" data-sse-nuevo="1" data-rider="${p.id_rider}" data-rider-name="${esc(p.rider_nombre)}">🔍</button>
                    </div>
                    <div class="crow mb-1 js-pendientes-row">
                        <p><span class="badge-hora js-pendientes-badge" style="background: linear-gradient(135deg, #C8E6C9, #A5D6A7);">✅ Pendientes: 0</span></p>
                    </div>
                    <div class="crow">
                        <p><span class="badge-hora">Total: Gs. <strong class="js-total-monto">0</strong></span></p>
                    </div>
                `;
                root.prepend(card);
            }

            const servActual = parseInt(card.dataset.servicios || '0', 10);
            const pendActual = parseInt(card.dataset.pendientes || '0', 10);
            const totalActual = parseFloat(card.dataset.total || '0');

            const nuevosServicios = servActual + 1;
            const nuevosPendientes = pendActual + (esPendiente ? 1 : 0);
            const nuevoTotal = totalActual + tarifa;

            card.dataset.servicios = String(nuevosServicios);
            card.dataset.pendientes = String(nuevosPendientes);
            card.dataset.total = String(nuevoTotal);

            const badgeServ = card.querySelector('.js-servicios-badge');
            if (badgeServ) {
                badgeServ.textContent = `📊 Servicios: ${nuevosServicios}`;
            }

            const badgePend = card.querySelector('.js-pendientes-badge');
            if (badgePend) {
                badgePend.style.background = nuevosPendientes > 0
                    ? 'linear-gradient(135deg, #FFCC80, #FFF59D)'
                    : 'linear-gradient(135deg, #C8E6C9, #A5D6A7)';
                badgePend.innerHTML = nuevosPendientes > 0
                    ? `⚠️ <strong>Pendientes: ${nuevosPendientes}</strong>`
                    : '✅ Pendientes: 0';
            }

            // Mostrar el botón ⚠️ al lado del badge si antes estaba en 0
            const pendRow = card.querySelector('.js-pendientes-row');
            if (pendRow && nuevosPendientes > 0 && !pendRow.querySelector('.js-pendientes-warn')) {
                const warnBtn = document.createElement('button');
                warnBtn.className = 'btn-transparent js-pendientes-warn';
                warnBtn.dataset.rider = p.id_rider;
                warnBtn.textContent = '⚠️';
                pendRow.appendChild(warnBtn);
            }

            const elTotal = card.querySelector('.js-total-monto');
            if (elTotal) {
                elTotal.textContent = formatGs(nuevoTotal);
            }

            // Efecto visual breve sin alterar el estilo permanente
            card.classList.remove('fila-nueva');
            void card.offsetWidth;
            card.classList.add('fila-nueva');            

            // Actualizar también la tabla detallada inferior (#tablaProduccion) si existe
            const tablaDet = document.querySelector('#tablaProduccion');
            if (tablaDet) {
                let tbodyGrupo = tablaDet.querySelector(`tbody[data-grupo-id="${p.id_grupo}"]`);
                if (!tbodyGrupo) {
                    tbodyGrupo = tablaDet.querySelector('tbody');
                }
                if (tbodyGrupo) {
                    const tr = document.createElement('tr');
                    tr.className = 'fila-nueva';
                    tr.innerHTML = `
                        <td><span class="fecha">${esc(p.fecha_formateada)}</span> <span class="hora-badge">${esc(p.hora_formateada)}</span></td>
                        <td><img src="${basePath}/public/uploads/riders/${esc(p.rider_foto)}" class="avatar-sm"> ${esc(p.rider_nombre)}</td>
                        <td>${esc(p.turno_nombre)}</td>
                        <td>${esc(p.accion_nombre)}</td>
                        <td>Gs. ${formatGs(tarifa)}</td>
                        <td>${esPendiente ? '⏳ Pendiente' : '✅ Rendido'}</td>
                    `;
                    tbodyGrupo.prepend(tr);
                }
            }

            // Actualizar bloque superior .resumen-produccion
            const resBox = document.getElementById('resumen-produccion-global');
            if (resBox) {
                const activos = (parseInt(resBox.dataset.activos || '0', 10)) + (esRiderNuevo ? 1 : 0);
                const pendientes = (parseInt(resBox.dataset.pendientes || '0', 10)) + (esPendiente ? 1 : 0);
                const pos = (parseInt(resBox.dataset.pos || '0', 10)) + (esPendiente && p.accion_codigo === 'pos' ? 1 : 0);
                const efectivo = (parseInt(resBox.dataset.efectivo || '0', 10)) + (esPendiente && p.accion_codigo === 'efectivo' ? 1 : 0);
                const servicios = (parseInt(resBox.dataset.servicios || '0', 10)) + 1;
                const total = (parseFloat(resBox.dataset.total || '0')) + tarifa;

                resBox.dataset.activos = String(activos);
                resBox.dataset.pendientes = String(pendientes);
                resBox.dataset.pos = String(pos);
                resBox.dataset.efectivo = String(efectivo);
                resBox.dataset.servicios = String(servicios);
                resBox.dataset.total = String(total);

                resBox.querySelector('.js-res-activos').textContent = activos;
                resBox.querySelector('.js-res-pendientes').textContent = pendientes;
                resBox.querySelector('.js-res-pos').textContent = pos;
                resBox.querySelector('.js-res-efectivo').textContent = efectivo;
                resBox.querySelector('.js-res-servicios').textContent = servicios;
                resBox.querySelector('.js-res-total').textContent = formatGs(total);
            }

        }

        // 2. MODO TABLA ADMIN / OPERACIONES
        if (modo === 'tabla-admin') {
            const tbody = root.querySelector('tbody');
            if (tbody) {
                const tr = document.createElement('tr');
                tr.className = 'fila-nueva';
                tr.innerHTML = `
                    <td><span class="fecha">📅 ${esc(p.fecha_formateada)}</span> <span class="hora-badge">⏰ ${esc(p.hora_formateada)}</span></td>
                    <td class="d-flex align-center gap-8 text-center">
                        <img src="${basePath}/public/uploads/riders/${esc(p.rider_foto)}" alt="${esc(p.rider_nombre)}" class="avatar-sm">
                        <span>${esc(p.rider_nombre)}</span>
                    </td>
                    <td>${p.turno_nombre === 'Diurno' ? '🌞' : '🌙'} ${esc(p.turno_nombre)}</td>
                    <td> Gs. ${formatGs(tarifa)} </td>
                    <td>
                        <form method="post" action="${basePath}/produccion/delete" class="csrf-action-form" onsubmit="return confirm('¿Eliminar producción?')">
                            <input type="hidden" name="id" value="${esc(p.id)}">
                            <input type="hidden" name="csrf_token" value="${window.APP_CSRF_TOKEN}">
                            <button type="submit" class="btn btn-small btn-danger-outline">Eliminar</button>
                        </form>
                    </td>
                `;
                tbody.prepend(tr);
            }
        }

        // 3. MODO RIDER WEB
        if (modo === 'rider-web') {
            const filtroGrupo = root.dataset.grupoId || '';
            if (filtroGrupo && String(filtroGrupo) !== String(p.id_grupo)) return;

            // A) Actualizar vista compacta (#tablaCompacta)
            const tbodyCompacta = root.querySelector('tbody');
            if (tbodyCompacta) {
                const tr = document.createElement('tr');
                tr.className = 'fila-nueva';
                tr.innerHTML = `
                    <td><img src="${basePath}/public/uploads/grupos/${esc(p.grupo_icono)}" alt="${esc(p.grupo_nombre)}" class="icono-grupo"></td>
                    <td>${esc(p.turno_nombre)}</td>
                    <td>${esc(p.accion_nombre)}</td>
                    <td>Gs. ${formatGs(tarifa)}</td>
                `;
                tbodyCompacta.prepend(tr);
            }

            // B) Actualizar vista detallada (#tablaDetallada)
            const tablaDetallada = document.querySelector('#tablaDetallada tbody');
            if (tablaDetallada) {
                let facturaHtml = '-';
                if (Number(p.requiere_factura) === 1 && p.total_factura !== null) {
                    facturaHtml = `
                        <div>Factura: Gs. ${formatGs(p.total_factura)}</div>
                        <div>Vuelto: Gs. ${formatGs(p.vuelto ?? 0)}</div>
                    `;
                }

                const rendicionHtml = Number(p.rendicion) === 1
                    ? '<span class="badge-ok">✅ Rendido</span>'
                    : '<span class="badge-pendiente">⏳ Pendiente</span>';

                const trDet = document.createElement('tr');
                trDet.className = 'fila-nueva';
                trDet.innerHTML = `
                    <td>
                        <span class="fecha">${esc(p.fecha_formateada)}</span>
                        <span class="hora-badge">${esc(p.hora_formateada)}</span>
                    </td>
                    <td>
                        <img src="${basePath}/public/uploads/grupos/${esc(p.grupo_icono)}" alt="${esc(p.grupo_nombre)}" class="icono-grupo">
                        ${esc(p.grupo_nombre)}
                    </td>
                    <td>${esc(p.turno_nombre)}</td>
                    <td>Gs. ${formatGs(tarifa)}</td>
                    <td>${esc(p.accion_nombre)}</td>
                    <td>${facturaHtml}</td>
                    <td>${rendicionHtml}</td>
                `;
                tablaDetallada.prepend(trDet);
            }

            // C) Actualizar tabla superior de resumen por empresa (#tabla-resumen-rider)
            const tablaResRider = document.getElementById('tabla-resumen-rider');
            if (tablaResRider) {
                tablaResRider.style.display = '';
                const tbodyRes = tablaResRider.querySelector('tbody');
                let filaGrupo = Array.from(tbodyRes.querySelectorAll('tr')).find(
                    (tr) => (tr.dataset.grupoNombre || '').trim() === String(p.grupo_nombre).trim()
                );

                if (!filaGrupo) {
                    filaGrupo = document.createElement('tr');
                    filaGrupo.dataset.grupoNombre = p.grupo_nombre;
                    filaGrupo.dataset.servicios = '0';
                    filaGrupo.dataset.costos = '0';
                    filaGrupo.innerHTML = `
                        <td>
                            <div class="col-empresa">
                                <img src="${basePath}/public/uploads/grupos/${esc(p.grupo_icono)}" alt="${esc(p.grupo_nombre)}">
                                <span>${esc(p.grupo_nombre)}</span>
                            </div>
                        </td>
                        <td><span class="col-icon js-rider-res-servicios">0</span></td>
                        <td><span class="col-icon"> Gs. <strong class="js-rider-res-costos">0</strong></span></td>
                    `;
                    tbodyRes.appendChild(filaGrupo);
                }

                const nuevosServ = (parseInt(filaGrupo.dataset.servicios || '0', 10)) + 1;
                const nuevosCostos = (parseFloat(filaGrupo.dataset.costos || '0')) + tarifa;

                filaGrupo.dataset.servicios = String(nuevosServ);
                filaGrupo.dataset.costos = String(nuevosCostos);

                const elServ = filaGrupo.querySelector('.js-rider-res-servicios');
                if (elServ) elServ.textContent = nuevosServ;

                const elCost = filaGrupo.querySelector('.js-rider-res-costos');
                if (elCost) elCost.textContent = formatGs(nuevosCostos);

                filaGrupo.classList.remove('fila-nueva');
                void filaGrupo.offsetWidth;
                filaGrupo.classList.add('fila-nueva');
            }

        }

        // 4. MODO INVITADOS (Recarga suave de sección o notificación)
        if (modo === 'invitados') {
            window.location.reload();
        }

        if (typeof NotificadorAudio !== 'undefined') {
            NotificadorAudio.bip();
        }
    });

    // Cuando Operaciones/Admin marca o desmarca rendición (o se elimina un envío)
    eventSource.addEventListener('estado_produccion_actualizado', () => {
        const detalleModal = document.getElementById('detalleModal');
        const modalVisible = detalleModal && window.getComputedStyle(detalleModal).display !== 'none';

        // Si el modal de detalles está abierto, NO recargar todavía para dejar trabajar tranquilo
        if (modalVisible) {
            window.pendienteRecargaPorRendicion = true;
            return;
        }

        window.location.reload();
    });

    // Función centralizada para cerrar el modal y aplicar recarga pendiente si hubo cambios
    const cerrarModalYRefrescarSiPendiente = () => {
        const detalleModal = document.getElementById('detalleModal');
        if (detalleModal) {
            detalleModal.style.display = 'none';
        }
        if (window.pendienteRecargaPorRendicion) {
            window.pendienteRecargaPorRendicion = false;
            window.location.reload();
        }
    };

    // Al hacer clic en la X (#closeModal) o fuera del contenido del modal
    document.addEventListener('click', (e) => {
        if (e.target.id === 'closeModal' || e.target.id === 'detalleModal') {
            cerrarModalYRefrescarSiPendiente();
        }
    });

    // Al presionar la tecla ESC mientras #detalleModal esté abierto
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const detalleModal = document.getElementById('detalleModal');
            if (detalleModal && window.getComputedStyle(detalleModal).display !== 'none') {
                cerrarModalYRefrescarSiPendiente();
            }
        }
    });

    window.addEventListener('beforeunload', () => eventSource.close());
});

