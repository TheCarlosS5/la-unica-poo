# Convenciones de commits

Formato Conventional Commits con tipo en inglés y descripción en español (minúsculas, infinitivo, máximo 72 caracteres y sin punto final):

```text
tipo(alcance): descripción breve
```

| Tipo | Uso |
|---|---|
| `feat` | Nueva funcionalidad, clase de dominio o módulo. |
| `fix` | Corrección de error. |
| `docs` | Documentación, diagramas, manuales, wiki o evidencias. |
| `refactor` | Reorganización manteniendo comportamiento (POO / SOLID). |
| `test` | Pruebas de seguridad, unitarias, integración o QA. |
| `build` | Dependencias, autoloader, `.htaccess`, plantillas de configuración o entorno. |
| `chore` | Mantenimiento general. |

Alcances sugeridos: `docs`, `arquitectura`, `solid`, `dominio`, `repositorios`, `servicios`, `controladores`, `vistas`, `config`, `seguridad`, `terminos`, `clientes`, `productos`, `facturas`, `reportes`, `historial`, `sobre-nosotros`, `wiki`, `sql`, `assets`, `tests`, `qa`. Si requiere detalle, añade un cuerpo breve tras una línea en blanco.

## Autoría y publicación

- Publica cada commit con la identidad Git real del integrante de la ficha 3407799 que realiza el aporte en `TheCarlosS5/la-unica-poo`. Prohibido incluir líneas `Co-authored-by` generadas por herramientas.
- Prohibido hacer commits directos en `main` o `qa`; revisa `git branch --show-current` y `git diff --staged` antes de publicar. Flujo completo en [CONTRIBUTING.md](../CONTRIBUTING.md).
