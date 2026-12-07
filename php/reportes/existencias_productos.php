<?php
/**
 * Archivo: existencias_productos.php
 * Módulo: Reportes — existencias de productos.
 * Propósito: mostrar qué productos están agotados o con pocas unidades para saber qué pedir.
 */

declare(strict_types=1);

use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Servicios\ExportadorCsv;

require __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/datos_reportes.php';

$titulo = 'Existencias de productos';
$seccionActiva = 'reportes';
$errorLectura = false;
$productos = [];
$agotados = 0;
$bajos = 0;
$valorInventario = 0.0;
$stockBajo = Entorno::STOCK_BAJO;

try {
    $servicioReportes = crearServicioReportes($bd ?? null);
    $resultado = $servicioReportes->consultarExistencias();
    $productos = $resultado['filas'];
    $agotados = $resultado['agotados'];
    $bajos = $resultado['bajos'];
    $valorInventario = $resultado['valor_inventario'];
    $stockBajo = $resultado['stock_bajo'];
} catch (Throwable $e) {
    ManejadorErrores::registrar('reporte_existencias', $e);
    $errorLectura = true;
}

$columnasCsv = [
    ['campo' => 'id_producto', 'titulo' => 'ID producto'],
    ['campo' => 'nombre', 'titulo' => 'Producto'],
    ['campo' => 'unidad_medida', 'titulo' => 'Unidad de medida'],
    ['campo' => 'stock', 'titulo' => 'Existencias'],
    ['campo' => 'precio_unitario', 'titulo' => 'Precio vigente (COP)', 'tipo' => 'moneda'],
];
ExportadorCsv::exportarSiSolicitado('existencias', $columnasCsv, $productos, !$errorLectura);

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
            <span>Existencias</span>
        </nav>
        <h1 class="encabezado-titulo">Existencias de productos</h1>
        <p class="encabezado-descripcion">Productos con menos unidades primero. «Bajo» significa <?= $stockBajo ?> unidades o menos.</p>
    </div>
</div>

<?php if ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudo generar el reporte. Revisa que el procedimiento reporte_existencias exista en la base de datos.</div>
<?php elseif ($productos === []): ?>
    <div class="sin-datos estado-vacio" role="status">
        <h2 class="estado-vacio-titulo">Todavía no hay productos registrados</h2>
        <a class="boton" href="<?= Formateador::escapar($baseUrl) ?>/php/productos/crear_producto.php">Crear producto</a>
    </div>
<?php else: ?>
    <section class="tarjetas reportes-resumen-grid" aria-label="Resumen de existencias">
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Agotados</h2>
            <p class="reportes-resumen-valor"><?= $agotados ?></p>
            <p class="reportes-resumen-detalle">Sin unidades; no se pueden vender.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Bajos</h2>
            <p class="reportes-resumen-valor"><?= $bajos ?></p>
            <p class="reportes-resumen-detalle">Entre 1 y <?= $stockBajo ?> unidades; conviene reponer.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Productos</h2>
            <p class="reportes-resumen-valor"><?= count($productos) ?></p>
            <p class="reportes-resumen-detalle">Total de productos registrados.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Valor del inventario</h2>
            <p class="reportes-resumen-valor"><?= Formateador::escapar(Formateador::monedaCop($valorInventario)) ?></p>
            <p class="reportes-resumen-detalle">Existencias × precio actual de cada producto.</p>
        </article>
    </section>

    <div class="tabla-wrap tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col">Unidad</th>
                    <th scope="col" class="texto-derecha">Existencias</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="texto-derecha">Precio</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <?php $stock = (int)$producto['stock']; ?>
                    <tr>
                        <td><?= Formateador::escapar($producto['nombre']) ?></td>
                        <td><span class="insignia-unidad"><?= Formateador::escapar($producto['unidad_medida']) ?></span></td>
                        <td class="texto-derecha"><?= number_format($stock, 0, ',', '.') ?></td>
                        <td>
                            <?php if ($stock === 0): ?>
                                <span class="insignia-stock agotado">Agotado</span>
                            <?php elseif ($stock <= $stockBajo): ?>
                                <span class="insignia-stock bajo">Bajo</span>
                            <?php else: ?>
                                <span class="insignia-stock disponible">Disponible</span>
                            <?php endif; ?>
                        </td>
                        <td class="texto-derecha"><?= Formateador::escapar(Formateador::monedaCop($producto['precio_unitario'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
