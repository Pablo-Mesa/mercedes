# Solver App

Solver App es una aplicación web para la gestión de producción de riders, empresas, tarifas, turnos y asistencias. Incluye una interfaz web por roles y una API HTTP/JSON para la aplicación móvil Solver Mobile.

## Stack y arquitectura

- **Backend:** PHP nativo 8.0 o posterior, organizado principalmente con controladores y modelos, con servicios y repositorios en los casos que los requieren.
- **Persistencia:** MySQL mediante PDO. La compatibilidad con MariaDB depende de la versión y del esquema utilizado.
- **Zona horaria:** `America/Asuncion`.
- **Frontend:** HTML, CSS y JavaScript; los scripts de `public/js/` gestionan interacciones, solicitudes asíncronas y clientes SSE.
- **Actualizaciones en tiempo real:** Server-Sent Events (SSE) para los flujos que exponen streams.
- **Reportes:** generación de documentos PDF mediante Dompdf, con un servicio y una tarea operativa ejecutable por CLI.

`index.php` actúa como Front Controller y resuelve las rutas web, los endpoints de la API y los streams. No todos los casos de uso atraviesan las mismas capas: algunos controladores usan servicios y repositorios, mientras que otros interactúan directamente con modelos. Según el caso, la respuesta es una vista HTML, JSON o un stream SSE.

```mermaid
flowchart TD
    Browser["Browser / Móvil"] --> Front["index.php (Front Controller)"]
    Front --> Controllers["Controladores Web y API"]
    Controllers --> Services["Servicios"]
    Controllers --> Repositories["Repositorios"]
    Controllers --> Models["Modelos"]
    Services --> DB["MySQL"]
    Repositories --> DB
    Models --> DB
    Controllers --> Views["Vistas HTML"]
    Controllers --> JSON["JSON"]
    Controllers --> SSE["Streams SSE"]
    Views --> Browser
    JSON --> Browser
    SSE --> Browser
```

### Estructura principal

Árbol resumido de las capas de aplicación:

```text
.
├── app/
│   ├── repositories/
│   └── services/
├── cli/
├── config/
│   └── Database.php
├── controllers/
├── helpers/
├── models/
├── public/
│   ├── css/
│   └── js/
├── views/
│   ├── asistencias/
│   ├── auth/
│   ├── layouts/
│   ├── produccion/
│   ├── resumen_semanal/
│   ├── rider_asistencia/
│   └── rider_produccion/
└── index.php
```

## Contexto global

El topbar conserva en sesión el contexto activo compuesto por el **Ejercicio fiscal (`anio`)** y el **Punto de Control activo (`punto_control_id`)**. El rol `admin` puede seleccionar ambos valores; el rol `operaciones` queda limitado al Punto de Control derivado de su empresa/grupo asignado.

- Al cambiar el contexto, el topbar realiza `POST /contexto/actualizar`.
- `public/js/core.js` distribuye el evento reactivo `solver:contexto-cambiado` a catálogos, operación, asistencias, resumen semanal y dashboard.
- Catálogos, producción, asistencias y reportes actualizan sus filtros en cascada conforme al Ejercicio y al Punto de Control vigentes.
- Las consultas y streams del rol `operaciones` permanecen aislados por su empresa/grupo asignado.

## Módulos y acceso

Las rutas web requieren sesión y los controladores aplican restricciones por rol y, en algunos módulos, por la configuración de herramientas habilitadas.

- **Administrador (`admin`):** dashboard mensual, catálogos jerárquicos, usuarios/riders, producción, asistencias y reportes semanales.
- **Operaciones (`operaciones`):** producción, control de asistencias y administración operativa de riders dentro de su empresa/grupo asignado.
- **Rider (`rider`):** consulta de producción y marcación de asistencia.
- **Invitado (`invitado`):** rol existente en la matriz de acceso.
- **Autenticación:** inicio y cierre de sesión, activación de cuentas de rider y recuperación/restablecimiento de contraseña por correo.
- **API móvil:** HTTP/JSON con autenticación mediante tokens Bearer. Los registros se mantienen en `api_tokens` y los intentos de inicio de sesión en `api_login_intentos`.
- **Tiempo real:** streams SSE vigentes en `dashboard/stream`, `produccion/stream` y `asistencias/stream`, además de streams asociados a producción de riders, invitados y API.
- **Utilidades administrativas:** `board_populating_machine.php` es una herramienta interna para poblar datos de prueba en la tabla `produccion`.

### Flujo operativo por roles

```mermaid
flowchart TD
    Admin["Usuario Administrador"] --> Punto["Punto de Control"]
    Punto --> Empresa["Empresa"]
    Empresa --> Turno["Turno"]
    Turno --> Tarifa["Tarifa"]

    Operaciones["Usuario Operaciones"] --> ProduccionOper["Producción"]
    Operaciones --> AsistenciasOper["Asistencias (monitor)"]
    Operaciones --> RidersOper["Riders (monitor, registro, activación)"]

    Riders["Usuario Riders"] --> ProduccionRider["Producción"]
    Riders --> AsistenciaRider["Marcar Asistencia"]
```

