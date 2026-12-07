<?php
/**
 * Archivo: ver_facturas.php
 * Módulo: Facturas — consulta.
 * Propósito: buscar ventas y mostrar su estado, fecha, líneas y total delegando en FacturaServicio.
 * Puntos clave: usa Paginador POO, escape con Formateador y formato COP consistente.
 */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Paginador;
use LaUnica\Core\Validador;
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorio;
use LaUnica\Repositorios\ClienteRepositorio;
use LaUnica\Repositorios\FacturaRepositorio;
use LaUnica\Repositorios\ProductoRepositorio;
use LaUnica\Servicios\FacturaServicio;

require __DIR__ . '/../config/conexion.php';

$escapar = static fn (mixed $valor): string => method_exists(Formateador::class, 'escapar')
    ? Formateador::escapar($valor)
    : htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$moneda = static fn (mixed $valor): string => method_exists(Formateador::class, 'monedaCop')
    ? Formateador::monedaCop($valor)
    : '$' . number_format((float)$valor, 2, ',', '.') . ' COP';
$leerCampo = static fn (array $origen, string $campo): string => method_exists(Validador::class, 'leerTexto')
    ? Validador::leerTexto($origen, $campo)
    : (isset($origen[$campo]) && is_string($origen[$campo]) ? trim($origen[$campo]) : '');
$validarPagina = static function (string $valor): int {
    $numero = method_exists(Validador::class, 'entero')
        ? Validador::entero($valor, 1)
        : filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    return is_int($numero) ? $numero : 1;
};
$formatearFecha = static function (mixed $valor): string {
    $texto = is_string($valor) ? trim($valor) : '';
    if ($texto === '') {
        return 'Sin fecha registrada';
    }
    try {
        return (new DateTimeImmutable($texto))->format('d/m/Y H:i');
    } catch (Throwable) {
        return $texto;
    }
};
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$titulo = 'Facturas';
$seccionActiva = 'facturas';
$terminoBusqueda = $leerCampo($_GET, 'buscar');
$fechaBusqueda = $leerCampo($_GET, 'fecha');
$paginaSolicitada = $validarPagina($leerCampo($_GET, 'pagina'));
$errorFiltro = '';
$errorLectura = false;
$facturas = [];
$paginacion = null;

try {
    $conexionBd = ($bd ?? null) instanceof ConexionBD
        ? $bd
        : new ConexionBD(ConfiguracionBD::cargar());
    $servicioFacturas = new FacturaServicio(
        $conexionBd,
        new FacturaRepositorio($conexionBd),
        new ClienteRepositorio($conexionBd),
        new ProductoRepositorio($conexionBd),
        new AuditoriaRepositorio($conexionBd),
        new Paginador($conexionBd)
    );
    $paginacion = $servicioFacturas->listarPaginado($terminoBusqueda, $fechaBusqueda, $paginaSolicitada);
    $facturas = $paginacion['filas'];
} catch (ExcepcionValidacion $e) {
    $errorFiltro = $e->getMessage();
} catch (Throwable $e) {
    if (method_exists(ManejadorErrores::class, 'registrar')) {
        ManejadorErrores::registrar('leer_facturas', $e);
    } elseif (function_exists('registrarErrorServidor')) {
        registrarErrorServidor('leer_facturas', $e);
    }
    $errorLectura = true;
}

require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista acciones-superiores">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= $escapar($baseUrlVista) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Facturas</span>
        </nav>
        <h1 class="encabezado-titulo">Facturas</h1>
        <p class="encabezado-descripcion">Busca ventas por número, cliente o fecha y consulta su comprobante interno.</p>
    </div>
    <div class="encabezado-acciones">
        <a class="boton" href="crear_factura.php">Crear factura</a>
    </div>
</div>

