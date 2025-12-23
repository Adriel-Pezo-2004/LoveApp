# LoveApp — Documentación técnica exhaustiva

Última actualización: 22-11-2025

Propósito de este documento: describir en detalle la arquitectura, el código fuente y los flujos críticos de la app `LoveApp`. Está pensada para desarrolladores que van a mantener, desplegar o mejorar el proyecto.

Tabla de contenidos
- Resumen y arquitectura
- Requisitos y dependencias
- Estructura del repositorio (por carpetas y archivos relevantes)
- API: endpoints, contrato, ejemplos y seguridad
- App (frontend / administración): páginas, JS y flujos
- Generación de PDF: código, flujo de datos y recomendaciones
- Base de datos: esquema (tablas, columnas), triggers y procedimientos
- Configuración y despliegue local
- Debugging y problemas comunes
- Recomendaciones de refactor y roadmap técnico
- Anexos: comandos útiles, cURL y pruebas

---

Resumen y arquitectura
----------------------
LoveApp es una aplicación PHP server-rendered con endpoints REST (dentro de `api/`) y una interfaz administrativa bajo `app/`. La generación de documentos se realiza con TCPDF (librería PHP). La persistencia de datos es MariaDB/MySQL.

Arquitectura resumida:
- Browser ⇄ `app/` (páginas PHP/JS) — interfaz de administración.
- `app/` consume `api/*` para operaciones CRUD (fetch + JWT auth).
- `config/database.php` provee la conexión PDO a la base de datos.
- PDF: generador implementado en `app/facturas/facturas.php` (handler) y en `app/facturas/generar_pdf.php` (duplicado).

Requisitos y dependencias
-------------------------
- PHP 7.4+ (8.x recomendado) con extensiones PDO/MySQL.
- Composer (dependencias en `vendor/`).
- XAMPP o similar (Apache + MySQL/MariaDB).
- Librerías notables:
  - `tecnickcom/tcpdf` — generación de PDF.
  - JWT library (dependiendo de `vendor/` — gestionar tokens en `api/login.php`).
  - Slim / apitoolkit (en `vendor/` — si se usa para enrutamiento/bootstrapping).

Instalación (rápida):
```powershell
cd C:\xampp\htdocs\loveapp
composer install
# instalar TCPDF si no está
composer require tecnickcom/tcpdf
```

Estructura del repositorio (resumen por carpeta)
------------------------------------------------
- `api/` — Endpoints REST que devuelven JSON y realizan operaciones contra la DB.
  - `clientes.php`, `servicios.php`, `facturas.php`, `empresa.php`, `login.php`, `register.php`, `dashboard.php`, `openapi.php`, `openapi.yaml`, `docs.php`.
- `app/` — Interfaz web y páginas PHP para administración.
  - `login.html`, `sidebar.php`.
  - Subcarpetas: `clientes/`, `dashboard/`, `facturas/`, `servicios/`.
  - `app/facturas/facturas.php` — página principal de facturas que incluye JS y, actualmente, un handler de generación de PDF cuando se recibe `?codigo_factura=`.
  - `app/facturas/generar_pdf.php` — versión separada para generación de PDF (duplicada).
- `config/` — Configuración y bootstrap de la API.
  - `database.php` — clase de conexión PDO.
  - `apitoolkit_bootstrap.php` — bootstrap para el toolkit/ Slim (enrutamiento, middleware).
- `vendor/` — dependencias Composer.
- `base.sql` — script SQL con esquema, triggers y procedimientos almacenados.

API — detalle completo
----------------------
Nota: el API está orientado a usarse desde `app/` y por herramientas externas (Postman/cURL). La autenticación central es JWT.

Formato general de respuestas JSON
- Respuesta exitosa:
  ```json
  { "success": true, "data": <obj|array>, "message": "opcional" }
  ```
- Respuesta con error:
  ```json
  { "success": false, "error": "mensaje", "code": 400 }
  ```

Autenticación
- `api/login.php` recibe credenciales y responde con { token: "<JWT>" }.
- Las llamadas protegidas deben incluir header:
  `Authorization: Bearer <token>`

Endpoints clave (contratos y ejemplos)
- `api/login.php` (POST)
  - Body: { username, password } (o email/ruc y password según implementación)
  - Respuesta: { token }

- `api/clientes.php`
  - GET: lista de clientes (opcionalmente paginada).
  - GET ?ruc_cliente=... : obtener cliente por RUC.
  - POST: crear cliente { ruc_cliente, razon_social }.
  - PUT/PATCH: actualizar (según implementación).

- `api/servicios.php`
  - CRUD para servicios. Campos: `codigo_servicio`, `nombre_servicio`, `descripcion_servicio`, `precio`, `categoria`.

- `api/empresa.php`
  - GET: devuelve datos de la empresa (nombre, ruc, direccion) usados en PDF header.

- `api/facturas.php` (más importante — contrato resumido):
  - GET (sin params): lista de facturas (por defecto, facturas del día).
    - Headers: `Authorization`.
    - Respuesta: array de facturas con campos al menos: `codigo_factura`, `fecha`, `ruc_cliente`, `razon_social`, `ruc_empresa`.
  - GET `?codigo_factura=NNN`:
    - Devuelve la cabecera de la factura (JSON con campos como `codigo_factura`, `fecha`, `ruc_cliente`, `razon_social`, `ruc_empresa`, `nombre_empresa`, `direccion_empresa`, `serie`, `folio`, `serie_folio`).
  - GET `?detalles_factura=NNN` (llamado desde JS `verDetalles()`):
    - Devuelve array de detalles: `{ id_factura, nombre_servicio, cantidad, precio_unitario, costo_total }`.
  - POST (crear factura):
    - Body JSON: { fecha, ruc_cliente, ruc_empresa }
    - Respuesta: success + nuevo `codigo_factura` o error.
  - DELETE (eliminar factura):
    - Body JSON: { codigo_factura }
    - Respuesta: success/failed.
  - Detalles (POST/DELETE) con `?detalle=true` en query: crear/eliminar detalle de factura.