## Catálogos jerárquicos

La configuración vigente sigue una jerarquía **Punto de Control -> Empresa (`grupos`) -> Turno (`turnos`) -> Tarifa**. Las tarifas tienen encabezado en `encabezado_tarifa`, líneas en `detalles_tarifas` y asignación por empresa/grupo en `grupo_encabezado_tarifa`.

## Operación

- **Producción:** vista por tarjetas y tabla; permite carga rápida, actualización de rendición mediante AJAX y detalle de producción por rider. Los datos pueden cambiar en vivo por SSE.
- **Control de Asistencias:** registra entrada y salida con geolocalización; la entrada se valida contra el radio configurado del Punto de Control mediante distancia Haversine. Considera turnos nocturnos con cruce de medianoche y puede cerrar automáticamente jornadas previas pendientes antes de una nueva marcación.
- **Riders:** usa los usuarios vigentes con rol `rider` y su vínculo `rider_grupo`.
- **Dashboard Mensual:** presentación responsiva por mes y empresa, acotada al Ejercicio y al Punto de Control activos; puede actualizarse en tiempo real mediante SSE.

## Módulo destacado: resumen semanal

El resumen cubre de **lunes a domingo** y está disponible para el rol `admin` cuando la herramienta correspondiente está habilitada.

1. **Resumen por empresa (`resumen-semanal/empresas`):** consolida por empresa/grupo los servicios de cada día y presenta el total a facturar sobre el 100% de la producción.
2. **Liquidación a riders (`resumen-semanal/riders`):** desglosa la producción por rider y empresa. Aplica una retención del 20% y calcula el neto a pagar como el 80%; presenta totales y subtotales consolidados.
3. **Detalle en dos niveles:** desde la liquidación se abre el resumen diario de lunes a domingo; desde un día se consultan los servicios puntuales mediante `resumen-semanal/detalle-dia`, que devuelve JSON.

```mermaid
flowchart TD
    Produccion["Producción semanal"] --> Empresa["Resumen por Empresa (100% a facturar)"]
    Produccion --> Liquidacion["Liquidación a Riders (Retención 20% / Neto 80%)"]
    Empresa --> Modal["Modal resumen diario (Lun-Dom)"]
    Liquidacion --> Modal
    Modal --> Detalle["Detalle puntual JSON (resumen-semanal/detalle-dia)"]
```

## Seguridad

- Las solicitudes web POST están protegidas con `CsrfProtection`; la API móvil usa tokens Bearer y no depende de la sesión PHP.
- Los controladores restringen el acceso por rol y vigilan la pertenencia a sede/Punto de Control y empresa/grupo.
- Los datos cargados se limitan según el tipo y el tamaño autorizado de cada archivo.
- El frontend usa `window.escapeHtml` de `public/js/core.js` para sanitizar contenido dinámico frente a XSS.
- Las sesiones web usan cookies únicamente, con `HttpOnly`, `SameSite=Lax`, y `Secure` cuando la conexión es HTTPS.

## Requisitos y configuración básica

- PHP 8.0 o posterior con el controlador PDO para MySQL habilitado.
- Servidor MySQL; la aplicación establece su conexión mediante PDO.
- Apache con `mod_rewrite` y autorización para aplicar las reglas `.htaccess`.
- La aplicación establece la zona horaria `America/Asuncion`.

`config/Database.php` obtiene la configuración de variables de entorno y, si están disponibles, de `config/local.php`. Las variables de entorno tienen prioridad:

| Variable | Propósito |
| --- | --- |
| `MERCEDES_DB_HOST` | Host de la base de datos |
| `MERCEDES_DB_NAME` | Nombre de la base de datos |
| `MERCEDES_DB_USER` | Usuario de la base de datos |
| `MERCEDES_DB_PASSWORD` | Contraseña de la base de datos |
| `MERCEDES_DB_CHARSET` | Charset de la conexión; normalmente `utf8mb4` |
| `MERCEDES_APP_URL` | URL base de la aplicación |
| `MERCEDES_IP_HMAC_KEY` | Clave privada usada por los flujos que requieren HMAC de IP |

El archivo `config/local.php`, si se usa, debe permanecer privado y fuera del control de versiones. En entornos no locales, la URL de la aplicación debe ser HTTPS. No incluyas credenciales ni claves reales en este README.

## Instalación básica

1. Despliega el proyecto en un servidor con los requisitos anteriores y configura Apache para que aplique el `.htaccess` del proyecto.
2. Prepara la base MySQL y el esquema de la aplicación mediante el procedimiento autorizado para el entorno. Este README no prescribe la importación de un volcado ni una estrategia de migración.
3. Configura las variables de entorno de conexión, o el archivo privado `config/local.php`.
4. Configura `MERCEDES_APP_URL` de acuerdo con el entorno. El código calcula la ruta base para instalaciones en la raíz del dominio y para el uso local bajo `/mercedes`.
5. Habilita HTTPS en los entornos publicados y verifica que Apache aplique las reglas de reescritura.
