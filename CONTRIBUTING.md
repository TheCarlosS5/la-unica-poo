# Guía de flujo de trabajo

Para arquitectura POO/SOLID, instalación y estructura del proyecto, consulta el [README](README.md).

## Ramas y flujo obligatorio (solo `dev` y `qa`)

El equipo trabaja diariamente **únicamente sobre `dev`** y valida en **`qa`** mediante Pull Request (sin crear ramas temporales adicionales):

| Rama | Propósito | Regla |
|---|---|---|
| `dev` | Trabajo diario e integración del equipo. | Cada integrante trabaja directamente en `dev` sobre su lista exclusiva de archivos, sincronizando con `git pull --rebase origin dev` y cumpliendo [COMMITS.md](docs/COMMITS.md). |
| `qa` | Validación previa a producción. | **Sin commits ni `push` directos.** Solo recibe Pull Requests desde `dev` con revisión y aprobación del equipo. |
| `main` | Versión estable aprobada. | **Sin commits ni `push` directos.** Solo recibe el Pull Request final desde `qa`. |

1. Clona directamente la rama de integración (`git clone -b dev https://github.com/TheCarlosS5/la-unica-poo.git la-unica-poo`, sin `--depth 1` ni `--single-branch`) y haz commits según [COMMITS.md](docs/COMMITS.md).
2. Antes de editar o publicar en `dev`, ejecuta `git pull --rebase origin dev` y valida sintaxis con `php -l` en cada archivo modificado.
3. Al cerrar una fase, abre el Pull Request (`dev` → `qa`) para revisión del equipo (`@TheCarlosS5`, `@Ortiz-png` y demás integrantes), valida PHP 8.2+ con sintaxis limpia, el esquema `referencias/db.sql` (5 tablas y 4 procedimientos almacenados), la arquitectura POO bajo principios SOLID, los módulos funcionales (portal de términos, clientes, productos, facturas, 5 reportes/CSV/impresión, historial, sobre nosotros y wiki), `php tests/seguridad.php`, las pruebas QA y la documentación en [docs/](docs/). **Nunca** presiones «Delete branch» sobre `dev` ni `qa`.
4. Si QA detecta un fallo en `qa`, nunca se corrige directamente en `qa`: se corrige en `dev` y se abre un nuevo Pull Request `dev` → `qa`.
5. Al aprobarse la certificación final en `qa`, abre el Pull Request final (`qa` → `main`).

## Verificación local y Pull Requests

- Verifica PHP **8.2 o posterior** (`mysqli`, `mysqlnd`, `mbstring` y sesiones operativas), Apache con `AllowOverride` para `.htaccess` (`Require local` en entorno local tipo Laragon) y MySQL **8.0.16+** o MariaDB compatible con `referencias/db.sql` aplicado en una base exclusiva e independiente.
- Mantén la separación de responsabilidades bajo **POO y principios SOLID** (entidades/modelos, interfaces y repositorios `mysqli` con consultas preparadas y transacciones, servicios de dominio, controladores, vistas y configuración privada), preservando el comportamiento del SRS 1.6 (sin cuentas de usuario, sin estado `Pendiente`, cancelación el mismo día en `America/Bogota` con reposición única y portal de términos con CSRF).
- Ejecuta `php tests/seguridad.php` (y las pruebas del proyecto que se incorporen) junto con comprobaciones manuales usando únicamente datos ficticios (`referencias/clientes_prueba.sql`, `referencias/productos_prueba.sql`), y excluye `conexion.local.php`, `.env`, `.env.*`, `logs/*.log`, `vendor/`, `.phpunit.cache/`, `*.bak` y `*.tmp` de `git status`.
- En **Issues** indica módulo o capa afectada (términos, clientes, productos, facturas, reportes, historial, wiki, configuración o capa POO), pasos para reproducir, resultado esperado/obtenido, código HTTP y detalle en `logs/errores.log` si aplica.
- En **Pull Requests** usa únicamente dos secciones: **Objetivo** (frase con alcance y rama destino) y **Cambios incorporados** (puntos breves), sin listas de pendientes ni verificaciones.