Ejemplos cURL
- Obtener cabecera de factura:
```bash
curl -H "Authorization: Bearer <TOKEN>" "http://localhost/loveapp/api/facturas.php?codigo_factura=123"
```
- Obtener detalles de factura:
```bash
curl -H "Authorization: Bearer <TOKEN>" "http://localhost/loveapp/api/facturas.php?detalles_factura=123"
```
- Crear detalle (POST):
```bash
curl -X POST "http://localhost/loveapp/api/facturas.php?detalle=true" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"id_factura":"DET001","codigo_factura":123,"codigo_servicio":"S001","cantidad":2}'
```

App — páginas y lógica JS (detallado)
-----------------------------------
`app/facturas/facturas.php` — página central
- Estructura:
  - HTML y estilos embebidos para la UI.
  - Include de `../sidebar.php` para la navegación lateral.
  - Varias secciones: Crear factura, Listar facturas, Buscar factura, Detalles, Eliminar factura.
  - Scripts JS integrados con funciones principales:
    - `listarFacturas()` — GET a `api/facturas.php` y renderiza la tabla `#tablaFacturas`.
    - `buscarFactura()` — GET a `api/facturas.php?codigo_factura=...`; ahora renderiza resultados en `#resultadoBusqueda` y agrega un botón `Exportar PDF` con `href="?codigo_factura=<id>"`.
    - `verDetalles(codigoFactura)` — GET `api/facturas.php?detalles_factura=...` y llena `#tablaDetalles`.
    - `agregarDetalle()` — POST a `api/facturas.php?detalle=true` con JSON para añadir un detalle.
    - `eliminarDetalle()` — DELETE a `api/facturas.php?detalle=true` para borrar un detalle.

Interacción front → API
- El frontend añade header `Authorization: Bearer ${token}` (token obtenido en `localStorage.jwt_token` tras login).
- Las respuestas JSON se muestran en `<pre>` o `<div>` según la sección.

Generación de PDF (implementación actual)
----------------------------------------
Dónde está: la lógica está integrada en `app/facturas/facturas.php` al principio del archivo: si se detecta `$_GET['codigo_factura']` la página ejecuta el generador PDF y sale.

Resumen del flujo de generación:
1. `app/facturas/facturas.php?codigo_factura=123` — la misma página detecta el GET y entra en modo PDF.
2. Incluye `vendor/autoload.php` y `config/database.php`.
3. Obtiene la cabecera de la factura usando la SELECT (unión de `factura_cabecera`, `cliente`, `empresa`) que calcula `serie` y `folio` con `SUBSTRING_INDEX`.
4. Obtiene los detalles con `sp_LeerDetallesPorFactura(:codigo_factura)` (procedimiento almacenado) o con una consulta equivalente.
5. Construye el PDF con `FacturaPDF extends TCPDF` — Header (nombre empresa, dirección, RUC), cuerpo (tabla de detalles), totales (subtotal, IGV 18%), importe en letras (función placeholder), QR (con `write2DBarcode`) y representación impresa.
6. Emite el PDF en navegador con `$pdf->Output('factura-<serie_folio>.pdf','I')` y hace `exit;`.

Notas técnicas y problemas detectados
- Duplicación: existe también `app/facturas/generar_pdf.php` con código similar — mantener una sola fuente de verdad.
- Seguridad: el handler PDF actual no valida JWT; cualquiera que conozca la URL y el `codigo_factura` puede abrir el PDF. Mover a `api/` y validar token/permiso.
- Dependencias: TCPDF requiere instalación por Composer y puede necesitar la extensión `mbstring` activa en PHP.

Base de datos — esquema detallado
--------------------------------
El repositorio incluye `base.sql`. A continuación se resume el esquema y objetos importantes (extraídos de `base.sql`):

Tablas principales
- `clientes`:
  - `ruc_cliente` varchar(20) NOT NULL PRIMARY KEY
  - `razon_social` varchar(100) NOT NULL

- `empresa`:
  - `ruc_empresa` varchar(20) NOT NULL PRIMARY KEY
  - `nombre_empresa` varchar(100) NOT NULL

- `servicios`:
  - `codigo_servicio` varchar(6) NOT NULL PRIMARY KEY
  - `nombre_servicio` varchar(100) NOT NULL
  - `descripcion_servicio` varchar(100) NOT NULL
  - `precio` decimal(10,2) NOT NULL
  - `categoria` varchar(20) NOT NULL

- `factura` (cabecera):
  - `codigo_factura` int(15) NOT NULL PRIMARY KEY AUTO_INCREMENT
  - `fecha` date NOT NULL
  - `ruc_cliente` varchar(20) NOT NULL (FK → `clientes`)
  - `ruc_empresa` varchar(20) NOT NULL (FK → `empresa`)

- `detalle_factura`:
  - `id_factura` varchar(10) NOT NULL PRIMARY KEY
  - `codigo_servicio` varchar(6) NOT NULL (FK → `servicios`)
  - `codigo_factura` int(15) NOT NULL (FK → `factura`)
  - `cantidad` int(5) NOT NULL
  - `costo_total` decimal(10,2) NOT NULL

