let map, marker, circle;

function actualizarPosicionMapa(latlng) {
    document.getElementById("latitud").value = latlng.lat.toFixed(7);
    document.getElementById("longitud").value = latlng.lng.toFixed(7);
    if (marker) marker.setLatLng(latlng);
    if (circle) circle.setLatLng(latlng);
}

function initMap(esNuevo) {
    const mapContainer = document.getElementById("map");
    if (!mapContainer) return;

    const lat = parseFloat(document.getElementById("latitud").value) || -25.2637;
    const lng = parseFloat(document.getElementById("longitud").value) || -57.5759;
    const radio = parseInt(document.getElementById("radio").value, 10) || 100;

    map = L.map('map').setView([lat, lng], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    marker = L.marker([lat, lng], { draggable: esNuevo }).addTo(map);

    circle = L.circle([lat, lng], {
        color: '#3358e0',
        fillColor: '#3f83f8',
        fillOpacity: 0.2,
        radius: radio
    }).addTo(map);

    marker.on("dragend", function () {
        actualizarPosicionMapa(marker.getLatLng());
    });

    map.on("click", function (e) {
        if (marker && marker.dragging && marker.dragging.enabled()) {
            actualizarPosicionMapa(e.latlng);
        }
    });

    const radioSelect = document.getElementById("radio");
    if (radioSelect) {
        radioSelect.addEventListener("change", function () {
            circle.setRadius(parseInt(this.value, 10));
        });
    }
}

function initPuntosListadoMap(basePath) {
    const explorer = document.getElementById("puntosControlExplorer");
    const mapEl = document.getElementById("mapPuntosControl");
    if (!explorer || !mapEl || typeof L === "undefined") return;

    let puntos = [];
    try {
        puntos = JSON.parse(explorer.getAttribute("data-puntos") || "[]");
    } catch (e) {
        console.error("Error leyendo puntos de control:", e);
        return;
    }

    if (!Array.isArray(puntos) || puntos.length === 0) return;

    const listadoMap = L.map("mapPuntosControl").setView([-25.2637, -57.5759], 13);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap contributors"
    }).addTo(listadoMap);

        const layersById = new Map();
    const boundsPoints = [];

    function parseCoord(val) {
        if (val === null || val === undefined || val === "") return NaN;
        const n = Number(String(val).trim().replace(",", "."));
        return Number.isFinite(n) ? n : NaN;
    }

    const tituloEl = document.getElementById("cardPuntoTitulo");
    const estadoEl = document.getElementById("cardPuntoEstado");
    const barrioEl = document.getElementById("cardPuntoBarrio");
    const direccionEl = document.getElementById("cardPuntoDireccion");
    const contactoEl = document.getElementById("cardPuntoContacto");
    const radioEl = document.getElementById("cardPuntoRadio");
    const coordsEl = document.getElementById("cardPuntoCoords");
    const btnEditarEl = document.getElementById("cardBtnEditar");
    const btnToggleEl = document.getElementById("cardBtnToggle");

    function seleccionarPunto(id, hacerFlyTo = false) {
        const punto = puntos.find(p => Number(p.id) === Number(id)) || puntos[0];
        if (!punto) return;

        const puntoId = Number(punto.id);
        const activo = Number(punto.activo ?? 1) === 1;
        const lat = parseCoord(punto.latitud);
        const lng = parseCoord(punto.longitud);
        const coordsValidas = Number.isFinite(lat) && Number.isFinite(lng) && !(lat === 0 && lng === 0);
        const radio = parseInt(punto.radio_metros || 100, 10);

        if (tituloEl) tituloEl.textContent = punto.titulo || "Sin título";
        if (estadoEl) {
            estadoEl.textContent = activo ? "Activo" : "Inactivo";
            estadoEl.className = activo ? "badge badge-success" : "badge badge-danger";
        }
        if (barrioEl) barrioEl.textContent = punto.barrio || "—";
        if (direccionEl) direccionEl.textContent = punto.direccion || "—";
        if (contactoEl) contactoEl.textContent = punto.contacto ? punto.contacto : "—";
        if (radioEl) radioEl.textContent = `${radio} m`;
        if (coordsEl) {
            coordsEl.textContent = coordsValidas
                ? `${lat.toFixed(5)}, ${lng.toFixed(5)}`
                : "Sin coordenadas válidas";
        }

        if (btnEditarEl) {
            btnEditarEl.href = `${basePath}/punto-control/editar?id=${puntoId}`;
        }
        if (btnToggleEl) {
            btnToggleEl.setAttribute("data-id", String(puntoId));
            btnToggleEl.setAttribute("data-activo", activo ? "0" : "1");
            btnToggleEl.setAttribute("data-titulo", punto.titulo || "este punto");
            btnToggleEl.textContent = activo ? "Desactivar" : "Activar";
            btnToggleEl.className = `btn btn-small ${activo ? "btn-danger" : "btn-success"} js-toggle-punto`;
        }

        document.querySelectorAll(".js-chip-punto").forEach(chip => {
            const esActual = Number(chip.getAttribute("data-id")) === puntoId;
            chip.classList.toggle("btn-primary", esActual);
            chip.classList.toggle("btn-outline", !esActual);
        });

        const layerData = layersById.get(puntoId);
        if (layerData) {
            layerData.marker.openTooltip();
            if (hacerFlyTo && coordsValidas) {
                listadoMap.flyTo([lat, lng], 16, { duration: 0.7 });
            }
        }
    }

    function encuadrarTodos() {
        if (boundsPoints.length === 1) {
            listadoMap.setView(boundsPoints[0], 16);
        } else if (boundsPoints.length > 1) {
            listadoMap.fitBounds(L.latLngBounds(boundsPoints), { padding: [40, 40], maxZoom: 16 });
        }
    }

    puntos.forEach(p => {
        const lat = parseCoord(p.latitud);
        const lng = parseCoord(p.longitud);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) return;

        const id = Number(p.id);
        const activo = Number(p.activo ?? 1) === 1;
        const radio = parseInt(p.radio_metros || 100, 10);

        const m = L.marker([lat, lng]).addTo(listadoMap);
        m.bindTooltip(`${p.titulo} · ${radio} m`, { direction: "top", offset: [0, -28] });

        const c = L.circle([lat, lng], {
            color: activo ? "#3358e0" : "#64748b",
            fillColor: activo ? "#3f83f8" : "#94a3b8",
            fillOpacity: activo ? 0.22 : 0.14,
            radius: radio
        }).addTo(listadoMap);

        m.on("click", () => seleccionarPunto(id, true));
        c.on("click", () => seleccionarPunto(id, true));

        layersById.set(id, { marker: m, circle: c });
        boundsPoints.push([lat, lng]);
    });

    document.querySelectorAll(".js-chip-punto").forEach(chip => {
        chip.addEventListener("click", function () {
            seleccionarPunto(Number(this.getAttribute("data-id")), true);
        });
    });

    const btnEncuadrar = document.getElementById("btnEncuadrarTodos");
    if (btnEncuadrar) {
        btnEncuadrar.addEventListener("click", encuadrarTodos);
    }

    document.addEventListener("solver:contexto-cambiado", (e) => {
        const nuevoPuntoId = Number(e.detail?.puntoControlId || 0);
        if (nuevoPuntoId > 0 && layersById.has(nuevoPuntoId)) {
            seleccionarPunto(nuevoPuntoId, true);
        }
    });

    encuadrarTodos();
    const inicialId = Number(explorer.getAttribute("data-punto-topbar-id") || 0);
    seleccionarPunto(layersById.has(inicialId) ? inicialId : Number(puntos[0].id), false);
}