<form class="filtros-facturas" method="get" action="ver_facturas.php" role="search" aria-label="Buscar facturas">
    <div class="campo">
        <label for="buscar-facturas">N.º de factura, documento o nombre del cliente</label>
        <input id="buscar-facturas" name="buscar" type="search" maxlength="100" value="<?= $escapar($terminoBusqueda) ?>" placeholder="Ej. 120 o María Gómez" autocomplete="off">
    </div>
    <div class="campo">
        <label for="fecha-facturas">Fecha de la factura</label>
        <input id="fecha-facturas" name="fecha" type="date" value="<?= $escapar($fechaBusqueda) ?>">
    </div>
    <div class="filtro-acciones">
        <button type="submit">Buscar</button>
        <?php if ($terminoBusqueda !== '' || $fechaBusqueda !== ''): ?>
            <a class="boton secundario" href="ver_facturas.php">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($errorFiltro !== ''): ?>
    <div class="mensaje error alerta alerta-error" role="alert"><?= $escapar($errorFiltro) ?></div>
<?php elseif ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudieron cargar las facturas. Inténtalo de nuevo más tarde.</div>
<?php elseif ($facturas === []): ?>
    <div class="sin-datos estado-vacio" role="status">
        <h2 class="estado-vacio-titulo"><?= $terminoBusqueda !== '' || $fechaBusqueda !== '' ? 'No se encontraron facturas' : 'Todavía no hay facturas' ?></h2>
        <p class="estado-vacio-texto"><?= $terminoBusqueda !== '' || $fechaBusqueda !== '' ? 'No hay resultados con esos criterios. Prueba con otro número, documento, nombre o fecha.' : 'Las ventas registradas aparecerán aquí para su consulta e impresión.' ?></p>
        <?php if ($terminoBusqueda !== '' || $fechaBusqueda !== ''): ?>
            <a class="boton secundario" href="ver_facturas.php">Limpiar búsqueda</a>
        <?php else: ?>
            <a class="boton" href="crear_factura.php">Crear factura</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?= Paginador::renderizar($paginacion, $_GET) ?>
    <div class="tabla-wrap tabla-contenedor">
        <table class="tabla listado-adaptable" role="table">
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Factura</th>
                    <th role="columnheader" scope="col">Fecha</th>
                    <th role="columnheader" scope="col">Cliente</th>
                    <th role="columnheader" scope="col">Estado</th>
                    <th role="columnheader" scope="col" class="texto-centro">Líneas</th>
                    <th role="columnheader" scope="col" class="texto-derecha">Total</th>
                    <th role="columnheader" scope="col" class="texto-derecha">Acciones</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <?php foreach ($facturas as $factura): ?>
                    <?php $fechaMostrar = $formatearFecha($factura['fecha_factura'] ?? null); ?>
                    <tr role="row">
                        <td role="cell"><span class="listado-etiqueta" aria-hidden="true">Factura</span><span class="chip-id">#<?= (int)$factura['id_factura'] ?></span></td>
                        <td role="cell"><span class="listado-etiqueta" aria-hidden="true">Fecha</span><span class="celda-fecha"><?= $escapar($fechaMostrar) ?></span></td>
                        <td role="cell"><span class="listado-etiqueta" aria-hidden="true">Cliente</span><span class="celda-destacada"><?= $escapar($factura['cliente']) ?></span></td>
                        <td role="cell"><span class="listado-etiqueta" aria-hidden="true">Estado</span><span class="estado-factura <?= strtolower($escapar($factura['estado_factura'])) ?>"><span aria-hidden="true"><?= $factura['estado_factura'] === 'Pagado' ? '✓' : '×' ?></span> <?= $escapar($factura['estado_factura']) ?></span></td>
                        <td role="cell" class="texto-centro"><span class="listado-etiqueta" aria-hidden="true">Líneas</span><?= (int)$factura['cantidad_lineas'] ?></td>
                        <td role="cell" class="texto-derecha celda-destacada"><span class="listado-etiqueta" aria-hidden="true">Total</span><?= $escapar($moneda($factura['total_factura'])) ?></td>
                        <td role="cell" class="listado-acciones texto-derecha"><span class="listado-etiqueta" aria-hidden="true">Acciones</span><a class="boton boton-secundario boton-factura-detalle" href="imprimir_factura.php?id=<?= (int)$factura['id_factura'] ?>">Ver / imprimir</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= Paginador::renderizar($paginacion, $_GET) ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
