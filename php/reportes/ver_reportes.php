<?php
/**
 * Archivo: ver_reportes.php
 * Módulo: Reportes — resumen del día.
 * Propósito: mostrar de un vistazo las ventas de hoy, los productos vendidos hoy y las existencias
 * agotadas o bajas, con acceso a cada uno de los tres reportes.
 */

declare(strict_types=1);

use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;

require __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/datos_reportes.php';

$titulo = 'Reportes';
$seccionActiva = 'reportes';
$hoy = date('Y-m-d');
$errorLectura = false;
$resumen = [];
$catalogoReportes = [];

try {
    $servicioReportes = crearServicioReportes($bd ?? null);
    $resumen = $servicioReportes->obtenerResumenDelDia($hoy);
    $catalogoReportes = $servicioReportes->catalogo();
} catch (Throwable $e) {
    ManejadorErrores::registrar('resumen_reportes', $e);
    $errorLectura = true;
    $catalogoReportes = catalogoReportes();
}

require __DIR__ . '/../includes/menu.php';
require __DIR__ . '/acciones_impresion.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= Formateador::escapar($baseUrl) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Reportes</span>
        </nav>
        <h1 class="encabezado-titulo">Reportes</h1>
        <p class="encabezado-descripcion">Resumen de hoy, <?= Formateador::escapar(date('d/m/Y')) ?>. Abre cada reporte para ver el detalle o consultar otras fechas.</p>
    </div>
</div>

<?php if ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudo generar el resumen. Revisa que los procedimientos de <code>referencias/db.sql</code> existan en la base de datos.</div>
<?php else: ?>
    <section class="tarjetas reportes-resumen-grid" aria-label="Resumen de hoy">
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Ventas de hoy</h2>
            <p class="reportes-resumen-valor"><?= Formateador::escapar(Formateador::monedaCop($resumen['total_hoy'])) ?></p>
            <p class="reportes-resumen-detalle"><?= (int)$resumen['ventas_hoy'] ?> <?= $resumen['ventas_hoy'] === 1 ? 'factura pagada' : 'facturas pagadas' ?>.</p>
            <p>Para caja. Permite cerrar el día y comparar cuánto se vendió en otros períodos.</p>
            <div class="modulo-acciones"><a class="boton" href="ventas.php">Ventas</a></div>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Unidades vendidas hoy</h2>
            <p class="reportes-resumen-valor"><?= number_format((int)$resumen['unidades_hoy'], 0, ',', '.') ?></p>
            <p class="reportes-resumen-detalle">De <?= (int)$resumen['productos_hoy'] ?> <?= $resumen['productos_hoy'] === 1 ? 'producto' : 'productos distintos' ?>.</p>
            <p>Para inventario. Ayuda a identificar qué productos tienen más demanda.</p>
            <div class="modulo-acciones"><a class="boton" href="unidades_vendidas_por_producto.php">Unidades vendidas</a></div>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Existencias</h2>
            <p class="reportes-resumen-valor"><?= (int)$resumen['agotados'] ?> agotados · <?= (int)$resumen['bajos'] ?> bajos</p>
            <p class="reportes-resumen-detalle">«Bajo» = <?= (int)$resumen['stock_bajo'] ?> unidades o menos.</p>
            <p>Para inventario. Ayuda a decidir qué productos reponer primero.</p>
            <div class="modulo-acciones"><a class="boton" href="existencias_productos.php">Existencias</a></div>
        </article>
    </section>
<?php endif; ?>
<section class="panel-reporte solo-pantalla" aria-labelledby="reportes-adicionales">
    <h2 id="reportes-adicionales" class="modulo-titulo">Clientes y detalle de ventas</h2>
    <p>Consulta el historial completo. Estos reportes no se limitan a las ventas de hoy.</p>
    <div class="tarjetas reportes-resumen-grid">
        <?php foreach ($catalogoReportes as $clave => $reporte): ?>
            <?php if (!in_array($clave, ['clientes', 'detalle_facturas'], true)) { continue; } ?>
            <article class="reportes-resumen-card">
                <h3 class="modulo-titulo"><?= Formateador::escapar($reporte['titulo']) ?></h3>
                <p class="reportes-resumen-descripcion"><?= Formateador::escapar($reporte['descripcion']) ?></p>
                <a class="boton secundario" href="<?= Formateador::escapar($reporte['archivo']) ?>">Consultar reporte</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/pie.php'; ?>
