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
    Browser[Navegador o cliente móvil] -->|Solicitud HTTP| Front[index.php<br/>Front Controller]
    Front --> Controllers[Controladores web y API]
    Controllers -->|Cuando aplica| Services[Servicios]
    Controllers -->|Acceso directo en algunos casos| Models[Modelos]
    Services --> Models
    Services --> Repositories[Repositorios<br/>cuando aplica]
    Models --> DB[(MySQL)]
    Repositories --> DB
    Controllers -->|HTML| Views[Vistas]
    Views --> Browser
    Controllers -->|JSON o SSE| Browser
    Browser -->|EventSource| Streams[Endpoints SSE]
    Streams --> Services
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

## Módulos y acceso

Las rutas web requieren sesión y los controladores aplican restricciones por rol y, en algunos módulos, por la configuración de herramientas habilitadas.

- **Administrador (`admin`):** dashboard, gestión administrativa y acceso a los reportes semanales. También puede gestionar el punto de control y las herramientas disponibles.
- **Operaciones (`operaciones`):** gestión de producción y consulta/gestión de asistencias, con alcance de empresa según la sesión y el módulo.
- **Rider (`rider`):** consulta de su producción y uso del módulo de asistencias.
- **Invitado (`invitado`):** acceso a la vista de producción de riders.
- **Autenticación:** inicio y cierre de sesión, activación de cuentas de rider y recuperación/restablecimiento de contraseña por correo.
- **API móvil:** endpoints de autenticación con token Bearer, producción, asistencias y empresas. La API devuelve respuestas HTTP/JSON; sus solicitudes no usan la sesión web.
- **Tiempo real:** hay streams SSE para módulos como dashboard, producción y asistencias, además de flujos de producción para riders, invitados y la API.
- **PDF:** existe generación de reportes de producción y una tarea CLI para generar respaldos PDF.

La disponibilidad de módulos puede depender de la configuración de herramientas de la aplicación.

## Módulo destacado: resumen semanal

El resumen cubre de **lunes a domingo** y está disponible para el rol `admin` cuando la herramienta correspondiente está habilitada.

1. **Resumen por empresa (`resumen-semanal/empresas`):** consolida por empresa/grupo los servicios de cada día y presenta el total a facturar sobre el 100% de la producción.
2. **Liquidación a riders (`resumen-semanal/riders`):** desglosa la producción por rider y empresa. Aplica una retención del 20% y calcula el neto a pagar como el 80%; presenta totales y subtotales consolidados.
3. **Detalle en dos niveles:** desde la liquidación se abre el resumen diario de lunes a domingo; desde un día se consultan los servicios puntuales mediante `resumen-semanal/detalle-dia`, que devuelve JSON.

```mermaid
flowchart LR
    Produccion[Producción de la semana<br/>Lunes a domingo] --> Empresa[Resumen por empresa/grupo]
    Empresa --> Facturacion[Servicios diarios y total<br/>a facturar: 100%]
    Produccion --> Rider[Liquidación por rider y empresa]
    Rider --> Retencion[Retención: 20%]
    Rider --> Neto[Neto a pagar: 80%]
    Rider --> Dias[Modal: resumen diario<br/>Lunes a domingo]
    Dias --> Detalle[Selección de un día]
    Detalle --> Servicios[Detalle puntual de servicios<br/>JSON: resumen-semanal/detalle-dia]
```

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
