# Diagrama de Clases UML — La Única (`la-unica-poo`)

Diagrama técnico completo de la arquitectura orientada a objetos bajo principios **SOLID** del sistema **La Única** (namespace raíz `LaUnica\`, carga PSR-4 nativa mediante [`src/autoload.php`](../src/autoload.php)).

## 1. Arquitectura completa por capas

```mermaid
classDiagram
    direction TB

    namespace Core {
        class ConfiguracionBD {
            -string host
            -int puerto
            -string baseDatos
            -string usuario
            -string contrasena
            +cargar(?string rutaLocal) ConfiguracionBD$
            +host() string
            +puerto() int
            +baseDatos() string
            +usuario() string
            +contrasena() string
        }

        class ConexionBD {
            -mysqli mysqli
            +__construct(ConfiguracionBD config)
            +obtenerMysqli() mysqli
            +preparar(string sql) mysqli_stmt
            +iniciarTransaccion() void
            +confirmar() void
            +revertir() void
            +ultimoIdInsertado() int
            +llamarProcedimiento(string llamada, string tipos, array parametros) array
        }

        class Paginador {
            +int FILAS_POR_PAGINA$
            -ConexionBD bd
            +__construct(ConexionBD bd)
            +consultarPagina(string sql, string tipos, array parametros, int paginaSolicitada) array
            +renderizar(?array datos, array filtrosGet) string$
        }

        class ControladorBase {
            <<abstract>>
            +esPost() bool
            +exigirPost() void
            +exigirCsrf(mixed token) void
            +redirigir(string destino, int codigo) never
            +guardarFlash(string clave, mixed valor) void
            +tomarFlash(string clave) mixed
        }

        class Entorno {
            +string ZONA_HORARIA$
            +int STOCK_BAJO$
            +int ENTERO_MAXIMO$
            +string RUTA_LOG_ERRORES$
            +inicializar() void$
            +baseUrl() string$
        }

        class Formateador {
            +escapar(mixed valor) string$
            +monedaCop(mixed valor) string$
            +esFechaDeHoy(string fechaHora) bool$
        }

        class Validador {
            +leerTexto(array origen, string campo) string$
            +entero(mixed valor, int minimo) ?int$
            +id(mixed valor) ?int$
            +fecha(mixed valor) bool$
            +longitud(mixed valor) int$
            +precioDecimal(string valor) bool$
        }

        class Seguridad {
            +string COOKIE_TERMINOS$
            +string VALOR_COOKIE_TERMINOS$
            +int DIAS_COOKIE_TERMINOS$
            +enviarEncabezadosHttp() void$
            +iniciarSesion() bool$
            +terminosAceptados() bool$
            +exigirAceptacionTerminos() void$
            +aceptarTerminos() void$
            +revocarTerminos() void$
            +obtenerTokenCsrf() ?string$
            +validarTokenCsrf(mixed tokenRecibido) bool$
        }

        class ManejadorErrores {
            +registrarHandlersGlobales() void$
            +registrar(string operacion, Throwable error, ?string rutaLog) void$
            +mostrarPaginaError(string titulo, string mensaje) never$
        }
    }

    namespace Excepciones {
        class DomainException

        class ExcepcionDominio

        class ExcepcionValidacion {
            -string campo
            +__construct(string mensaje, string campo, int codigo, ?Throwable previa)
            +campo() string
        }
    }

    namespace Entidades {
        class Cliente {
            -int idCliente
            -string nombre
            -?string fechaRegistro
            -int totalFacturas
            +id() int
            +nombre() string
            +fechaRegistro() ?string
            +totalFacturas() int
            +puedeEliminarse() bool
            +desdeFila(array fila) Cliente$
            +aArreglo() array
        }

        class Producto {
            -?int idProducto
            -string nombre
            -string unidadMedida
            -int stock
            -string precioUnitario
            -int totalDetalles
            +id() ?int
            +nombre() string
            +unidadMedida() string
            +stock() int
            +precioUnitario() string
            +totalDetalles() int
            +estaAgotado() bool
            +tieneStockBajo() bool
            +puedeEliminarse() bool
            +desdeFila(array fila) Producto$
            +aArreglo() array
        }

        class Factura {
            +string ESTADO_PAGADO$
            +string ESTADO_CANCELADO$
            -?int idFactura
            -int idCliente
            -string nombreCliente
            -string estado
            -?string fechaFactura
            -DetalleFactura[] detalles
            +id() ?int
            +idCliente() int
            +nombreCliente() string
            +estado() string
            +fechaFactura() ?string
            +agregarDetalle(DetalleFactura detalle) void
            +detalles() DetalleFactura[]
            +estaPagada() bool
            +esCancelableHoy() bool
            +calcularTotal() float
            +cantidadUnidades() int
            +desdeFila(array fila, array detalles) Factura$
            +aArreglo() array
        }

        class DetalleFactura {
            -?int idDetalle
            -?int idFactura
            -int idProducto
            -string nombreProducto
            -string unidadMedida
            -string precioUnitario
            -int cantidad
            +id() ?int
            +idFactura() ?int
            +idProducto() int
            +nombreProducto() string
            +unidadMedida() string
            +precioUnitario() string
            +cantidad() int
            +calcularSubtotal() float
            +desdeFila(array fila) DetalleFactura$
            +aArreglo() array
        }

        class RegistroAccion {
            -?int idLog
            -string fecha
            -string modulo
            -string accion
            -string descripcion
            +id() ?int
            +fecha() string
            +modulo() string
            +accion() string
            +descripcion() string
            +desdeFila(array fila) RegistroAccion$
            +aArreglo() array
        }
    }

    namespace Repositorios {
        class RepositorioInterface {
            <<interface>>
            +buscarPorId(int id) ?object
        }

        class RepositorioBase {
            <<abstract>>
            #ConexionBD bd
            +__construct(ConexionBD bd)
            #consultarUno(string sql, string tipos, array parametros) ?array
            #consultarTodos(string sql, string tipos, array parametros) array
            #ejecutarEscritura(string sql, string tipos, array parametros) int
            #ejecutarInsercion(string sql, string tipos, array parametros) int
            #extraerIdValido(string termino) ?int$
        }

        class ClienteRepositorioInterface {
            <<interface>>
            +buscarPorId(int id) ?Cliente
            +buscarParaBloqueo(int id) ?array
            +listarTodosParaSelector() Cliente[]
            +buscarPaginado(Paginador paginador, string termino, int pagina) array
            +insertar(int idCliente, string nombre) void
            +actualizarNombre(int idCliente, string nombre) bool
            +contarFacturas(int idCliente) int
            +eliminar(int idCliente) bool
        }

        class ProductoRepositorioInterface {
            <<interface>>
            +buscarPorId(int id) ?Producto
            +buscarParaBloqueo(int id) ?array
            +listarDisponiblesParaVenta() Producto[]
            +buscarPaginado(Paginador paginador, string termino, int pagina) array
            +insertar(string nombre, string unidad, int stock, string precio) int
            +actualizar(int id, string nombre, string unidad, int stock, string precio) bool
            +descontarStock(int idProducto, int cantidad) bool
            +reponerStock(int idProducto, int cantidad) bool
            +contarDetalles(int idProducto) int
            +eliminar(int idProducto) bool
        }

        class FacturaRepositorioInterface {
            <<interface>>
            +buscarPorId(int id) ?Factura
            +buscarResumenCancelacion(int idFactura) ?array
            +buscarParaBloqueo(int idFactura) ?array
            +buscarPaginado(Paginador paginador, string termino, string fecha, int pagina) array
            +insertarFactura(int idCliente, string nombreCliente) int
            +insertarDetalle(int idFactura, int idProducto, string nombre, string unidad, string precio, int cantidad) void
            +obtenerDetalles(int idFactura) DetalleFactura[]
            +calcularTotalEnBD(int idFactura) ?string
            +marcarComoCancelada(int idFactura) bool
        }

        class AuditoriaRepositorioInterface {
            <<interface>>
            +registrar(string modulo, string accion, string descripcion, bool enTransaccion) void
            +consultar(string desde, string hasta, string modulo) RegistroAccion[]
        }

        class ReporteRepositorioInterface {
            <<interface>>
            +ventasPorFecha(?string desde, ?string hasta) array
            +ventasPorPeriodo(string desde, string hasta, string agrupacion) array
            +unidadesVendidas(?string desde, ?string hasta) array
            +existencias() array
            +consultarReporteCatalogo(string clave) array
        }

        class ClienteRepositorio
        class ProductoRepositorio
        class FacturaRepositorio
        class AuditoriaRepositorio
        class ReporteRepositorio
    }

    namespace Servicios {
        class ClienteServicio {
            -ClienteRepositorioInterface clientes
            -AuditoriaRepositorioInterface auditoria
            -?Paginador paginador
            +__construct(ClienteRepositorioInterface clientes, AuditoriaRepositorioInterface auditoria, ?Paginador paginador)
            +listarPaginado(string buscar, int pagina) array
            +obtener(int id) ?Cliente
            +crear(string documento, string nombre) int
            +actualizarNombre(int id, string nuevoNombre) Cliente
            +eliminar(int id) string
        }

        class ProductoServicio {
            -ProductoRepositorioInterface productos
            -AuditoriaRepositorioInterface auditoria
            -?Paginador paginador
            +__construct(ProductoRepositorioInterface productos, AuditoriaRepositorioInterface auditoria, ?Paginador paginador)
            +listarPaginado(string buscar, int pagina) array
            +obtener(int id) ?Producto
            +crear(string nombre, string unidad, string stockTexto, string precioTexto) int
            +actualizar(int id, string nombre, string unidad, string stockTexto, string precioTexto) Producto
            +eliminar(int id) string
        }

        class FacturaServicio {
            -?ConexionBD bd
            -FacturaRepositorioInterface facturas
            -ClienteRepositorioInterface clientes
            -ProductoRepositorioInterface productos
            -AuditoriaRepositorioInterface auditoria
            -?Paginador paginador
            +__construct(?ConexionBD bd, FacturaRepositorioInterface facturas, ClienteRepositorioInterface clientes, ProductoRepositorioInterface productos, AuditoriaRepositorioInterface auditoria, ?Paginador paginador)
            +listarPaginado(string buscar, string fecha, int pagina) array
            +obtenerDatosFormularioVenta() array
            +obtenerComprobante(int idFactura) ?Factura
            +obtenerResumenCancelacion(int idFactura) array
            +registrarVenta(string idClienteTexto, array lineas) array
            +cancelarFactura(int idFactura, string motivo) void
        }

        class HistorialServicio {
            +string[] MODULOS_VALIDOS$
            -?AuditoriaRepositorioInterface auditoria
            +__construct(?AuditoriaRepositorioInterface auditoria)
            +consultarAcciones(string desde, string hasta, string modulo) RegistroAccion[]
            +consultarErroresArchivo(string desde, string hasta, ?string rutaLog) array
        }

        class ReporteServicio {
            +array VISTAS_VENTAS$
            -ReporteRepositorioInterface reportes
            +__construct(ReporteRepositorioInterface reportes)
            +catalogo() array
            +obtenerDefinicion(string clave) ?array
            +obtenerResumenDelDia(string hoy) array
            +consultarVentas(string desde, string hasta, string ver) array
            +consultarUnidadesVendidas(string desde, string hasta) array
            +consultarExistencias() array
            +consultarReporteCatalogo(string clave) array
            +etiquetaPeriodo(string inicio, string ver) string
            +umbralStockBajo() int$
        }

        class ExportadorCsv {
            +exportarSiSolicitado(string nombreArchivo, array columnas, array filas, bool disponible) void$
            +construirContenido(array columnas, array filas) string$
            +escribirEnFlujo(resource flujo, array columnas, array filas) void$
            +sanitizarCelda(string valor, string tipo) string$
        }
    }

    ConexionBD --> ConfiguracionBD : usa
    Paginador --> ConexionBD : consulta
    Paginador ..> Formateador : escapa
    ControladorBase ..> Seguridad : valida CSRF y sesión
    Seguridad ..> Entorno : usa zona y baseUrl
    Formateador ..> Entorno : usa zona horaria
    Validador ..> Entorno : usa ENTERO_MAXIMO
    ManejadorErrores ..> Entorno : usa RUTA_LOG_ERRORES
    ManejadorErrores ..> Formateador : escapa errores
    RepositorioBase --> ConexionBD : ejecuta SQL preparado

    DomainException <|-- ExcepcionDominio
    ExcepcionDominio <|-- ExcepcionValidacion

    Factura *-- DetalleFactura : contiene líneas históricas
    Factura ..> Formateador : esFechaDeHoy()
    Producto ..> Entorno : STOCK_BAJO

    RepositorioInterface <|-- ClienteRepositorioInterface
    RepositorioInterface <|-- ProductoRepositorioInterface
    RepositorioInterface <|-- FacturaRepositorioInterface

    RepositorioBase <|-- ClienteRepositorio
    RepositorioBase <|-- ProductoRepositorio
    RepositorioBase <|-- FacturaRepositorio
    RepositorioBase <|-- AuditoriaRepositorio
    RepositorioBase <|-- ReporteRepositorio

    ClienteRepositorioInterface <|.. ClienteRepositorio
    ProductoRepositorioInterface <|.. ProductoRepositorio
    FacturaRepositorioInterface <|.. FacturaRepositorio
    AuditoriaRepositorioInterface <|.. AuditoriaRepositorio
    ReporteRepositorioInterface <|.. ReporteRepositorio

    ClienteRepositorio ..> Cliente : hidrata
    ProductoRepositorio ..> Producto : hidrata
    FacturaRepositorio ..> Factura : hidrata
    FacturaRepositorio ..> DetalleFactura : hidrata
    AuditoriaRepositorio ..> RegistroAccion : hidrata
    AuditoriaRepositorio ..> ManejadorErrores : registra fallos

    ClienteServicio --> ClienteRepositorioInterface : inyección DIP
    ClienteServicio --> AuditoriaRepositorioInterface : inyección DIP
    ClienteServicio ..> ExcepcionValidacion : lanza
    ClienteServicio ..> ExcepcionDominio : lanza

    ProductoServicio --> ProductoRepositorioInterface : inyección DIP
    ProductoServicio --> AuditoriaRepositorioInterface : inyección DIP
    ProductoServicio ..> ExcepcionValidacion : lanza
    ProductoServicio ..> ExcepcionDominio : lanza

    FacturaServicio --> ConexionBD : transacciones
    FacturaServicio --> FacturaRepositorioInterface : inyección DIP
    FacturaServicio --> ClienteRepositorioInterface : inyección DIP
    FacturaServicio --> ProductoRepositorioInterface : inyección DIP
    FacturaServicio --> AuditoriaRepositorioInterface : inyección DIP
    FacturaServicio ..> ExcepcionValidacion : lanza
    FacturaServicio ..> ExcepcionDominio : lanza

    HistorialServicio --> AuditoriaRepositorioInterface : inyección DIP opcional
    HistorialServicio ..> Entorno : RUTA_LOG_ERRORES
    HistorialServicio ..> Validador : fecha()

    ReporteServicio --> ReporteRepositorioInterface : inyección DIP
    ReporteServicio ..> Entorno : STOCK_BAJO
    ReporteServicio ..> Validador : fecha()
```

## 2. Mapeo de principios SOLID en la arquitectura

| Principio | Aplicación concreta en `src/` |
| :--- | :--- |
| **S — Responsabilidad Única (SRP)** | `ConfiguracionBD` carga credenciales; `ConexionBD` gestiona `mysqli`; `Entorno`/`Validador`/`Formateador`/`Seguridad`/`ManejadorErrores` separan entorno, validación, escape, seguridad y logs; las `Entidades` modelan invariantes; los `Repositorios` ejecutan SQL preparado; los `Servicios` concentran reglas de negocio; `php/*` renderiza HTTP/HTML. |
| **O — Abierto/Cerrado (OCP)** | `RepositorioBase` y `ControladorBase` centralizan operaciones comunes (`consultarUno`, `consultarTodos`, `ejecutarEscritura`, `exigirPost`, `exigirCsrf`, `redirigir`) para incorporar nuevos módulos como `ReporteRepositorio` sin alterar las clases base. |
| **L — Sustitución de Liskov (LSP)** | `ClienteRepositorio`, `ProductoRepositorio` y `FacturaRepositorio` cumplen `RepositorioInterface::buscarPorId(int $id): ?object` con retorno covariante (`?Cliente`, `?Producto`, `?Factura`). |
| **I — Segregación de Interfaces (ISP)** | `AuditoriaRepositorioInterface` y `ReporteRepositorioInterface` no heredan `RepositorioInterface` porque ni auditoría ni reportes buscan entidades por ID; cada módulo expone únicamente su contrato necesario. |
| **D — Inversión de Dependencias (DIP)** | Los servicios (`ClienteServicio`, `ProductoServicio`, `FacturaServicio`, `HistorialServicio`, `ReporteServicio`) reciben interfaces (`*RepositorioInterface`) en su constructor, desacoplando la lógica de negocio de MySQL para probar con dobles sin base de datos. |
