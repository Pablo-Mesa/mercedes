# Solver App

Solver App es una aplicación web para la gestión operativa de riders, grupos, turnos, tarifas, producción y asistencias. Ofrece una interfaz web administrativa y operativa, además de una API móvil para la APK.

El sistema mantiene actualizadas sin recargas manuales las vistas de **Dashboard**, **Producción** y **Asistencias** mediante Server-Sent Events (SSE) y la API `EventSource` del navegador. Hay flujos SSE adicionales para producción de riders e invitados.

> **Estado declarado:** En Producción / Endurecido (Hardened). Esta descripción documenta controles presentes en el código; cada despliegue debe verificar también su configuración de Apache, HTTPS, PHP y base de datos.

## Arquitectura y tecnologías

- **Backend:** PHP 8.0 o posterior, MySQL y PDO.
- **Frontend:** HTML5, CSS3 y JavaScript vanilla.
- **Tiempo real:** Server-Sent Events (SSE).
- **Entorno local:** WAMP.
- **Producción:** Hosting tradicional con Apache y HTTPS.

### Capas

El punto de entrada web es `index.php`, que resuelve las rutas y delega en los controladores. El flujo depende del caso de uso: los controladores coordinan la solicitud, invocan servicios cuando existe lógica de negocio compartida y acceden a datos mediante modelos y, en los casos que lo requieren, repositorios. Finalmente, el controlador renderiza una vista o devuelve JSON/SSE.

```mermaid
flowchart LR
    subgraph Navegador [Cliente Web]
        UI[Vistas: Dashboard / Producción / Asistencias]
        ES[API EventSource JS]
    end

    subgraph Servidor [Backend PHP]
        SSE[Helper SSE / Stream]
        DB[(MySQL)]
    end

    ES <-->|Conexión persistente HTTP| SSE
    SSE -->|Consulta cambios| DB
    SSE -.->|Envía eventos en tiempo real| ES
    ES -->|Actualiza DOM sin recargar| UI
```

No todos los módulos atraviesan cada capa: algunas operaciones existentes usan modelos directamente desde el controlador. Los endpoints de la APK se enrutan hacia controladores API y no dependen de la sesión web.

### Acceso web y API móvil

- **Web:** autenticación mediante sesión PHP. El Front Controller habilita modo estricto y cookies únicamente, con `HttpOnly` y `SameSite=Lax`; el atributo `Secure` se activa cuando la solicitud usa HTTPS. La sesión se regenera al iniciar sesión.
- **API para APK:** autenticación stateless con tokens enviados como `Authorization: Bearer <token>`. Los tokens se almacenan como hashes en la base de datos. Las rutas `api/*` quedan fuera del middleware CSRF web.

## Estructura principal

Mapa resumido del flujo activo; se omiten instaladores y archivos históricos.

```text
.
├── app/
│   ├── repositories/       # Acceso especializado a datos
│   └── services/           # Casos de uso, asistencia, correo y PDF
├── cli/                    # Tareas operativas ejecutables por CLI
├── config/                 # Configuración de conexión y esquema de referencia
├── controllers/            # Controladores web y API
├── helpers/                # Subidas, SSE y utilidades compartidas
├── libs/dompdf/            # Renderizado de documentos PDF
├── models/                 # Entidades y acceso a datos
├── public/
│   ├── assets/icons/       # Iconos de turnos
│   ├── css/
│   ├── images/
│   ├── js/                 # Interfaz, AJAX y clientes SSE
│   └── uploads/
│       ├── grupos/
│       └── riders/
├── storage/backups_pdf/    # Salidas PDF generadas
├── test/                   # Pruebas
├── views/
│   ├── asistencias/        # Vistas administrativas
│   ├── auth/               # Activación de cuentas
│   ├── aboutdev/
│   ├── components/         # Componentes compartidos
│   ├── configuraciones/
│   ├── grupos/
│   ├── herramientas/
│   ├── invitados/
│   ├── layouts/
│   ├── pdfs/               # Plantillas para documentos PDF
│   ├── produccion/
│   ├── riders/
│   ├── rider_asistencia/
│   ├── rider_produccion/
│   ├── tarifas/
│   ├── turnos/
│   └── usuarios/
├── .htaccess               # Reglas de acceso y Front Controller
├── index.php               # Entrada principal y router
└── login.php               # Compatibilidad; delega en index.php
```