Triggers (automatizan cálculos)
- `tr_CalcularCostoTotalDetalle_INSERT` (BEFORE INSERT on `detalle_factura`):
  - Obtiene `precio` de `servicios` y calcula `NEW.costo_total = NEW.cantidad * v_precio`.
- `tr_CalcularCostoTotalDetalle_UPDATE` (BEFORE UPDATE):
  - Recalcula `costo_total` cuando se actualiza `cantidad` o `codigo_servicio`.
- `tr_EvitarAutoFactura` (BEFORE INSERT on `factura`):
  - Evita insertar una factura si `ruc_cliente = ruc_empresa` (lanza SIGNAL SQLSTATE '45000').

Procedimientos almacenados relevantes
- `sp_LeerDetallesPorFactura(p_codigo_factura)` — devuelve: `d.id_factura, s.nombre_servicio, d.cantidad, s.precio AS precio_unitario, d.costo_total`.
- `sp_LeerFacturaCompleta(p_codigo_factura)` — (si existe) devuelve cabecera completa (según implementación previa).
- `sp_CrearFactura(p_fecha, p_ruc_cliente, p_ruc_empresa, OUT p_codigo_factura_nuevo)` — inserta cabecera y devuelve id.
- `sp_AgregarDetalleFactura(p_id_factura, p_codigo_factura, p_codigo_servicio, p_cantidad)` — inserta detalle (trigger calcula `costo_total`).
- `sp_EliminarFacturaCascada(p_codigo_factura)` — elimina detalles y cabecera en transacción.

Configuración y despliegue local
--------------------------------
1. Instalar XAMPP y arrancar Apache y MySQL.
2. Colocar este repositorio en `C:\xampp\htdocs\loveapp`.
3. Importar base de datos:
```powershell
mysql -u root -p < base.sql
```
4. Composer:
```powershell
composer install
composer require tecnickcom/tcpdf
```
5. Revisar `config/database.php` y ajustar credenciales (`host`, `dbname`, `user`, `pass`).
6. Asegurar que `vendor/autoload.php` está disponible y que `config/apitoolkit_bootstrap.php` carga correctamente.

Variables de entorno y configuración recomendada
- Mantener credenciales de BD fuera del control de versiones. Usar `.env` o variables del servidor y leerlas en `config/database.php`.
- Parámetros sugeridos en `config/database.php`:
  - DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET=utf8mb4

Debugging y problemas comunes
----------------------------
- Página en blanco al abrir `facturas.php?codigo_factura=...`:
  - Habilita mostrar errores en PHP (`display_errors = On` o revisión de logs `xampp/apache/logs/error.log`).
  - Verifica que `vendor/autoload.php` existe y TCPDF está instalado.
  - Comprueba que la consulta a la DB devuelve filas para el `codigo_factura` dado.
- 401 en llamadas API desde el frontend:
  - Verifica `localStorage.jwt_token` en consola del navegador.
  - Confirma que el token no expiró y que la verificación del token en `api/*` está implementada.
- Errores SQL al importar `base.sql`:
  - Asegúrate de que la base `lovemark` exista o crea `CREATE DATABASE lovemark; USE lovemark;` antes de importar.

Recomendaciones de seguridad
---------------------------
- Validar autorización para cada recurso: el PDF y la información de facturas deben comprobar que el usuario/token tiene permiso para ver esa factura.
- Evitar exponer consultas o datos sensibles sin autenticación.
- Reemplazar `die()` por respuestas HTTP con códigos y logging.
- Usar HTTPS en producción.
- Limitar errores mostrados al usuario; loggear detalles en servidor.

Roadmap técnico y refactor sugerido
----------------------------------
Prioridad alta
- Mover la generación de PDF a un endpoint en `api/facturas_pdf.php`:
  - Validar JWT y permisos.
  - Devolver `Content-Type: application/pdf` y `Content-Disposition` apropiado.
  - Permitir `GET` con `codigo_factura` y opcional parámetros (vista/descarga).

Prioridad media
- Homogeneizar nombres de tablas y columnas entre SQL y código (reemplazar `cliente`/`clientes`, `factura`/`factura_cabecera`).
- Extraer funciones de construcción del PDF a una clase independiente (por ejemplo `src/Pdf/FacturaGenerator.php`) y usarla desde API.

Prioridad baja
- Añadir tests unit y de integración para endpoints críticos (`api/facturas.php`).
- Añadir una colección Postman/Insomnia y ejemplos automatizados.

Anexos — Comandos y ejemplos útiles
----------------------------------
- Comprobar token en consola del navegador:
```js
localStorage.getItem('jwt_token')
```
- cURL ejemplo: crear factura
```bash
curl -X POST "http://localhost/loveapp/api/facturas.php" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"fecha":"2025-11-22","ruc_cliente":"20123456789","ruc_empresa":"20456789123"}'
```
- Abrir PDF directamente:
```
http://localhost/loveapp/app/facturas/facturas.php?codigo_factura=123
```

---

Si quieres que guarde esta versión en `docs/DOCUMENTATION.md`, o que genere además:
- una colección Postman (`postman_collection.json`) con todos los endpoints,
- un endpoint `api/facturas/pdf.php` que implemente la propuesta de seguridad,
- o que documente línea por línea `app/facturas/facturas.php` y `app/facturas/generar_pdf.php` (explicando variables y llamadas SQL), lo hago ahora.

