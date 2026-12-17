(function () {
    const contenedorCubo = document.getElementById('contenedorCuboLogin');
    const form = document.getElementById('loginForm');
    const btnSubmit = document.getElementById('btnLoginSubmit');
    const inputPass = document.getElementById('password');
    const btnTogglePass = document.getElementById('togglePassword');
    const iconOpen = document.getElementById('iconEyeOpen');
    const iconClosed = document.getElementById('iconEyeClosed');

    // Función constructora del cubo 3D de 6 caras
    function crearCubo3D(elementId, tamanho) {
        const contenedor = document.getElementById(elementId);
        if (!contenedor) return;

        contenedor.innerHTML = '';

        const membrete = document.createElement('div');
        membrete.className = 'header-title';

        const containerCube = document.createElement('div');
        containerCube.className = 'container-cube';

        const cube = document.createElement('div');
        cube.className = 'cube';
        cube.style.setProperty('--ancho', tamanho);
        cube.style.setProperty('--alto', tamanho);

        const idsCaras = ['uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis'];
        idsCaras.forEach((id) => {
            const cara = document.createElement('div');
            cara.id = id;
            cara.className = 'cara';
            cube.appendChild(cara);
        });

        containerCube.appendChild(cube);
        membrete.appendChild(containerCube);
        contenedor.appendChild(membrete);
    }

    // 1. Renderizar cubo según tamaño de pantalla
    const renderizarCubo = () => {
        if (!contenedorCubo) return;
        const esMovil = window.matchMedia('(max-width: 900px)').matches;
        const medida = esMovil ? '52px' : '124px';
        crearCubo3D('contenedorCuboLogin', medida);
    };

    renderizarCubo();

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(renderizarCubo, 180);
    });

    // 2. Mostrar / Ocultar contraseña
    if (btnTogglePass && inputPass) {
        btnTogglePass.addEventListener('click', () => {
            const esPassword = inputPass.getAttribute('type') === 'password';
            inputPass.setAttribute('type', esPassword ? 'text' : 'password');
            if (iconOpen && iconClosed) {
                iconOpen.style.display = esPassword ? 'none' : 'block';
                iconClosed.style.display = esPassword ? 'block' : 'none';
            }
        });
    }

    // 3. Validación estricta, feedback de carga y prevención de doble envío
    if (form && btnSubmit) {
        const inputEmail = document.getElementById('email');

        form.addEventListener('submit', (e) => {
            const emailVal = inputEmail ? inputEmail.value.trim() : '';
            const passVal = inputPass ? inputPass.value.trim() : '';

            if (!emailVal || !passVal || !form.checkValidity()) {
                e.preventDefault();
                if (inputEmail && !emailVal) {
                    inputEmail.value = '';
                    inputEmail.focus();
                } else if (inputPass && !passVal) {
                    inputPass.value = '';
                    inputPass.focus();
                }
                form.reportValidity();
                return;
            }

            // Evita doble envío si ya se está procesando
            if (btnSubmit.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }

            btnSubmit.dataset.submitting = 'true';
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Verificando acceso...';
        });
    }

})();
