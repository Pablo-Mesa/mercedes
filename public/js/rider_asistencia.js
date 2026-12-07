// Reloj en tiempo real
function updateClock() {
    const now = new Date();
    const timeEl = document.getElementById("clock-time");
    if (timeEl) {
        timeEl.textContent = now.toLocaleTimeString();
    }
}
setInterval(updateClock, 1000);
updateClock();

let map;                // referencia global al mapa
let riderMarker = null; // referencia al marker dinámico del rider
let circle = null;      // referencia al círculo del punto de control

// Función de distancia (Haversine)
function calcularDistancia(lat1, lon1, lat2, lon2) {
    const R = 6371e3; // radio de la tierra en metros
    const toRad = (deg) => deg * Math.PI / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

document.addEventListener("DOMContentLoaded", () => {
    // Inicializar mapa con punto de control
    if (window.puntoControl && window.puntoControl.latitud && window.puntoControl.longitud && typeof L !== "undefined") {
        map = L.map('map', {
            dragging: false,
            zoomControl: false
        }).setView([window.puntoControl.latitud, window.puntoControl.longitud], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        L.marker([window.puntoControl.latitud, window.puntoControl.longitud]).addTo(map)
            .bindPopup(window.puntoControl.titulo);

        // círculo inicial (azul)
        circle = L.circle([window.puntoControl.latitud, window.puntoControl.longitud], {
            color: 'blue',
            fillColor: '#3f83f8',
            fillOpacity: 0.2,
            radius: window.puntoControl.radio_metros
        }).addTo(map);
    }

    // Manejo de envío AJAX con Loader
    document.querySelectorAll(".inline-form").forEach(form => {
        form.addEventListener("submit", async e => {
            e.preventDefault();
            const formData = new FormData(form);
            const card = form.closest(".turno-card");

            // Buscar radio seleccionado dentro del card
            const radioSeleccionado = card.querySelector('input[name="tipo"]:checked');
            if (!radioSeleccionado) {
                showToast("Debes seleccionar Entrada o Salida antes de marcar.", "warning");
                return;
            }

            const tipoMarcacion = radioSeleccionado.value;
            formData.set("tipo", tipoMarcacion);

            Loader.show();

            // Obtener ubicación SOLO si es marcación de ENTRADA
            if (tipoMarcacion === "entrada") {
                if (!navigator.geolocation) {
                    showToast("Tu navegador no soporta geolocalización.", "error");
                    Loader.hide();
                    return;
                }

                try {
                    await new Promise((resolve, reject) => {
                        navigator.geolocation.getCurrentPosition(
                            pos => {
                                formData.set("lat", pos.coords.latitude);
                                formData.set("lon", pos.coords.longitude);

                                // Agregar/actualizar marcador del rider
                                if (map) {
                                    if (riderMarker) {
                                        riderMarker.setLatLng([pos.coords.latitude, pos.coords.longitude]);
                                    } else {
                                        riderMarker = L.marker([pos.coords.latitude, pos.coords.longitude], {
                                            icon: L.icon({
                                                iconUrl: "https://gstatic.com",
                                                iconSize:[32, 32],
                                                iconAnchor:[16, 32],
                                                popupAnchor: [0, -32]
                                            })
                                        }).addTo(map).bindPopup("Tu ubicación actual").openPopup();
                                    }
                                    map.setView([pos.coords.latitude, pos.coords.longitude], 16);

                                    // Cambiar color del círculo según distancia
                                    const distancia = calcularDistancia(
                                        pos.coords.latitude,
                                        pos.coords.longitude,
                                        window.puntoControl.latitud,
                                        window.puntoControl.longitud
                                    );

                                    if (circle) {
                                        if (distancia <= window.puntoControl.radio_metros) {
                                            circle.setStyle({ color: 'green', fillColor: '#4ade80' });
                                        } else {
                                            circle.setStyle({ color: 'red', fillColor: '#f87171' });
                                        }
                                    }
                                }

                                resolve();
                            },
                            err => {
                                console.error(err);
                                showToast("No se pudo obtener tu ubicación. Activa el GPS.", "warning");
                                Loader.hide();
                                reject(err);
                            }
                        );
                    });
                } catch (geoError) {
                    return; // Detener envío si falló el GPS en una entrada
                }
            }

            try {
                const response = await fetch(form.action, {
                    method: "POST",
                    body: formData,
                    headers: { "X-Requested-With": "XMLHttpRequest" }
                });

                let data;
                try {
                    data = await response.json();
                } catch (err) {
                    showToast("Error en la respuesta del servidor.", "error");
                    Loader.hide();
                    return;
                }

                if (response.ok && data.success) {
                    showToast(data.message, "success");

                    // Seleccionar la columna de controles (tercer bloque dentro de .turno-card)
                    const columnas = card.querySelectorAll(":scope > div");
                    const colAccion = columnas[2];

                    if (data.data.tipo === "entrada") {
                        card.classList.remove("bg-blue-50");
                        card.classList.add("bg-yellow-100");

                        if (colAccion) {
                            colAccion.innerHTML = `
                                <div>Entrada: ${data.data.hora_entrada}</div>
                                <label><input type="radio" name="tipo" value="salida" checked> Salida</label>
                            `;
                        }
                    }

                    if (data.data.tipo === "salida") {
                        card.classList.remove("bg-yellow-100");
                        card.classList.add("bg-green-100");

                        if (colAccion) {
                            colAccion.innerHTML = `
                                <div>Entrada: ${data.data.hora_entrada}</div>
                                <div>Salida: ${data.data.hora_salida}</div>
                            `;
                        }

                        // Ocultar el contenedor del botón Marcar
                        form.closest(".flex-0")?.remove();
                    }

                    // Agregar fila a la tabla de marcaciones del día
                    const tbody = document.querySelector("#tablaMarcaciones tbody");
                    if (tbody) {
                        const tr = document.createElement("tr");
                        tr.innerHTML = `
                            <td>${data.data.empresa || '-'}</td>
                            <td>${data.data.hora}</td>
                            <td>${data.data.tipo}</td>
                            <td>${data.data.dispositivo}</td>
                        `;
                        tbody.appendChild(tr);
                    }
                } else {
                    showToast(data.message || "No se pudo registrar la marcación.", "error");
                }
            } catch (err) {
                console.error(err);
                showToast("Error de conexión al registrar la marcación.", "error");
            } finally {
                Loader.hide();
            }
        });
    });
});