# LoveApp — Documentación del Código Fuente

Última actualización: 22-11-2025

Resumen: este documento describe las tres áreas principales del proyecto `LoveApp`: la API (`api/`), la aplicación (UI, `app/`) y la configuración (`config/`). Incluye endpoints, flujos importantes, instrucciones de prueba y recomendaciones.

**Contenido**
- Visión general
- Requisitos y dependencias
- API (endpoints, auth, ejemplos)
- App (páginas principales, JS, PDF)
- Config y base de datos
- Cómo probar / comandos útiles
- Riesgos y recomendaciones
- Próximos pasos sugeridos

**Visión general**
LoveApp es una aplicación PHP con una API REST y una interfaz web administrativa. Está pensada para correr en XAMPP (Apache + PHP) contra una base de datos MariaDB/MySQL. El código usa Composer para dependencias (autoload). La generación de PDFs se realiza con TCPDF.

**Requisitos y dependencias**
- PHP >= 7.4 / 8.x (según tu entorno). 
- Composer (gestión de dependencias). 
- Servidor web (Apache) y MySQL/MariaDB (XAMPP recomendado).
- Dependencias clave (en `vendor/`): JWT, TCPDF (`tecnickcom/tcpdf`), librerías PSR, Slim/apitoolkit.

Instalación rápida de dependencias:
```powershell
cd C:\xampp\htdocs\loveapp
composer install
# si falta TCPDF
composer require tecnickcom/tcpdf
```

**API** (`api/`)
Propósito: Exponer endpoints JSON para clientes, servicios, facturas, autenticación y documentación OpenAPI.

Archivos y responsabilidades principales:
- `api/login.php`: Autenticación. Recibe credenciales -> devuelve JWT. El frontend guarda `jwt_token` en `localStorage`.
- `api/register.php`: Registro (si aplica).
- `api/clientes.php`: CRUD/consultas de clientes.
- `api/servicios.php`: CRUD/consultas de servicios.
- `api/facturas.php`: Gestión de facturas y detalles.
  - GET sin parámetros: lista de facturas (por defecto, facturas de hoy).
  - GET `?codigo_factura=NNN`: devuelve cabecera de factura (JSON) — usado por la UI para búsqueda y previsualización.
  - POST (crear factura): body JSON { fecha, ruc_cliente, ruc_empresa }.
  - DELETE (eliminar factura): body JSON { codigo_factura }.
  - Detalles: llamadas con `?detalle=true` para POST/DELETE de detalles.
- `api/empresa.php`: Devuelve datos de la empresa (nombre, RUC, dirección).
- `api/dashboard.php`: Datos estadísticos para el panel.
- `api/openapi.php`, `api/openapi.yaml`: Especificación OpenAPI.

Autenticación:
- JWT en header `Authorization: Bearer <token>`; el frontend (JS) incluye este header en la mayoría de fetch.
- Si el token falta o es inválido, la API debe devolver 401.

Ejemplo cURL - Obtener factura (requiere token):
```bash
curl -H "Authorization: Bearer <TOKEN>" "http://localhost/loveapp/api/facturas.php?codigo_factura=1"
```

Ejemplo cURL - Crear factura:
```bash
curl -X POST "http://localhost/loveapp/api/facturas.php" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"fecha":"2025-11-22","ruc_cliente":"20123456789","ruc_empresa":"20456789123"}'
```

Respuesta esperada: JSON con la cabecera creada o con error. Manejo de errores: 4xx/5xx según caso.

**App (interfaz web)** (`app/`)
Propósito: CRUD y administración desde el navegador. Consume `api/`.

Estructura principal:
- `app/login.html`: formulario de inicio de sesión. Guarda JWT en `localStorage.jwt_token`.
- `app/sidebar.php`: menú lateral incluido en páginas.
- `app/clientes/clientes.php`: gestión de clientes (consume `api/clientes.php`).
- `app/servicios/servicios.php`: gestión de servicios (consume `api/servicios.php`).
- `app/dashboard/dashboard.php` + `dashboard.js`: panel con gráficas y llamadas a `api/dashboard.php`.
- `app/facturas/facturas.php`: página central de facturas — responsabilidades:
  - Listar facturas (`listarFacturas()` en JS) llamando a `api/facturas.php`.
  - Buscar factura por código (`buscarFactura()`), muestra resultado y botón "Exportar PDF" cuando encuentra factura.
  - Ver detalles (`verDetalles()`), agregar detalle (`agregarDetalle()`), eliminar detalle (`eliminarDetalle()`) — todas usan `api/facturas.php` (`?detalle=true`).
  - Lógica integrada de generación de PDF: la página detecta `GET['codigo_factura']` y, si está presente, ejecuta la lógica de generación de PDF (usa TCPDF y la conexión de `config/database.php`) y envía el PDF con `$pdf->Output(...,'I')`.
  - Nota: existe también `app/facturas/generar_pdf.php` con una implementación muy similar; actualmente la lógica primaria fue integrada dentro de `facturas.php`.

Flujos de interés:
- Exportar PDF: la UI abre `app/facturas/facturas.php?codigo_factura=<id>` en una nueva pestaña. La página emite el PDF si el parámetro está presente.
- Token: la UI necesita un JWT válido en `localStorage` para la mayoría de llamadas JS (añadido en el header `Authorization`). Si no existe, las llamadas a `api/` devolverán 401.

