<?php
/**
 * Archivo: ventas.php
 * Módulo: Reportes — ventas.
 * Propósito: responder cuánto se vendió en un rango de fechas, ya sea factura por factura (cierre de
 * caja) o agrupado por día, semana, mes o año (tendencia).
 */

declare(strict_types=1);

use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Validador;
use LaUnica\Servicios\ExportadorCsv;
use LaUnica\Servicios\ReporteServicio;

require __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/datos_reportes.php';

$titulo = 'Ventas';
$seccionActiva = 'reportes';
$vistas = ReporteServicio::VISTAS_VENTAS;
$hoy = date('Y-m-d');
$desde = Validador::leerTexto($_GET + ['desde' => $hoy], 'desde');
$hasta = Validador::leerTexto($_GET + ['hasta' => $hoy], 'hasta');
$ver = Validador::leerTexto($_GET + ['ver' => 'factura'], 'ver');
$errorFiltro = '';
$errorLectura = false;
$servicioReportes = null;
$filas = [];
$ventas = 0;
$totalVendido = 0.0;
$promedio = 0.0;
$canceladas = 0;
$totalCancelado = 0.0;

try {
    $servicioReportes = crearServicioReportes($bd ?? null);
    $resultado = $servicioReportes->consultarVentas($desde, $hasta, $ver);
    $filas = $resultado['filas'];
    $ventas = $resultado['ventas'];
    $totalVendido = $resultado['total_vendido'];
    $promedio = $resultado['promedio'];
    $canceladas = $resultado['canceladas'];
    $totalCancelado = $resultado['total_cancelado'];
} catch (InvalidArgumentException $e) {
    $errorFiltro = $e->getMessage();
} catch (Throwable $e) {
    ManejadorErrores::registrar('reporte_ventas', $e);
    $errorLectura = true;
}

$columnasCsv = $ver === 'factura' ? [
    ['campo' => 'id_factura', 'titulo' => 'Factura'],
    ['campo' => 'fecha_factura', 'titulo' => 'Fecha'],
    ['campo' => 'cliente', 'titulo' => 'Cliente'],
    ['campo' => 'estado_factura', 'titulo' => 'Estado'],
    ['campo' => 'total_factura', 'titulo' => 'Total (COP)', 'tipo' => 'moneda'],
] : [
    ['campo' => 'inicio_periodo', 'titulo' => 'Inicio del período'],
    ['campo' => 'ventas', 'titulo' => 'Ventas pagadas'],
    ['campo' => 'total_vendido', 'titulo' => 'Total vendido (COP)', 'tipo' => 'moneda'],
    ['campo' => 'canceladas', 'titulo' => 'Facturas canceladas'],
    ['campo' => 'total_cancelado', 'titulo' => 'Total cancelado (COP)', 'tipo' => 'moneda'],
];
ExportadorCsv::exportarSiSolicitado('ventas', $columnasCsv, $filas, $errorFiltro === '' && !$errorLectura);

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
            <span>Ventas</span>
        </nav>
        <h1 class="encabezado-titulo">Ventas</h1>
        <p class="encabezado-descripcion">Por factura para el cierre de caja, o por día, semana, mes o año para ver cómo van las ventas. Solo las facturas pagadas suman.</p>
    </div>
</div>

<form class="filtros-facturas filtros-historial" method="get" data-carga action="ventas.php" aria-label="Filtrar ventas">
    <div class="campo">
        <label for="desde">Desde</label>
        <input id="desde" name="desde" type="date" value="<?= Formateador::escapar($desde) ?>" required>
    </div>
    <div class="campo">
        <label for="hasta">Hasta</label>
        <input id="hasta" name="hasta" type="date" value="<?= Formateador::escapar($hasta) ?>" required>
    </div>
    <div class="campo">
        <label for="ver">Ver por</label>
        <select id="ver" name="ver">
            <?php foreach ($vistas as $valor => $texto): ?>
                <option value="<?= Formateador::escapar($valor) ?>"<?= $valor === $ver ? ' selected' : '' ?>><?= Formateador::escapar($texto) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filtro-acciones">
        <button type="submit">Consultar</button>
        <a class="boton secundario" href="ventas.php">Hoy</a>
    </div>
</form>