document.addEventListener("DOMContentLoaded", function () {
    const basePath = window.APP_BASE_PATH || '';

    // 1. Lógica del formulario (Crear / Editar)
    const btnEditar = document.getElementById("btnEditar");
    const btnGuardar = document.getElementById("btnGuardar");
    const form = document.getElementById("formPuntoControl");

    if (form) {
        const esNuevo = form.getAttribute("data-es-nuevo") === "1";

        if (btnEditar) {
            btnEditar.addEventListener("click", function () {
                form.querySelectorAll("input[type=text], input[type=checkbox], select").forEach(el => el.disabled = false);
                if (marker && marker.dragging) marker.dragging.enable();
                if (btnGuardar) btnGuardar.disabled = false;
            });
        }

        form.addEventListener("submit", function (e) {
            e.preventDefault();
            const data = new FormData(form);
            const checkboxActivo = document.getElementById("activo");
            data.set("activo", checkboxActivo && checkboxActivo.checked ? "1" : "0");

            if (btnGuardar) btnGuardar.disabled = true;

            fetch(basePath + "/configuraciones/guardar_punto_control", {
                method: "POST",
                body: data
            })
            .then(res => res.json())
            .then(response => {
                if (response.success) {
                    if (typeof showToast === "function") {
                        showToast(response.message, "success");
                    }
                    if (response.is_new && response.redirect_url) {
                        setTimeout(() => {
                            window.location.href = response.redirect_url;
                        }, 650);
                        return;
                    }
                    form.querySelectorAll("input[type=text], input[type=checkbox], select").forEach(el => el.disabled = true);
                    if (marker && marker.dragging) marker.dragging.disable();
                } else {
                    alert(response.message || "Error al guardar.");
                    if (btnGuardar) btnGuardar.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                alert("Error inesperado al guardar.");
                if (btnGuardar) btnGuardar.disabled = false;
            });
        });

        initMap(esNuevo);
    }

    // 2. Lógica de activar / desactivar desde la tarjeta (views/configuraciones/index.php)
    document.querySelectorAll(".js-toggle-punto").forEach(btn => {
        btn.addEventListener("click", function () {
            const id = this.getAttribute("data-id");
            const activo = this.getAttribute("data-activo");
            const titulo = this.getAttribute("data-titulo") || "este punto";
            const accionTexto = activo === "1" ? "activar" : "desactivar";

            if (!confirm(`¿Deseas ${accionTexto} el punto de control "${titulo}"?`)) {
                return;
            }

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfInput = document.querySelector('input[name="csrf_token"]');
            const token = csrfMeta ? csrfMeta.getAttribute("content") : (csrfInput ? csrfInput.value : "");

            const body = new URLSearchParams();
            body.append("id", id);
            body.append("activo", activo);
            if (token) body.append("csrf_token", token);

            fetch(basePath + "/configuraciones/toggle_punto_control", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
                body: body.toString()
            })
            .then(res => res.json())
            .then(response => {
                if (response.success) {
                    window.location.reload();
                } else {
                    alert(response.message || "No se pudo cambiar el estado.");
                }
            })
            .catch(err => {
                console.error(err);
                alert("Error de conexión al actualizar estado.");
            });
        });
    });

    // 3. Inicializar mapa interactivo del listado (views/configuraciones/index.php)
    initPuntosListadoMap(basePath);
});