**Generación de PDF (detalles técnicos)**
- Implementación: clase `FacturaPDF extends TCPDF` incluida en `app/facturas/facturas.php` (Header, Footer, tablas, QR y totales).
- Datos: la cabecera se obtiene usando una SELECT que une `factura_cabecera`, `cliente` y `empresa`, calculando `serie` y `folio` con `SUBSTRING_INDEX`.
- Detalles: se obtienen con `sp_LeerDetallesPorFactura` (procedimiento almacenado en la base de datos) o consultas equivalentes.
- Salida: `$pdf->Output('factura-<serie_folio>.pdf','I')` y `exit;` para evitar renderizar HTML.

Recomendación: mover la generación de PDF a un endpoint separado `api/facturas_pdf.php` que valide JWT y devuelva `Content-Type: application/pdf` para separar responsabilidades y mejorar seguridad.

**Config** (`config/`)
- `config/database.php`: Clase `Database` que crea y devuelve conexión PDO. Se utiliza tanto en `api/` como en el handler de PDF. Verificar credenciales en este archivo.
- `config/apitoolkit_bootstrap.php`: Inicialización del toolkit/API (carga de `vendor/autoload.php`, middleware, configuración general). Revisa que carga correctamente y que las rutas/middlewares están activos.

**Base de datos y scripts**
- Archivo de esquema: `base.sql` (incluido en el repositorio). Contiene definiciones de tablas, triggers y procedimientos almacenados.
- Notas importantes del esquema:
  - Tablas: `clientes`, `detalle_factura`, `empresa`, `factura` (o `factura_cabecera` según export). Verifica la coincidencia entre nombres de tablas y consultas en el código.
  - Procedimientos: `sp_LeerDetallesPorFactura`, `sp_CrearFactura`, `sp_AgregarDetalleFactura`, `sp_EliminarFacturaCascada`, etc.
  - Triggers para cálculo de `costo_total` en `detalle_factura`.

Ejecutar SQL:
```powershell
mysql -u root -p lovemark < C:\xampp\htdocs\loveapp\base.sql
```

**Cómo probar (checklist rápido)**
1. Arranca XAMPP (Apache y MySQL).
2. Asegúrate de que la BD `lovemark` existe e importa `base.sql` si es necesario.
3. Instala dependencias: `composer install` y `composer require tecnickcom/tcpdf` si falta.
4. Abre la app en el navegador: `http://localhost/loveapp/app/facturas/facturas.php`.
5. Inicia sesión (si aplica) para obtener JWT; confirma con la consola: `localStorage.getItem('jwt_token')`.
6. Prueba:
   - Cargar facturas: botón "Cargar Facturas de Hoy".
   - Buscar factura: usar la sección Buscar (devolverá botón "Exportar PDF" si existe la factura).
   - Abrir directamente un PDF: `http://localhost/loveapp/app/facturas/facturas.php?codigo_factura=1` (ajusta 1 por un ID real).

**Comandos útiles**
- Instalar dependencias Composer:
```powershell
composer install
composer require tecnickcom/tcpdf
```
- Importar base de datos:
```powershell
mysql -u root -p lovemark < base.sql
```

**Riesgos y recomendaciones**
- Nombres de tablas inconsistentes (`factura` vs `factura_cabecera`, `clientes` vs `cliente`). Homogeneizar nombres.
- Duplicación de código para generar PDF (`generar_pdf.php` y handler en `facturas.php`) — consolidar en un solo lugar.
- Seguridad: el handler PDF actualmente no valida JWT; moverlo a un endpoint del API que valide token.
- Manejo de errores: evitar `die()` y usar respuestas HTTP con códigos y mensajes claros.

**Próximos pasos sugeridos**
1. Crear `api/facturas/pdf.php` que reciba `codigo_factura`, valide JWT y devuelva PDF final.
2. Eliminar la duplicación y dejar una sola implementación de generación PDF.
3. Homogeneizar nombres de tablas en el esquema y en el código.
4. Añadir pruebas automatizadas (si procede) para endpoints críticos.

---

Anexo — Código fuente completo
-------------------------------

Este anexo incluye copias de las implementaciones clave del proyecto para referencia rápida. Se incluyen fragmentos completos de los archivos más relevantes: `api/clientes.php`, `api/facturas.php`, `app/facturas/facturas.php`, `app/facturas/generar_pdf.php` y `config/database.php`. Cada bloque va acompañado de una breve explicación.

- `api/clientes.php`: endpoint CRUD de clientes (usa procedimientos almacenados en la base de datos).

```php
<?php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../config/apitoolkit_bootstrap.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
  case 'GET':
    if (isset($_GET['ruc_cliente'])) {
      $stmt = $db->prepare("CALL sp_LeerClientePorRUC(:ruc_cliente)");
      $stmt->bindParam(':ruc_cliente', $_GET['ruc_cliente']);
      $stmt->execute();
      $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
      echo json_encode($cliente);
    } else {
      $stmt = $db->prepare("CALL sp_ListarClientes()");
      $stmt->execute();
      $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
      echo json_encode($clientes);
    }
    break;
  case 'POST':
    $data = json_decode(file_get_contents("php://input"));
    $stmt = $db->prepare("CALL sp_CrearCliente(:ruc_cliente, :razon_social)");
    $stmt->bindParam(':ruc_cliente', $data->ruc_cliente);
    $stmt->bindParam(':razon_social', $data->razon_social);
    if ($stmt->execute()) {
      http_response_code(201);
      echo json_encode(array("message" => "Cliente creado."));
    } else {
      http_response_code(500);
      echo json_encode(array("message" => "No se pudo crear el cliente."));
    }
    break;
  case 'PUT':
    $data = json_decode(file_get_contents("php://input"));
    $stmt = $db->prepare("CALL sp_ActualizarCliente(:ruc_cliente, :nueva_razon_social)");
    $stmt->bindParam(':ruc_cliente', $data->ruc_cliente);
    $stmt->bindParam(':nueva_razon_social', $data->razon_social);
    if ($stmt->execute()) {
      http_response_code(200);
      echo json_encode(array("message" => "Cliente actualizado."));
    } else {
      http_response_code(500);
      echo json_encode(array("message" => "No se pudo actualizar el cliente."));
    }
    break;
  case 'DELETE':
    $data = json_decode(file_get_contents("php://input"));
    $stmt = $db->prepare("CALL sp_EliminarClienteCascada(:ruc_cliente)");
    $stmt->bindParam(':ruc_cliente', $data->ruc_cliente); // Asumiendo que el JSON tiene { "ruc_cliente": "..." }
    if ($stmt->execute()) {
      echo json_encode(array("message" => "Cliente eliminado."));
    } else {
      echo json_encode(array("message" => "No se pudo eliminar el cliente."));
    }
    break;
}
?>
```

