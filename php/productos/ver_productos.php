<?php
/**
 * Archivo: ver_productos.php
 * Módulo: Productos — consulta.
 * Propósito: mostrar el catálogo, existencias, precio vigente y acciones delegando en ProductoServicio.
 * Puntos clave: usa entidades Producto, Paginador POO y escape seguro con Formateador.
 * La baja solo se ofrece sin historial y se envía por POST con token CSRF.
 */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Paginador;
use LaUnica\Core\Seguridad;
use LaUnica\Core\Validador;
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorio;
use LaUnica\Repositorios\ProductoRepositorio;
use LaUnica\Servicios\ProductoServicio;

require __DIR__ . '/../config/conexion.php';

$escapar = static fn (mixed $valor): string => method_exists(Formateador::class, 'escapar')
    ? Formateador::escapar($valor)
    : htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$leerCampo = static fn (array $origen, string $campo): string => method_exists(Validador::class, 'leerTexto')
    ? Validador::leerTexto($origen, $campo)
    : (isset($origen[$campo]) && is_string($origen[$campo]) ? trim($origen[$campo]) : '');
$validarPagina = static function (string $valor): int {
    $numero = method_exists(Validador::class, 'entero')
        ? Validador::entero($valor, 1)
        : filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    return is_int($numero) ? $numero : 1;
};
$tokenCsrf = method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$titulo = 'Productos';
$seccionActiva = 'productos';

$terminoBusqueda = $leerCampo($_GET, 'buscar');
$busquedaActiva = $terminoBusqueda !== '';
$paginaSolicitada = $validarPagina($leerCampo($_GET, 'pagina'));

$productos = [];
$errorFiltro = '';
$errorLectura = false;
$paginacion = null;

try {
    $conexionBd = ($bd ?? null) instanceof ConexionBD
        ? $bd
        : new ConexionBD(ConfiguracionBD::cargar());
    $servicioProductos = new ProductoServicio(
        new ProductoRepositorio($conexionBd),
        new AuditoriaRepositorio($conexionBd),
        new Paginador($conexionBd)
    );
    $paginacion = $servicioProductos->listarPaginado($terminoBusqueda, $paginaSolicitada);
    $productos = $paginacion['filas'];
} catch (ExcepcionValidacion $e) {
    $errorFiltro = $e->getMessage();
} catch (Throwable $e) {
    if (method_exists(ManejadorErrores::class, 'registrar')) {
        ManejadorErrores::registrar('leer_productos', $e);
    } elseif (function_exists('registrarErrorServidor')) {
        registrarErrorServidor('leer_productos', $e);
    }
    $errorLectura = true;
}

$mensajeTexto = $leerCampo($_GET, 'mensaje');

require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista acciones-superiores">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= $escapar($baseUrlVista) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Productos</span>
        </nav>
        <h1 class="encabezado-titulo">Listado de productos</h1>
        <p class="encabezado-descripcion">Supervisión de inventario comercial, unidades de venta, existencias actuales y tarifas unitarias.</p>
    </div>
    <div class="encabezado-acciones">
        <a class="boton" href="crear_producto.php">
            <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Crear producto</span>
        </a>
    </div>
</div>

<?php if ($mensajeTexto !== ''): ?>
    <div class="mensaje alerta" role="status">
        <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
            <polyline points="22 4 12 14.01 9 11.01" />
        </svg>
        <div class="alerta-contenido"><?= $escapar($mensajeTexto) ?></div>
    </div>
<?php endif; ?>

<form class="filtro-busqueda" method="get" action="ver_productos.php" role="search">
    <div class="campo">
        <label for="buscar-productos">Buscar por ID o nombre</label>
        <input id="buscar-productos" name="buscar" type="search" maxlength="100" value="<?= $escapar($terminoBusqueda) ?>" placeholder="Escribe un ID o nombre" autocomplete="off">
    </div>
    <div class="filtro-acciones">
        <button class="boton" type="submit">Buscar</button>
        <?php if ($busquedaActiva): ?>
            <a class="boton secundario" href="ver_productos.php">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($errorFiltro !== ''): ?>
    <div class="mensaje error alerta alerta-error" role="alert"><?= $escapar($errorFiltro) ?></div>
<?php elseif ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudo cargar el listado de productos. Inténtalo de nuevo más tarde.</div>
<?php elseif ($productos === [] && $busquedaActiva): ?>
    <div class="sin-datos estado-vacio">
        <h2 class="estado-vacio-titulo">No se encontraron productos</h2>
        <p class="estado-vacio-texto">No hay resultados para “<?= $escapar($terminoBusqueda) ?>”. Prueba con otro ID o nombre.</p>
        <a class="boton secundario" href="ver_productos.php">Limpiar búsqueda</a>
    </div>
