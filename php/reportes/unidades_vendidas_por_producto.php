<?php
/**
 * Archivo: unidades_vendidas_por_producto.php
 * Módulo: Reportes — unidades vendidas por producto.
 * Propósito: mostrar qué productos se venden más en un rango de fechas.
 */

declare(strict_types=1);

use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Validador;
use LaUnica\Servicios\ExportadorCsv;

require __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/datos_reportes.php';

$titulo = 'Unidades vendidas por producto';
$seccionActiva = 'reportes';
$hoy = date('Y-m-d');
$desde = Validador::leerTexto($_GET + ['desde' => $hoy], 'desde');
$hasta = Validador::leerTexto($_GET + ['hasta' => $hoy], 'hasta');
$errorFiltro = '';
$errorLectura = false;
$productos = [];
$totalUnidades = 0;
$totalVendido = 0.0;

try {
    $servicioReportes = crearServicioReportes($bd ?? null);
    $resultado = $servicioReportes->consultarUnidadesVendidas($desde, $hasta);
    $productos = $resultado['filas'];
    $totalUnidades = $resultado['total_unidades'];
    $totalVendido = $resultado['total_vendido'];
} catch (InvalidArgumentException $e) {
    $errorFiltro = $e->getMessage();
} catch (Throwable $e) {
    ManejadorErrores::registrar('reporte_unidades_vendidas', $e);
    $errorLectura = true;
}

$columnasCsv = [
    ['campo' => 'id_producto', 'titulo' => 'ID producto'],
    ['campo' => 'producto', 'titulo' => 'Producto'],
    ['campo' => 'unidades_vendidas', 'titulo' => 'Unidades vendidas'],
    ['campo' => 'total_vendido', 'titulo' => 'Total vendido (COP)', 'tipo' => 'moneda'],
];
ExportadorCsv::exportarSiSolicitado('unidades-vendidas', $columnasCsv, $productos, $errorFiltro === '' && !$errorLectura);

require __DIR__ . '/../includes/menu.php';
require __DIR__ . '/acciones_impresion.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= Formateador::escapar($baseUrl) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <a href="ver_reportes.php">Reportes</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Unidades vendidas</span>
        </nav>
        <h1 class="encabezado-titulo">Unidades vendidas por producto</h1>
        <p class="encabezado-descripcion">Productos más vendidos primero. Solo cuenta facturas pagadas; las canceladas no suman.</p>
    </div>
</div>

<form class="filtros-facturas" method="get" data-carga action="unidades_vendidas_por_producto.php" aria-label="Filtrar por fechas">
    <div class="campo">
        <label for="desde">Desde</label>
        <input id="desde" name="desde" type="date" value="<?= Formateador::escapar($desde) ?>" required>
    </div>
    <div class="campo">
        <label for="hasta">Hasta</label>
        <input id="hasta" name="hasta" type="date" value="<?= Formateador::escapar($hasta) ?>" required>
    </div>
    <div class="filtro-acciones">
        <button type="submit">Consultar</button>
        <a class="boton secundario" href="unidades_vendidas_por_producto.php">Hoy</a>
    </div>
</form>

<?php if ($errorFiltro !== ''): ?>
    <div class="mensaje error alerta alerta-error" role="alert"><?= Formateador::escapar($errorFiltro) ?></div>
<?php elseif ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudo generar el reporte. Revisa que el procedimiento reporte_unidades_vendidas exista en la base de datos.</div>
<?php else: ?>
    <section class="tarjetas reportes-resumen-grid" aria-label="Totales del período">
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Total vendido</h2>
            <p class="reportes-resumen-valor"><?= Formateador::escapar(Formateador::monedaCop($totalVendido)) ?></p>
            <p class="reportes-resumen-detalle">Solo facturas pagadas.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Unidades vendidas</h2>
            <p class="reportes-resumen-valor"><?= number_format($totalUnidades, 0, ',', '.') ?></p>
            <p class="reportes-resumen-detalle">Suma de todos los productos.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Productos</h2>
            <p class="reportes-resumen-valor"><?= count($productos) ?></p>
            <p class="reportes-resumen-detalle">Productos distintos vendidos.</p>
        </article>
    </section>

    <?php if ($productos === []): ?>
    <div class="sin-datos estado-vacio" role="status">
        <h2 class="estado-vacio-titulo">No hay productos vendidos en este período</h2>
        <p class="estado-vacio-texto">Prueba con otro rango de fechas.</p>
    </div>
    <?php else: ?>
    <div class="tabla-wrap tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col">Unidad</th>
                    <th scope="col" class="texto-derecha">Unidades vendidas</th>
                    <th scope="col" class="texto-derecha">Total vendido</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td><?= Formateador::escapar($producto['producto']) ?></td>
                        <td><span class="insignia-unidad"><?= Formateador::escapar($producto['unidad_medida']) ?></span></td>
                        <td class="texto-derecha"><?= number_format((int)$producto['unidades_vendidas'], 0, ',', '.') ?></td>
                        <td class="texto-derecha celda-destacada"><?= Formateador::escapar(Formateador::monedaCop($producto['total_vendido'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