- `api/facturas.php`: gestión de facturas y detalles; incluye OpenAPI annotations y soporte para procedimientos almacenados.

```php
<?php
/**
 * @OA\Schema(
 *     schema="Factura",
 *     title="Factura",
 *     description="Modelo de datos de la cabecera de una factura.",
 *     @OA\Property(property="codigo_factura", type="integer", description="ID único de la factura.", example=101),
 *     @OA\Property(property="fecha", type="string", format="date", description="Fecha de emisión de la factura.", example="2025-10-26"),
 *     @OA\Property(property="ruc_cliente", type="string", description="RUC del cliente asociado.", example="20554433221"),
 *     @OA\Property(property="ruc_empresa", type="string", description="RUC de la empresa que emite.", example="20100070001")
 * )
 *
 * @OA\Schema(
 *     schema="DetalleFactura",
 *     title="Detalle de Factura",
 *     description="Modelo de datos para un ítem dentro de una factura.",
 *     @OA\Property(property="id_factura", type="string", description="ID único del detalle (línea de factura).", example="DET001"),
 *     @OA\Property(property="codigo_factura", type="integer", description="ID de la factura a la que pertenece.", example=101),
 *     @OA\Property(property="codigo_servicio", type="string", description="Código del servicio facturado.", example="SER001"),
 *     @OA\Property(property="cantidad", type="integer", description="Cantidad del servicio.", example=2),
 *     @OA\Property(property="costo_total", type="number", format="float", description="Costo total para esta línea (calculado).", example=300.00)
 * )
 */
// ... (OpenAPI annotations omitted here for brevity in the annotation block)

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../config/apitoolkit_bootstrap.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if (isset($_GET['detalles_factura'])) {
  $stmt = $db->prepare("CALL sp_LeerDetallesPorFactura(:codigo_factura)");
  http_response_code(200);
  $stmt->bindParam(':codigo_factura', $_GET['detalles_factura']);
  $stmt->execute();
  $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode($detalles);
  return;
}

if (isset($_GET['detalle'])) {
  $data = json_decode(file_get_contents("php://input"));
  switch ($method) {
    case 'POST':
      $stmt = $db->prepare("CALL sp_AgregarDetalleFactura(:id_factura, :codigo_factura, :codigo_servicio, :cantidad)");
      $stmt->bindParam(':id_factura', $data->id_factura);
      $stmt->bindParam(':codigo_factura', $data->codigo_factura);
      $stmt->bindParam(':codigo_servicio', $data->codigo_servicio);
      $stmt->bindParam(':cantidad', $data->cantidad);
      if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(array("message" => "Detalle de factura agregado."));
      } else {
        http_response_code(500);
        echo json_encode(array("message" => "No se pudo agregar el detalle de la factura."));
      }
      break;
    case 'PUT':
      $stmt = $db->prepare("CALL sp_ActualizarDetalleCantidad(:id_factura, :nueva_cantidad)");
      $stmt->bindParam(':id_factura', $data->id_factura);
      $stmt->bindParam(':nueva_cantidad', $data->cantidad); // Corregido: el SP espera nueva_cantidad, pero el JSON probablemente envíe 'cantidad'
      if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(array("message" => "Detalle de factura actualizado."));
      } else {
        http_response_code(500);
        echo json_encode(array("message" => "No se pudo actualizar el detalle de la factura."));
      }
      break;
    case 'DELETE':
      $stmt = $db->prepare("CALL sp_EliminarDetalleFactura(:id_factura)");
      $stmt->bindParam(':id_factura', $data->id_factura);
      if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(array("message" => "Detalle de factura eliminado."));
      } else {
        http_response_code(500);
        echo json_encode(array("message" => "No se pudo eliminar el detalle de la factura."));
      }
      break;
  }
  return;
}


switch ($method) {
  case 'GET':
    if (isset($_GET['codigo_factura'])) {
      $stmt = $db->prepare("CALL sp_LeerFacturaPorCodigo(:codigo_factura)");
      $stmt->bindParam(':codigo_factura', $_GET['codigo_factura']);
      $stmt->execute();
      $factura = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($factura) {
        http_response_code(200);
        echo json_encode($factura);
      } else {
        http_response_code(404);
        echo json_encode(["message" => "Factura no encontrada."]);
      }
    } else if (isset($_GET['ruc_cliente'])) {
      $stmt = $db->prepare("CALL sp_ListarFacturasPorCliente(:ruc_cliente)");
      $stmt->bindParam(':ruc_cliente', $_GET['ruc_cliente']);
      $stmt->execute();
      $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
      http_response_code(200);
      echo json_encode($facturas);
    } else {
      $stmt = $db->prepare("CALL sp_ListarFacturasPorRangoFechas(:fecha_inicio, :fecha_fin)");
      $today = date('Y-m-d');
      http_response_code(200);
      $stmt->bindParam(':fecha_inicio', $today);
      $stmt->bindParam(':fecha_fin', $today);
      $stmt->execute();
      $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
      echo json_encode($facturas);
    }
    break;
  case 'POST':
    $data = json_decode(file_get_contents("php://input"));
    $stmt = $db->prepare("CALL sp_CrearFactura(:fecha, :ruc_cliente, :ruc_empresa, @codigo_factura)");
    $stmt->bindParam(':fecha', $data->fecha);
    $stmt->bindParam(':ruc_cliente', $data->ruc_cliente);
    $stmt->bindParam(':ruc_empresa', $data->ruc_empresa);
    if ($stmt->execute()) {
      $stmt->closeCursor();
      $row = $db->query("SELECT @codigo_factura as codigo_factura")->fetch(PDO::FETCH_ASSOC);
      http_response_code(201);
      if ($row) {
        echo json_encode(array("message" => "Factura creada.", "codigo_factura" => $row['codigo_factura']));
      } else {
        // Aún así fue exitoso, pero no se pudo recuperar el ID.
        echo json_encode(array("message" => "Factura creada, pero no se pudo obtener el código."));
      }
    } else {
      http_response_code(500);
      echo json_encode(array("message" => "No se pudo crear la factura."));
    }
    break;
  case 'DELETE':
    $data = json_decode(file_get_contents("php://input"));
    $stmt = $db->prepare("CALL sp_EliminarFacturaCascada(:codigo_factura)");
    $stmt->bindParam(':codigo_factura', $data->codigo_factura);
    if ($stmt->execute()) {
      http_response_code(200);
      echo json_encode(array("message" => "Factura eliminada."));
    } else {
      http_response_code(500);
      echo json_encode(array("message" => "No se pudo eliminar la factura."));
    }
    break;
}
?>
```

