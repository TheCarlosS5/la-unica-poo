# La Única — Sistema de Gestión Comercial (POO y SOLID)

Aplicación web en **PHP 8.2+** y **MySQL / MariaDB** para la gestión comercial de **La Única**, migrada completamente a una arquitectura orientada a objetos bajo principios **SOLID** sin frameworks ni Composer, conservando intacto el esquema SQL y las reglas funcionales del proyecto original ([`TheCarlosS5/la-unica`](https://github.com/TheCarlosS5/la-unica)).

---

## Requisitos técnicos

- **PHP 8.2 o posterior** con extensiones `mysqli`, `mysqlnd`, `mbstring` y sesiones habilitadas.
- **Apache** con `mod_rewrite` / `AllowOverride` habilitado para respetar `.htaccess` (bloqueo HTTP 404 a `/src`, `/php/config`, `/logs`, `/tests` y restricción local en Laragon).
- **MySQL 8.0.16+** o **MariaDB** compatible con [`referencias/db.sql`](referencias/db.sql) (5 tablas y 4 procedimientos almacenados).
- **Cero Composer:** carga automática PSR-4 nativa mediante [`src/autoload.php`](src/autoload.php) para el namespace `LaUnica\`.

---

## Arquitectura POO y SOLID

El sistema separa las responsabilidades en seis componentes organizados por capas:

1. **Presentación / Entradas HTTP (`index.php`, `main.php`, `terminos.php`, `procesar_terminos.php`, `php/*`):** inicializan [`php/config/conexion.php`](php/config/conexion.php), validan términos, métodos `POST` y tokens CSRF, delegan la lógica a los servicios y escapan toda salida HTML con `Formateador::escapar()`. Cero SQL directo en las vistas.
2. **Servicios de negocio (`src/Servicios/`):** encapsulan las reglas de dominio, validaciones, transacciones atómicas con bloqueo `FOR UPDATE`, auditoría y exportación CSV segura ([`ClienteServicio`](src/Servicios/ClienteServicio.php), [`ProductoServicio`](src/Servicios/ProductoServicio.php), [`FacturaServicio`](src/Servicios/FacturaServicio.php), [`HistorialServicio`](src/Servicios/HistorialServicio.php), [`ReporteServicio`](src/Servicios/ReporteServicio.php), [`ExportadorCsv`](src/Servicios/ExportadorCsv.php)). Dependen únicamente de interfaces (`*RepositorioInterface`) por **Inversión de Dependencias (DIP)**.
3. **Excepciones de dominio (`src/Excepciones/`):** [`ExcepcionDominio`](src/Excepciones/ExcepcionDominio.php) y [`ExcepcionValidacion`](src/Excepciones/ExcepcionValidacion.php) para distinguir errores de negocio o campo de formulario frente a fallos técnicos.
4. **Interfaces y Repositorios (`src/Repositorios/`):** implementan consultas preparadas y llamadas a procedimientos almacenados extendiendo [`RepositorioBase`](src/Repositorios/RepositorioBase.php) e implementando interfaces segregadas (**ISP**) como [`ClienteRepositorioInterface`](src/Repositorios/ClienteRepositorioInterface.php), [`ProductoRepositorioInterface`](src/Repositorios/ProductoRepositorioInterface.php), [`FacturaRepositorioInterface`](src/Repositorios/FacturaRepositorioInterface.php), [`AuditoriaRepositorioInterface`](src/Repositorios/AuditoriaRepositorioInterface.php) y [`ReporteRepositorioInterface`](src/Repositorios/ReporteRepositorioInterface.php).
5. **Entidades de dominio (`src/Entidades/`):** clases `final` con propiedades encapsuladas, reconstrucción desde filas SQL e invariantes de negocio ([`Cliente`](src/Entidades/Cliente.php), [`Producto`](src/Entidades/Producto.php), [`Factura`](src/Entidades/Factura.php), [`DetalleFactura`](src/Entidades/DetalleFactura.php), [`RegistroAccion`](src/Entidades/RegistroAccion.php)).
6. **Núcleo / Core (`src/Core/`):** infraestructura compartida ([`ConfiguracionBD`](src/Core/ConfiguracionBD.php), [`ConexionBD`](src/Core/ConexionBD.php), [`Paginador`](src/Core/Paginador.php), [`ControladorBase`](src/Core/ControladorBase.php), [`Entorno`](src/Core/Entorno.php), [`Validador`](src/Core/Validador.php), [`Formateador`](src/Core/Formateador.php), [`Seguridad`](src/Core/Seguridad.php), [`ManejadorErrores`](src/Core/ManejadorErrores.php)).

Consulta el diagrama completo de clases y relaciones en [`docs/diagrama-clases-uml.md`](docs/diagrama-clases-uml.md).

---

## Estructura del proyecto

```text
la-unica-poo/
├── index.php                  # Entrada principal y verificación de términos
├── main.php                   # Redirección al panel de inicio
├── terminos.php               # Portal de aceptación de términos (5 pasos)
├── procesar_terminos.php      # Procesamiento POST + CSRF de términos
├── src/
│   ├── autoload.php           # Autocargador PSR-4 nativo para LaUnica\
│   ├── Core/                  # Configuración, BD, paginación, controlador base, entorno, seguridad, validación y errores
│   ├── Entidades/             # Cliente, Producto, Factura, DetalleFactura, RegistroAccion
│   ├── Excepciones/           # ExcepcionDominio, ExcepcionValidacion
│   ├── Repositorios/          # Interfaces segregadas, RepositorioBase e implementaciones SQL
│   └── Servicios/             # ClienteServicio, ProductoServicio, FacturaServicio, HistorialServicio, ReporteServicio, ExportadorCsv
├── php/
│   ├── config/                # conexion.php (arranque POO unificado) y conexion.local.example.php
│   ├── includes/              # Plantillas compartidas (menu.php, pie.php)
│   ├── inicio/                # Panel de inicio
│   ├── clientes/              # Gestión de clientes (CRUD protegido)
│   ├── productos/             # Gestión de productos e inventario
│   ├── facturas/              # Facturación transaccional, impresión y cancelación mismo día
│   ├── reportes/              # Resumen diario, 5 reportes, CSV seguro e impresión/PDF
│   ├── historial/             # Log de acciones en SQL y visor de errores sin SQL
│   └── sobre_nosotros/        # SRS, manuales, PAC, video y enlace a la wiki
├── assets/                    # CSS, fuentes locales, imágenes, JS y video
├── wiki/                      # Wiki ilustrada independiente de MySQL
├── referencias/               # db.sql, datos ficticios, MER, documentación y plan QA
├── docs/                      # Convenciones de commits y diagrama UML
├── tests/                     # Pruebas CLI: seguridad.php, entidades.php, repositorios.php, servicios.php
└── logs/                      # Registro local de errores en JSON (ignorado en Git)
```

---

## Instalación local (Laragon)

1. Clonar directamente la rama `dev` (sin `--depth 1` ni `--single-branch`):
   ```bash
   git clone -b dev https://github.com/TheCarlosS5/la-unica-poo.git la-unica-poo
   cd la-unica-poo
   ```
2. Iniciar **Apache** y **MySQL/MariaDB** en Laragon.
3. Crear una base de datos exclusiva (por ejemplo `la_unica`) ejecutando [`referencias/db.sql`](referencias/db.sql) y cargar datos ficticios de prueba con [`referencias/clientes_prueba.sql`](referencias/clientes_prueba.sql) y [`referencias/productos_prueba.sql`](referencias/productos_prueba.sql).
4. Copiar [`php/config/conexion.local.example.php`](php/config/conexion.local.example.php) a `php/config/conexion.local.php` y ajustar `host`, `puerto`, `base_datos`, `usuario` y `contrasena` (o usar variables de entorno `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
   > **Nota:** `conexion.local.php` está excluido en `.gitignore` y nunca debe subirse al repositorio.

---

## Pruebas automatizadas

Desde la raíz del proyecto:

```bash
# Pruebas unitarias sin base de datos
php tests/seguridad.php
php tests/entidades.php
php tests/servicios.php

# Pruebas de integración SQL (requiere base de prueba ficticia configurada)
php tests/repositorios.php
```

Además, puedes verificar la sintaxis PHP de todo el proyecto antes de integrar cambios:

```powershell
Get-ChildItem -Path . -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

---

## Flujo de trabajo y documentación adicional

- **Flujo Git (`dev` → `qa` → `main`):** ver [`CONTRIBUTING.md`](CONTRIBUTING.md).
- **Convenciones de commits:** ver [`docs/COMMITS.md`](docs/COMMITS.md).
- **Historial de cambios:** ver [`CHANGELOG.md`](CHANGELOG.md).
- **Diagrama UML de clases:** ver [`docs/diagrama-clases-uml.md`](docs/diagrama-clases-uml.md).

---

## Equipo de desarrollo (ADSO — Ficha 3407799)

| Integrante | Usuario GitHub | Responsabilidad principal |
| :--- | :--- | :--- |
| Carlos Stiven Gutiérrez Ramírez | `@TheCarlosS5` | Líder técnico, autoloader, `ControladorBase`, arranque `conexion.php`, vistas generales y revisión `dev` → `qa` |
| Samuel Santiago Ramírez Fierro | `@Santiagopro23YT` | Capa de datos (`ConfiguracionBD`, `ConexionBD`, `Paginador`, Entidades, Repositorios) y `tests/repositorios.php` |
| Camilo Andrés Tamayo Durán | `@copito111` | Excepciones (`ExcepcionDominio`, `ExcepcionValidacion`), servicios (`Cliente`, `Producto`, `Factura`) y vistas operativas |
| Santiago Ortiz Claros | `@Ortiz-png` | Núcleo (`Entorno`, `Validador`, `Formateador`, `Seguridad`, `ManejadorErrores`), `HistorialServicio`, `.htaccess`, pruebas CLI y QA |
| Kevin Fernando Martínez Pérez | `@Fernando1658` | Módulo de reportes (`ReporteRepositorio`, `ReporteServicio`, `ExportadorCsv`), UML, README y wiki técnica |
