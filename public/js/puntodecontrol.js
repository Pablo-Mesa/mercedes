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

    // Permitir hacer clic en el mapa cuando la edición está habilitada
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

    // 2. Lógica de activar / desactivar desde el listado (views/configuraciones/index.php)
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
});