- `app/facturas/facturas.php`: página de administración y generador PDF embebido (detecta `?codigo_factura=`).

```php
<?php
// Handler para generación de PDF desde la misma página.
if (isset($_GET['codigo_factura'])) {
  require_once('../../vendor/autoload.php');
  include_once '../../config/database.php';

  $codigo_factura = $_GET['codigo_factura'];

  $database = new Database();
  $db = $database->getConnection();

  // Obtener cabecera de la factura (usando SELECT sobre factura_cabecera, cliente y empresa)
  $sql = "SELECT
     f.codigo_factura,
     f.fecha,
     f.ruc_cliente,
     c.razon_social,
     f.ruc_empresa,
     e.nombre_empresa,
     e.direccion AS direccion_empresa,
     SUBSTRING_INDEX(f.codigo_factura, '-', 1) AS serie,
     SUBSTRING_INDEX(f.codigo_factura, '-', -1) AS folio,
     f.codigo_factura as serie_folio
   FROM factura f
   JOIN clientes c ON f.ruc_cliente = c.ruc_cliente
   JOIN empresa e ON f.ruc_empresa = e.ruc_empresa
   WHERE f.codigo_factura = :codigo_factura";

  $stmt = $db->prepare($sql);
  $stmt->bindParam(':codigo_factura', $codigo_factura);
  $stmt->execute();
  $factura = $stmt->fetch(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  if (!$factura) {
    die("Error: Factura no encontrada.");
  }

  // Obtener detalles de la factura
  $stmt = $db->prepare("CALL sp_LeerDetallesPorFactura(:codigo_factura)");
  $stmt->bindParam(':codigo_factura', $codigo_factura);
  $stmt->execute();
  $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);

  // Clase PDF personalizada (usamos TCPDF)
  class FacturaPDF extends TCPDF {
    private $datosEmpresa;

    public function setDatosEmpresa($datos) {
      $this->datosEmpresa = $datos;
    }

    public function Header() {
      $this->SetFont('helvetica', 'B', 16);
      $this->SetXY(15, 15);
      $this->Cell(0, 10, $this->datosEmpresa['nombre_empresa'], 0, 1, 'L');

      $this->SetFont('helvetica', '', 8);
      $this->Cell(0, 5, 'Dirección: ' . $this->datosEmpresa['direccion_empresa'], 0, 1, 'L');
      $this->Cell(0, 5, 'RUC: ' . $this->datosEmpresa['ruc_empresa'], 0, 1, 'L');

      $this->SetXY(140, 10);
      $this->SetFont('helvetica', 'B', 10);
      $this->MultiCell(55, 25, "RUC: " . $this->datosEmpresa['ruc_empresa'] . "\nFACTURA ELECTRÓNICA\n" . $this->datosEmpresa['serie_folio'], 1, 'C', false, 1, '', '', true, 0, false, true, 25, 'M');
    }

    public function Footer() {
      $this->SetY(-15);
      $this->SetFont('helvetica', 'I', 8);
      $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
      $this->Ln(4);
      $this->Cell(0, 10, 'Emitido desde LoveApp', 0, false, 'C');
    }
  }

  // Crear PDF
  $pdf = new FacturaPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
  $pdf->SetCreator(PDF_CREATOR);
  $pdf->SetAuthor('LoveApp');
  $pdf->SetTitle('Factura ' . $factura['serie_folio']);

  $datosEmpresa = [
    'nombre_empresa' => $factura['nombre_empresa'],
    'ruc_empresa' => $factura['ruc_empresa'],
    'direccion_empresa' => $factura['direccion_empresa'],
    'serie_folio' => $factura['serie_folio']
  ];
  $pdf->setDatosEmpresa($datosEmpresa);

  $pdf->SetMargins(15, 40, 15);
  $pdf->SetHeaderMargin(10);
  $pdf->SetFooterMargin(20);
  $pdf->SetAutoPageBreak(TRUE, 30);
  $pdf->AddPage();

  // ... (rest of PDF build and HTML/JS omitted for brevity in this embedded copy)

  $pdf->Output('factura-' . $factura['serie_folio'] . '.pdf', 'I');
  exit;
}

?>
```

