# Guía de flujo de trabajo

Para arquitectura POO/SOLID, instalación y estructura del proyecto, consulta el [README](README.md).

## Ramas y flujo obligatorio (3 Pull Requests)

| Rama | Propósito | Regla |
|---|---|---|
| `dev` | Integración de cambios. | Solo mediante PR desde rama `<tipo>/<nombre>` creada desde `origin/dev`. |
| `qa` | Validación previa a producción. | **Sin commits directos.** Solo PR desde `dev`. |
| `main` | Versión estable aprobada. | **Sin commits directos.** Solo PR desde `qa`. |

1. Crea una copia aislada desde `origin/dev` (`git worktree add ../la-unica-poo-<rama> -b <tipo>/<rama> origin/dev`) y haz commits según [COMMITS.md](docs/COMMITS.md).
2. Abre PR #1 (`<rama>` → `dev`) y fusiona eliminando la rama de trabajo.
3. Abre PR #2 (`dev` → `qa`), valida PHP 8.2+ con sintaxis limpia, el esquema `referencias/db.sql` (5 tablas y 4 procedimientos almacenados), la arquitectura POO bajo principios SOLID, los módulos funcionales (portal de términos, clientes, productos, facturas, 5 reportes/CSV/impresión, historial, sobre nosotros y wiki), `php tests/seguridad.php`, las pruebas QA y la documentación en [docs/](docs/), y fusiona.
4. Abre PR #3 (`qa` → `main`), fusiona y elimina el worktree (`git worktree remove ../la-unica-poo-<rama>`).

## Verificación local y Pull Requests

- Verifica PHP **8.2 o posterior** (`mysqli`, `mysqlnd`, `mbstring` y sesiones operativas), Apache con `AllowOverride` para `.htaccess` (`Require local` en entorno local tipo Laragon) y MySQL **8.0.16+** o MariaDB compatible con `referencias/db.sql` aplicado en una base exclusiva e independiente.
- Mantén la separación de responsabilidades bajo **POO y principios SOLID** (entidades/modelos, interfaces y repositorios `mysqli` con consultas preparadas y transacciones, servicios de dominio, controladores, vistas y configuración privada), preservando el comportamiento del SRS 1.6 (sin cuentas de usuario, sin estado `Pendiente`, cancelación el mismo día en `America/Bogota` con reposición única y portal de términos con CSRF).
- Ejecuta `php tests/seguridad.php` (y las pruebas del proyecto que se incorporen) junto con comprobaciones manuales usando únicamente datos ficticios (`referencias/clientes_prueba.sql`, `referencias/productos_prueba.sql`), y excluye `conexion.local.php`, `.env`, `.env.*`, `logs/*.log`, `vendor/`, `.phpunit.cache/`, `*.bak` y `*.tmp` de `git status`.
- En **Issues** indica módulo o capa afectada (términos, clientes, productos, facturas, reportes, historial, wiki, configuración o capa POO), pasos para reproducir, resultado esperado/obtenido, código HTTP y detalle en `logs/errores.log` si aplica.
- En **Pull Requests** usa únicamente dos secciones: **Objetivo** (frase con alcance y rama destino) y **Cambios incorporados** (puntos breves), sin listas de pendientes ni verificaciones.
