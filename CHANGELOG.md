# Historial de cambios

Avances de `la-unica-poo` promovidos mediante Pull Requests (`<rama>` → `dev` → `qa` → `main`) en [la-unica-poo](https://github.com/TheCarlosS5/la-unica-poo), tomando como base funcional y documental el proyecto [la-unica](https://github.com/TheCarlosS5/la-unica) (corte de referencia `e527b75` del 23/11/2026).

## Cobertura de migración a POO y SOLID (ADSO — Ficha 3407799)

| Fase | Alcance y entregables | Estado |
|---|---|---|
| **Fase 1 — Base documental y arquitectura POO/SOLID** | Adaptación de `CHANGELOG.md`, `CONTRIBUTING.md`, `docs/COMMITS.md` y `README.md`; definición de arquitectura orientada a objetos (capas, namespaces/autoloading, contratos e interfaces bajo principios SOLID) alineada con SRS 1.6, Manual Técnico 1.4, PAC 2.0 y `referencias/db.sql`. | En progreso |
| **Fase 2 — Núcleo, configuración, seguridad y persistencia** | Encapsulación de entorno (`America/Bogota`, constantes), configuración privada (`conexion.local.php` / `DB_*`), conexión `mysqli` con consultas preparadas y transacciones, registro de errores en dos niveles (`logs/errores.log`), validación/escape HTML, sesiones, CSRF y portal de Términos y Condiciones (30 días). | Pendiente |
| **Fase 3 — Dominio, repositorios y servicios de negocio** | Entidades, interfaces de repositorio (ISP/DIP), servicios (SRP/OCP/LSP) y controladores para **Clientes** (documento único, sin baja con facturas), **Productos**, **Facturas** (venta `Pagado` transaccional con copia histórica, comprobante imprimible y cancelación en el mismo día con motivo obligatorio y reposición única), **Reportes** (5 consultas, procedimientos almacenados, resumen diario, CSV UTF-8 con `;` e impresión/PDF) e **Historial** (`log_acciones` en SQL y visor de errores sin SQL). | Pendiente |
| **Fase 4 — Interfaz, ayuda integrada, QA y cierre** | Integración de vistas adaptables y scripts (`assets/`), módulo **Sobre nosotros** (SRS, manuales, PAC, MER, video), **Wiki** ilustrada sin SQL, pruebas automatizadas (`tests/seguridad.php` y pruebas unitarias/integración POO), ejecución del plan QA (concurrencia, integridad, CSRF y CSV) y documentación final. | Pendiente |

## Versiones

- **[0.1.0]** `docs(docs): adaptar documentación base del proyecto` (`docs/base-documental`) — Adaptación inicial de `CHANGELOG.md`, `CONTRIBUTING.md` y `docs/COMMITS.md` a partir de la documentación vigente de *La Única* (`README.md`, SRS 1.6, Manual Técnico 1.4, PAC 2.0, `referencias/db.sql`, wiki y QA) para guiar la migración a PHP orientado a objetos aplicando principios SOLID.
- **[0.0.1]** Commit inicial (`54432ee`) — Creación del repositorio `la-unica-poo` (`main`, `dev`, `qa`) con `README.md` base.