- `app/facturas/generar_pdf.php`: archivo alternativo dedicado a la generación de PDF (duplicado de la lógica anterior).

```php
<?php
require_once('../../vendor/autoload.php');
include_once '../../config/database.php';

// --- OBTENER DATOS ---
if (!isset($_GET['codigo_factura'])) {
  die("Error: No se especificó el código de la factura.");
}
$codigo_factura = $_GET['codigo_factura'];

$database = new Database();
$db = $database->getConnection();

// Obtener cabecera de la factura
$stmt = $db->prepare("CALL sp_LeerFacturaCompleta(:codigo_factura)");
$stmt->bindParam(':codigo_factura', $codigo_factura);
$stmt->execute();
$factura = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt->closeCursor();

if (!$factura) {
  die("Error: Factura no encontrada.");
}

// Obtener detalles de la factura
$stmt = $db->prepare("CALL sp_LeerDetallesPorFactura(:codigo_factura)");
$stmt->bindParam(':codigo_factura', $codigo_factura);
$stmt->execute();
$detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- CLASE PDF PERSONALIZADA ---
class FacturaPDF extends TCPDF {
  private $datosEmpresa;

  public function setDatosEmpresa($datos) {
    $this->datosEmpresa = $datos;
  }

  public function Header() {
    // Logo (opcional, si tienes la imagen)
    // $this->Image('path/to/logo.png', 10, 10, 30);

    // Título de la empresa
    $this->SetFont('helvetica', 'B', 16);
    $this->SetXY(15, 15);
    $this->Cell(0, 10, $this->datosEmpresa['nombre_empresa'], 0, 1, 'L');

    // Datos de la empresa
    $this->SetFont('helvetica', '', 8);
    $this->Cell(0, 5, 'Dirección: ' . $this->datosEmpresa['direccion_empresa'], 0, 1, 'L');
    $this->Cell(0, 5, 'RUC: ' . $this->datosEmpresa['ruc_empresa'], 0, 1, 'L');

    // Caja de Factura
    $this->SetXY(140, 10);
    $this->SetFont('helvetica', 'B', 10);
    $this->MultiCell(55, 25, "RUC: " . $this->datosEmpresa['ruc_empresa'] . "\nFACTURA ELECTRÓNICA\n" . $this->datosEmpresa['serie_folio'], 1, 'C', false, 1, '', '', true, 0, false, true, 25, 'M');
  }

  public function Footer() {
    $this->SetY(-15);
    $this->SetFont('helvetica', 'I', 8);
    $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    $this->Ln(4);
    $this->Cell(0, 10, 'Emitido desde LoveApp', 0, false, 'C');
  }
}

// --- CREACIÓN DEL DOCUMENTO PDF ---
$pdf = new FacturaPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Establecer información del documento
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('LoveApp');
$pdf->SetTitle('Factura ' . $factura['serie_folio']);

// Datos para el header
$datosEmpresa = [
  'nombre_empresa' => $factura['nombre_empresa'],
  'ruc_empresa' => $factura['ruc_empresa'],
  'direccion_empresa' => $factura['direccion_empresa'],
  'serie_folio' => $factura['serie_folio']
];
$pdf->setDatosEmpresa($datosEmpresa);

$pdf->SetMargins(15, 40, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(20);

$pdf->SetAutoPageBreak(TRUE, 30);

$pdf->AddPage();

// --- DATOS DEL CLIENTE Y FACTURA ---
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 8, 'DATOS DEL CLIENTE', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 9);

// ... (rest omitted in this embedded copy)

$pdf->Output('factura-' . $factura['serie_folio'] . '.pdf', 'I');

?>
```

- `config/database.php`: clase de conexión PDO usada por API y generador de PDF.

```php
<?php
class Database {
  private $host = "127.0.0.1";
  private $db_name = "lovemark";
  private $username = "root";
  private $password = "root";
  public $conn;

  public function getConnection() {
    $this->conn = null;
    try {
      $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
      $this->conn->exec("set names utf8");
    } catch(PDOException $exception) {
      // En lugar de un echo, es mejor lanzar la excepción para que el script que llama la maneje.
      // Opcionalmente, puedes registrar el error en un log.
      throw new PDOException("Connection error: " . $exception->getMessage());
    }
    return $this->conn;
  }
}

```

Notas finales:
- Los bloques anteriores son copias de referencia; si vas a publicar o distribuir la documentación públicamente, revisa y omite/filtra credenciales y datos sensibles (por ejemplo, contraseñas en `config/database.php`).
- Si quieres que inserte más archivos en este anexo (por ejemplo `api/login.php`, `app/dashboard/dashboard.js` o `base.sql`), dime cuáles y los agrego.