## Modelo de Base de Datos

```mermaid
erDiagram
    %% Usuarios, Roles y Seguridad
    roles ||--o{ usuarios : "asigna rol"
    cargos ||--o{ usuarios : "asigna cargo"
    usuarios ||--o{ api_tokens : "genera"
    usuarios ||--o| riders : "perfil extendido"

    %% Operaciones y Estructura
    punto_control ||--o{ grupos : "ubica"
    grupos ||--o{ turnos : "define"
    usuarios ||--o{ rider_grupo : "pertenece a"
    grupos ||--o{ rider_grupo : "agrupa"

    %% Tarifas
    encabezado_tarifa ||--o{ detalles_tarifas : "contiene rangos"
    grupos ||--o{ grupo_encabezado_tarifa : "usa tarifario"
    encabezado_tarifa ||--o{ grupo_encabezado_tarifa : "aplica a"

    %% Asistencias y Producción
    usuarios ||--o{ asistencias : "registra (rider)"
    punto_control ||--o{ asistencias : "valida ubicacion"
    usuarios ||--o{ produccion : "realiza (rider)"
    acciones_rider ||--o{ produccion : "clasifica cobro"

    usuarios {
        int id PK
        string name
        string email UK
        int role_id FK
        int grupo_id
        int cargo_id FK
        boolean is_active
    }

    roles {
        int id PK
        string name
        string slug UK
    }

    cargos {
        int id PK
        string cargo
        string slug UK
    }

    api_tokens {
        bigint id PK
        int usuario_id FK
        char token_hash UK
        datetime expira_en
        datetime revocado_en
    }

    riders {
        int id PK
        string name
        string contacto
        int id_usuario FK
        boolean is_active
    }

    punto_control {
        int id PK
        string titulo
        decimal latitud
        decimal longitud
        int radio_metros
    }

    grupos {
        int id_grupo PK
        int id_punto_control FK
        string nombre
        boolean activo
    }

    rider_grupo {
        int id PK
        int rider_id FK
        int grupo_id FK
    }

    turnos {
        int id PK
        string turno
        time hora_inicio
        time hora_fin
        int id_grupo FK
    }

    encabezado_tarifa {
        int id_encabezado_tarifa PK
        string titulo
        boolean is_active
    }

    detalles_tarifas {
        int id PK
        int id_encabezado_tarifa FK
        decimal desde
        decimal hasta
        int costo
    }

    grupo_encabezado_tarifa {
        int id_grupo_encabezado PK
        int id_grupo FK
        int id_encabezado_tarifa FK
    }

    asistencias {
        int id PK
        int rider_id FK
        int grupo_id
        int turno_id
        date fecha
        time hora
        enum tipo
        int punto_control_id FK
    }

    acciones_rider {
        int id_accion PK
        string nombre
        string codigo
        boolean requiere_factura
    }

    produccion {
        int id PK
        datetime fecha_creacion
        int id_usuario
        int id_rider FK
        int id_detalle_tarifa
        int id_turno
        int id_grupo
        int id_accion FK
        decimal total_factura
        boolean rendicion
    }
```
    

## Requisitos

- PHP **8.0 o posterior**.
- Extensiones PHP **PDO MySQL** (`pdo_mysql`) y **Fileinfo**.
- MySQL compatible con el esquema oficial. El volcado de referencia fue generado con MySQL 8.4.7.
- Apache con `mod_rewrite` y permiso para aplicar reglas `.htaccess` (`AllowOverride`).
- Para producción: HTTPS y soporte del hosting para solicitudes SSE de larga duración sin buffering del proxy.
- Permisos de escritura del usuario de PHP únicamente en los directorios que la aplicación utiliza para subidas y generación de PDF.

