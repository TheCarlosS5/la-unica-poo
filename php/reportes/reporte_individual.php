<?php
// Plantilla reutilizable para mostrar los reportes auxiliares del catálogo.

declare(strict_types=1);

use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Servicios\ExportadorCsv;

require __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/datos_reportes.php';

$catalogo = catalogoReportes();
if (!isset($tipoReporte) || !is_string($tipoReporte) || !isset($catalogo[$tipoReporte])) {
    http_response_code(404);
    exit('El reporte solicitado no está disponible.');
}

$reporteSeleccionado = $catalogo[$tipoReporte];
$titulo = $reporteSeleccionado['titulo'];
$seccionActiva = 'reportes';
$errorLectura = false;
$filasReporte = [];

try {
    $servicioReportes = crearServicioReportes($bd ?? null);
    $filasReporte = $servicioReportes->consultarReporteCatalogo($tipoReporte);
} catch (Throwable $e) {
    ManejadorErrores::registrar('leer_reporte_' . $tipoReporte, $e);
    http_response_code(500);
    $errorLectura = true;
}

$columnasCsv = $reporteSeleccionado['columnas'];
ExportadorCsv::exportarSiSolicitado(
    pathinfo((string)$reporteSeleccionado['archivo'], PATHINFO_FILENAME),
    $columnasCsv,
    $filasReporte,
    !$errorLectura
);

require __DIR__ . '/../includes/menu.php';
require __DIR__ . '/acciones_impresion.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= Formateador::escapar($baseUrl) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <a href="<?= Formateador::escapar($baseUrl) ?>/php/reportes/ver_reportes.php">Reportes</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span><?= Formateador::escapar($reporteSeleccionado['titulo']) ?></span>
        </nav>
        <h1 class="encabezado-titulo"><?= Formateador::escapar($reporteSeleccionado['titulo']) ?></h1>
        <p class="encabezado-descripcion"><?= Formateador::escapar($reporteSeleccionado['descripcion']) ?></p>
    </div>
</div>

<div class="filtro-acciones">
    <a class="boton secundario" href="<?= Formateador::escapar($baseUrl) ?>/php/reportes/ver_reportes.php">Volver al resumen de reportes</a>
</div>

<?php if ($errorLectura): ?>
    <div class="mensaje error alerta alerta-error" role="alert">No se pudo generar el reporte. Revisa la conexión o consulta al responsable técnico.</div>
<?php elseif ($filasReporte === []): ?>
    <div class="sin-datos estado-vacio" role="status">
        <h2 class="estado-vacio-titulo"><?= Formateador::escapar($reporteSeleccionado['vacio']) ?></h2>
        <p class="estado-vacio-texto"><?= Formateador::escapar($reporteSeleccionado['descripcion']) ?></p>
    </div>
<?php else: ?>
    <section class="panel-reporte" aria-labelledby="titulo-reporte">
        <div class="panel-reporte-cabecera">
            <div>
                <p class="reporte-fuente">Fuente: <?= Formateador::escapar($reporteSeleccionado['fuente']) ?></p>
                <h2 id="titulo-reporte" class="reporte-titulo"><?= Formateador::escapar($reporteSeleccionado['titulo']) ?></h2>
                <p class="reporte-descripcion"><?= Formateador::escapar($reporteSeleccionado['descripcion']) ?></p>
            </div>
            <p class="facturas-conteo" role="status">Registros: <?= number_format(count($filasReporte), 0, ',', '.') ?></p>
        </div>
        <p id="nota-reporte" class="nota-reporte"><?= Formateador::escapar($reporteSeleccionado['nota']) ?></p>
        <div class="tabla-wrap tabla-contenedor">
            <table class="tabla" aria-describedby="nota-reporte">
                <thead>
                    <tr>
                        <?php foreach ($reporteSeleccionado['columnas'] as $columna): ?>
                            <th scope="col"<?= in_array($columna['tipo'], ['entero', 'moneda'], true) ? ' class="texto-derecha"' : '' ?>><?= Formateador::escapar($columna['titulo']) ?></th>
                        <?php endforeach; ?>
                        <?php if ($reporteSeleccionado['enlace_factura']): ?>
                            <th scope="col" class="texto-derecha no-imprimir-reporte">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filasReporte as $fila): ?>
                        <tr>
                            <?php foreach ($reporteSeleccionado['columnas'] as $columna): ?>
                                <?php $valor = $fila[$columna['campo']] ?? ''; ?>
                                <td<?= in_array($columna['tipo'], ['entero', 'moneda'], true) ? ' class="texto-derecha"' : '' ?>>
                                    <?php if ($columna['tipo'] === 'id'): ?>
                                        <span class="chip-id">#<?= Formateador::escapar($valor) ?></span>
                                    <?php elseif ($columna['tipo'] === 'moneda'): ?>
                                        <span class="celda-destacada"><?= Formateador::escapar(Formateador::monedaCop($valor)) ?></span>
                                    <?php elseif ($columna['tipo'] === 'entero'): ?>
                                        <?= number_format((int)$valor, 0, ',', '.') ?>
                                    <?php elseif ($columna['tipo'] === 'fecha'): ?>
                                        <span class="celda-fecha"><?= Formateador::escapar(Formateador::fechaHora($valor, 'Sin fecha disponible')) ?></span>
                                    <?php elseif ($columna['tipo'] === 'estado'): ?>
                                        <?php
                                        $simboloEstado = '';
                                        if ($valor === 'Pagado') {
                                            $simboloEstado = '✓';
                                        } elseif ($valor === 'Cancelado') {
                                            $simboloEstado = '×';
                                        }
                                        ?>
                                        <span class="estado-factura <?= strtolower(Formateador::escapar($valor)) ?>"><span aria-hidden="true"><?= $simboloEstado ?></span> <?= Formateador::escapar($valor) ?></span>
                                    <?php else: ?>
                                        <?= Formateador::escapar($valor) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <?php if ($reporteSeleccionado['enlace_factura']): ?>
                                <td class="texto-derecha no-imprimir-reporte">
                                    <a class="boton secundario boton-factura-detalle" href="<?= Formateador::escapar($baseUrl) ?>/php/facturas/imprimir_factura.php?id=<?= (int)$fila['id_factura'] ?>">Ver factura</a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/pie.php'; ?>