<?php if ($errorFiltro !== ''): ?>
    <div class="mensaje error alerta alerta-error" role="alert"><?= Formateador::escapar($errorFiltro) ?></div>
<?php elseif ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudo generar el reporte. Revisa que los procedimientos de ventas existan en la base de datos; el detalle quedó en Historial › Errores.</div>
<?php else: ?>
    <section class="tarjetas reportes-resumen-grid" aria-label="Totales del rango">
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Total vendido</h2>
            <p class="reportes-resumen-valor"><?= Formateador::escapar(Formateador::monedaCop($totalVendido)) ?></p>
            <p class="reportes-resumen-detalle">Solo facturas pagadas.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Ventas</h2>
            <p class="reportes-resumen-valor"><?= number_format($ventas, 0, ',', '.') ?></p>
            <p class="reportes-resumen-detalle">Facturas pagadas en el rango.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Promedio por venta</h2>
            <p class="reportes-resumen-valor"><?= Formateador::escapar(Formateador::monedaCop($promedio)) ?></p>
            <p class="reportes-resumen-detalle">Total vendido ÷ número de ventas.</p>
        </article>
        <article class="reportes-resumen-card">
            <h2 class="modulo-titulo">Canceladas</h2>
            <p class="reportes-resumen-valor"><?= number_format($canceladas, 0, ',', '.') ?></p>
            <p class="reportes-resumen-detalle">Por <?= Formateador::escapar(Formateador::monedaCop($totalCancelado)) ?>; no suman al total vendido.</p>
        </article>
    </section>

    <?php if ($filas === []): ?>
        <div class="sin-datos estado-vacio" role="status">
            <h2 class="estado-vacio-titulo">No hay facturas en este rango</h2>
            <p class="estado-vacio-texto">Prueba con otras fechas.</p>
        </div>
    <?php elseif ($ver === 'factura'): ?>
        <div class="tabla-wrap tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th scope="col">Factura</th>
                        <th scope="col">Fecha y hora</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="texto-derecha">Total</th>
                        <th scope="col" class="texto-derecha no-imprimir-reporte">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filas as $factura): ?>
                        <tr>
                            <td><span class="chip-id">#<?= (int)$factura['id_factura'] ?></span></td>
                            <td><span class="celda-fecha"><?= Formateador::escapar(date('d/m/Y H:i', strtotime((string)$factura['fecha_factura']))) ?></span></td>
                            <td><?= Formateador::escapar($factura['cliente']) ?></td>
                            <td><span class="estado-factura <?= strtolower(Formateador::escapar($factura['estado_factura'])) ?>"><span aria-hidden="true"><?= $factura['estado_factura'] === 'Pagado' ? '✓' : '×' ?></span> <?= Formateador::escapar($factura['estado_factura']) ?></span></td>
                            <td class="texto-derecha celda-destacada"><?= Formateador::escapar(Formateador::monedaCop($factura['total_factura'])) ?></td>
                            <td class="texto-derecha no-imprimir-reporte"><a class="boton secundario boton-factura-detalle" href="<?= Formateador::escapar($baseUrl) ?>/php/facturas/imprimir_factura.php?id=<?= (int)$factura['id_factura'] ?>">Ver factura</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="tabla-wrap tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr>
                        <th scope="col"><?= Formateador::escapar($vistas[$ver]) ?></th>
                        <th scope="col" class="texto-derecha">Ventas</th>
                        <th scope="col" class="texto-derecha">Total vendido</th>
                        <th scope="col" class="texto-derecha">Canceladas</th>
                        <th scope="col" class="texto-derecha">Total cancelado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filas as $periodo): ?>
                        <tr>
                            <td><?= Formateador::escapar($servicioReportes->etiquetaPeriodo((string)$periodo['inicio_periodo'], $ver)) ?></td>
                            <td class="texto-derecha"><?= number_format((int)$periodo['ventas'], 0, ',', '.') ?></td>
                            <td class="texto-derecha celda-destacada"><?= Formateador::escapar(Formateador::monedaCop($periodo['total_vendido'])) ?></td>
                            <td class="texto-derecha"><?= number_format((int)$periodo['canceladas'], 0, ',', '.') ?></td>
                            <td class="texto-derecha"><?= Formateador::escapar(Formateador::monedaCop($periodo['total_cancelado'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