La carga de imágenes activa utiliza Fileinfo y `getimagesize()`; no requiere GD en el código actual. GD puede habilitarse si se incorporan posteriormente operaciones de transformación de imágenes.

## Instalación local en WAMP

1. Coloca el proyecto en `C:\wamp64\www\mercedes`.
2. Inicia Apache y MySQL en WAMP. Verifica que `pdo_mysql` y `fileinfo` estén habilitadas.
3. Crea una base de datos vacía, por ejemplo `mercedes`, con `utf8mb4`.
4. Importa el esquema oficial `config/estructura_db_al_11-11-26` mediante phpMyAdmin o el cliente MySQL.

   **Importante:** el archivo es un volcado que contiene `DROP TABLE IF EXISTS` y sentencias `INSERT`. Úsalo solamente para inicializar una base nueva/vacía después de revisar su contenido. No lo importes sobre una base existente ni como mecanismo de actualización de producción; realiza respaldos y migraciones controladas para esos casos.

   El patrón `config/estructura_db_*` está excluido de Git. Si el archivo no está disponible en una copia del repositorio, obtén el snapshot oficial por el canal autorizado antes de continuar.

5. Configura la conexión. `Database.php` acepta variables de entorno, que tienen prioridad, y como alternativa el archivo privado `config/local.php`, que no debe subirse a Git. Puedes crearlo con esta estructura y reemplazar todos los valores de ejemplo:

   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'dbname' => 'mercedes',
       'user' => 'USUARIO_MYSQL',
       'pass' => 'CONTRASENA_MYSQL',
       'charset' => 'utf8mb4',
       'app_url' => 'http://localhost',
       'ip_hmac_key' => 'PEGAR_AQUI_64_CARACTERES_HEXADECIMALES',
   ];
   ```

   No dejes los marcadores de ejemplo como valores reales. `MERCEDES_ENV=local` es opcional para desarrollo local; no lo configures en producción. Las variables disponibles son:

   | Variable de entorno | Clave en `config/local.php` | Uso |
   | --- | --- | --- |
   | `MERCEDES_DB_HOST` | `host` | Host MySQL |
   | `MERCEDES_DB_NAME` | `dbname` | Nombre de la base |
   | `MERCEDES_DB_USER` | `user` | Usuario MySQL |
   | `MERCEDES_DB_PASSWORD` | `pass` | Contraseña MySQL |
   | `MERCEDES_DB_CHARSET` | `charset` | Charset; usar `utf8mb4` |
   | `MERCEDES_APP_URL` | `app_url` | Origen del sitio, sin ruta |
   | `MERCEDES_IP_HMAC_KEY` | `ip_hmac_key` | Clave HMAC privada para el rate limiting |

   En WAMP local, `app_url` puede ser `http://localhost`. En producción debe ser el origen HTTPS, por ejemplo `https://tu-dominio.example`, sin subruta. Genera una clave HMAC distinta para cada entorno:

   ```sh
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Configúrala como `MERCEDES_IP_HMAC_KEY` o en `ip_hmac_key`. Debe contener 64 caracteres hexadecimales minúsculos. No reutilices la clave entre entornos ni la publiques.

6. Comprueba que el `.htaccess` raíz se aplica y visita `http://localhost/mercedes/`. Las rutas y recursos calculan el prefijo local automáticamente.
7. Configura una cuenta administrativa mediante el procedimiento autorizado del sistema. No asumas credenciales iniciales a partir del volcado de datos.

## Despliegue en hosting