<?php elseif ($productos === []): ?>
    <div class="sin-datos estado-vacio">
        <svg class="estado-vacio-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
            <line x1="12" y1="22" x2="12" y2="12" />
        </svg>
        <h2 class="estado-vacio-titulo">Todavía no hay productos registrados</h2>
        <p class="estado-vacio-texto">Registra los primeros productos del inventario con sus existencias y precios unitarios para iniciar las ventas.</p>
        <a class="boton" href="crear_producto.php">
            <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Crear primer producto</span>
        </a>
    </div>
<?php else: ?>
    <div class="tabla-wrap tabla-contenedor">
        <table class="tabla listado-adaptable" role="table">
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">ID</th>
                    <th role="columnheader" scope="col">Nombre</th>
                    <th role="columnheader" scope="col">Unidad</th>
                    <th role="columnheader" scope="col">Existencias</th>
                    <th role="columnheader" scope="col" class="texto-derecha">Precio unitario</th>
                    <th role="columnheader" scope="col">Detalles</th>
                    <th role="columnheader" scope="col" class="texto-derecha">Acciones</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <?php foreach ($productos as $producto): ?>
                    <tr role="row">
                        <td role="cell">
                            <span class="listado-etiqueta" aria-hidden="true">ID</span>
                            <span class="chip-id">#<?= $escapar($producto->id()) ?></span>
                        </td>
                        <td role="cell">
                            <span class="listado-etiqueta" aria-hidden="true">Nombre</span>
                            <span class="celda-destacada"><?= $escapar($producto->nombre()) ?></span>
                        </td>
                        <td role="cell">
                            <span class="listado-etiqueta" aria-hidden="true">Unidad</span>
                            <span class="insignia-unidad"><?= $escapar($producto->unidadMedida()) ?></span>
                        </td>
                        <td role="cell">
                            <span class="listado-etiqueta" aria-hidden="true">Existencias</span>
                            <?php if ($producto->estaAgotado()): ?>
                                <span class="insignia-stock agotado">0 (Agotado)</span>
                            <?php else: ?>
                                <span class="insignia-stock disponible"><?= $escapar($producto->stock()) ?></span>
                            <?php endif; ?>
                        </td>
                        <td role="cell" class="celda-precio">
                            <span class="listado-etiqueta" aria-hidden="true">Precio unitario</span>
                            $ <?= number_format((float)$producto->precioUnitario(), 2, ',', '.') ?>
                        </td>
                        <td role="cell">
                            <span class="listado-etiqueta" aria-hidden="true">Detalles</span>
                            <span class="insignia-facturas <?= $producto->totalDetalles() > 0 ? 'con-facturas' : 'sin-facturas' ?>">
                                <?= $escapar($producto->totalDetalles()) ?> <?= $producto->totalDetalles() === 1 ? 'detalle' : 'detalles' ?>
                            </span>
                        </td>
                        <td role="cell" class="listado-acciones">
                            <span class="listado-etiqueta" aria-hidden="true">Acciones</span>
                            <div class="acciones acciones-listado">
                                <a class="editar" href="editar_producto.php?id=<?= $escapar($producto->id()) ?>" title="Editar producto #<?= $escapar($producto->id()) ?>">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                    </svg>
                                    <span>Editar</span>
                                </a>
                                <?php if ($producto->puedeEliminarse()): ?>
                                    <form method="post" action="eliminar_producto.php">
                                        <?php if ($tokenCsrf !== null): ?>
                                            <input type="hidden" name="csrf_token" value="<?= $escapar($tokenCsrf) ?>">
                                        <?php endif; ?>
                                        <input type="hidden" name="id_producto" value="<?= $escapar($producto->id()) ?>">
                                        <button type="submit" class="boton-peligro" title="Eliminar producto #<?= $escapar($producto->id()) ?>">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="3 6 5 6 21 6" />
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                            </svg>
                                            <span>Eliminar</span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="bloqueado etiqueta-bloqueado" title="No se permite eliminar productos que estén incluidos en detalles de factura">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                        </svg>
                                        <span>En facturas</span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="nota nota-informativa">
        <svg class="nota-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="16" x2="12" y2="12" />
            <line x1="12" y1="8" x2="12.01" y2="8" />
        </svg>
        <span>No se permite eliminar productos que estén incluidos en detalles de factura.</span>
    </div>
<?php endif; ?>
<?= Paginador::renderizar($paginacion, $_GET) ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
