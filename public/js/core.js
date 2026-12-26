/**
 * public/js/core.js
 * Utilidades globales de seguridad, fechas, peticiones HTTP (CSRF) y Contexto Global.
 */
'use strict';

window.APP_BASE_PATH = window.APP_BASE_PATH || '';

/**
 * Escapa caracteres HTML peligrosos para prevenir XSS al renderizar datos dinámicos.
 */
window.escapeHtml = function (value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};

/**
 * Obtiene el token CSRF activo desde variable global, meta tag o input oculto.
 */
window.getCsrfToken = function () {
    if (window.APP_CSRF_TOKEN) return String(window.APP_CSRF_TOKEN);
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
    const input = document.querySelector('input[name="csrf_token"]');
    return input ? input.value : '';
};

/**
 * Wrapper seguro sobre fetch con cabecera CSRF, detección de sesión expirada (401)
 * y parseo protegido contra respuestas HTML de error.
 */
window.solverFetch = async function (endpoint, options = {}) {
    const basePath = window.APP_BASE_PATH || '';
    const url = endpoint.startsWith('http') || (basePath && endpoint.startsWith(basePath + '/'))
        ? endpoint
        : `${basePath}${endpoint.startsWith('/') ? '' : '/'}${endpoint}`;

    const headers = new Headers(options.headers || {});
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const token = window.getCsrfToken();
    if (token && !headers.has('X-CSRF-Token')) {
        headers.set('X-CSRF-Token', token);
    }

    const response = await fetch(url, {
        ...options,
        headers
    });

    if (response.status === 401) {
        if (typeof window.showToast === 'function') {
            window.showToast('Tu sesión ha expirado. Redirigiendo al login...', 'warning');
        }
        setTimeout(() => {
            window.location.href = `${basePath}/login`;
        }, 1200);
        throw new Error('Sesión expirada (401)');
    }

    const rawText = await response.text();
    let data = null;

    try {
        data = rawText ? JSON.parse(rawText) : {};
    } catch (parseErr) {
        console.error('Respuesta no-JSON del servidor:', rawText);
        throw new Error('El servidor devolvió una respuesta inválida.');
    }

    if (!response.ok || (data && data.success === false)) {
        const msg = (data && data.message) ? data.message : `Error HTTP ${response.status}`;
        const err = new Error(msg);
        err.data = data;
        err.status = response.status;
        throw err;
    }

    return data;
};

/**
 * Notificación visual global tipo Toast.
 */
window.showToast = function (message, type = 'success') {
    const overlay = document.getElementById('toast-modal');
    if (!overlay) return;

    const modal = overlay.querySelector('.toast-modal');
    const iconEl = document.getElementById('toast-icon');
    const msgEl = document.getElementById('toast-message');

    const icons = {
        success: '✔️',
        error: '❌',
        info: 'ℹ️',
        warning: '⚠️'
    };

    if (iconEl) iconEl.textContent = icons[type] || '';
    if (msgEl) msgEl.textContent = message;
    if (modal) modal.className = `toast-modal ${type}`;

    overlay.style.display = 'flex';

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => {
        overlay.style.display = 'none';
    }, 5000);
};

/**
 * Devuelve fecha YYYY-MM-DD ajustada a zona horaria Paraguay.
 */
window.getDatePy = function (offsetDays = 0) {
    const now = new Date();
    const pyTime = new Date(now.toLocaleString('en-US', { timeZone: 'America/Asuncion' }));
    pyTime.setDate(pyTime.getDate() + offsetDays);
    const yyyy = pyTime.getFullYear();
    const mm = String(pyTime.getMonth() + 1).padStart(2, '0');
    const dd = String(pyTime.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
};

/**
 * Convierte fecha YYYY-MM-DD a DD/MM/YYYY.
 */
window.girarFecha = function (fecha) {
    if (!fecha) return '-';
    const partes = String(fecha).split('-');
    if (partes.length !== 3) return fecha;
    return `${partes[2]}/${partes[1]}/${partes[0]}`;
};

/* =========================================================
   CONTEXTO GLOBAL (EJERCICIO + PUNTO DE CONTROL VIA FETCH)
   ========================================================= */
document.addEventListener('DOMContentLoaded', () => {
    const ctxContainer = document.getElementById('topbarContexto');
    const selectAnio = document.getElementById('ctxAnioSelect');
    const selectPunto = document.getElementById('ctxPuntoSelect');

    if (!ctxContainer || !selectAnio || !selectPunto) return;

    window.APP_CONTEXTO = {
        anio: parseInt(selectAnio.value, 10),
        puntoControlId: parseInt(selectPunto.value, 10),
        puntoTitulo: selectPunto.options[selectPunto.selectedIndex]?.text || ''
    };

    const guardarContexto = async () => {
        const anio = parseInt(selectAnio.value, 10);
        const puntoControlId = parseInt(selectPunto.value, 10);

        const body = new URLSearchParams();
        body.append('anio', String(anio));
        body.append('punto_control_id', String(puntoControlId));
        const token = window.getCsrfToken();
        if (token) body.append('csrf_token', token);

        ctxContainer.classList.add('is-saving');

        try {
            const data = await window.solverFetch('/contexto/actualizar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString()
            });

            window.APP_CONTEXTO = {
                anio: data.anio,
                puntoControlId: data.punto_control_id,
                puntoTitulo: data.punto_titulo
            };

            ctxContainer.dataset.anio = String(data.anio);
            ctxContainer.dataset.puntoId = String(data.punto_control_id);

            window.showToast(data.message, 'success');

            document.dispatchEvent(new CustomEvent('solver:contexto-cambiado', {
                detail: window.APP_CONTEXTO
            }));
        } catch (err) {
            console.error('Error actualizando contexto:', err);
            selectAnio.value = String(window.APP_CONTEXTO.anio);
            selectPunto.value = String(window.APP_CONTEXTO.puntoControlId);
            window.showToast(err.message || 'No se pudo actualizar el contexto.', 'error');
        } finally {
            ctxContainer.classList.remove('is-saving');
        }
    };

    selectAnio.addEventListener('change', guardarContexto);
    selectPunto.addEventListener('change', guardarContexto);
});