1. Despliega la aplicación de forma que el `index.php` raíz y el `.htaccess` raíz formen parte del directorio servido por Apache. El Front Controller y los recursos públicos están configurados para funcionar desde ese punto.
2. Habilita `mod_rewrite`, permite `.htaccess` y conserva las reglas del repositorio. El `.htaccess` raíz deniega las carpetas enumeradas en sus reglas, pero no bloquea actualmente `cli/`, `libs/` ni `storage/`: configura el hosting para negar el acceso HTTP a `cli/` y `libs/`, y mueve `storage/` fuera del document root o deniega su acceso directo.
3. Crea la base MySQL y un usuario de aplicación con privilegios mínimos. Para una instalación nueva, inicializa la base vacía con el snapshot oficial descrito arriba. **No lo importes sobre datos existentes**, porque contiene sentencias destructivas y sentencias `INSERT`.
4. Configura las credenciales mediante variables de entorno del hosting o `config/local.php` fuera del control de versiones. Establece `MERCEDES_APP_URL` con el origen HTTPS y una `MERCEDES_IP_HMAC_KEY` nueva.
5. Habilita HTTPS. Verifica que las cookies de sesión salgan con `Secure`, `HttpOnly` y `SameSite=Lax`.
6. Da permisos de escritura solo a los directorios necesarios: `public/uploads/`, `public/assets/icons/` y el destino activo de `storage/backups_pdf/`. No hagas escribibles `config/`, `controllers/`, `models/` ni el resto del código.
7. Prueba las rutas web, la autenticación Bearer de la APK y los flujos SSE desde el dominio. El proxy o hosting debe permitir las conexiones SSE y no almacenar en buffer los eventos.

La API conserva el prefijo `/mercedes` cuando se instala bajo esa ruta en WAMP; en el dominio raíz se sirve desde `/api`. Actualiza por separado la URL del servidor configurada en la APK.

## 🛡️ Estado de Madurez y Auditoría de Seguridad

**Clasificación: En Producción / Endurecido (Hardened).**

Controles presentes en el código activo:

- **Base de datos:** conexión PDO con excepciones y `PDO::ATTR_EMULATE_PREPARES = false`. Las consultas parametrizadas usan `prepare()`/`execute()`; las consultas constantes sin parámetros pueden ejecutarse directamente con PDO.
- **CSRF y métodos HTTP:** tokens aleatorios asociados a la sesión se validan en los POST de la aplicación web. Las acciones de escritura de la interfaz usan POST; las mutaciones heredadas por GET se migraron a POST o se deshabilitaron. Las rutas API `api/*` conservan su autenticación Bearer y no pasan por el middleware CSRF web.
- **Subida de imágenes:** `UploadHelper` centraliza la validación de PNG/JPEG/WebP, MIME, tamaño (máximo 5 MB), dimensiones y nombres aleatorios para imágenes de riders, grupos y turnos. Los `.htaccess` de `public/uploads/` y `public/assets/icons/` bloquean la ejecución de extensiones PHP.
- **Autenticación y fuerza bruta:** el login web y el login API reutilizan el control de intentos almacenado en `api_login_intentos`: bloqueo por 5 intentos por correo o 20 por IP en una ventana de 15 minutos. Los endpoints públicos de borrado de Riders y Turnos están deshabilitados al no existir acciones correspondientes en la interfaz activa.
- **Protección del código:** el `.htaccess` raíz deniega el acceso web a las carpetas de código listadas en sus reglas y a ciertas extensiones sensibles, y dirige las rutas de la aplicación al Front Controller. No bloquea actualmente `cli/`, `libs/` ni `storage/`; restringe estas rutas en el hosting antes de exponer la aplicación.

La efectividad en producción también depende de la configuración real de Apache, HTTPS, permisos de archivos, variables de entorno y reglas del proxy. Verifica estos puntos en cada hosting; este README no representa una certificación externa del entorno.

### Mantenimiento

Los instaladores automáticos antiguos y los flujos heredados no forman parte del procedimiento soportado. No los ejecutes para desplegar Solver App. El despliegue documentado es manual y utiliza el esquema oficial únicamente para inicializar una base de datos nueva.
