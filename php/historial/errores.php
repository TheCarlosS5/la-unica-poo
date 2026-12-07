<?php
/**
 * Archivo: errores.php
 * Módulo: Historial — log de errores.
 * Propósito: consultar los errores técnicos que registró ManejadorErrores en logs/errores.log.
 * Funcionamiento: delega en HistorialServicio (sin conexión a MySQL) para filtrar por fechas y
 * mostrar primero los más recientes. Solo consulta; no borra.
 */

declare(strict_types=1);

use LaUnica\Core\Formateador;
use LaUnica\Core\Validador;
use LaUnica\Servicios\HistorialServicio;

define('SIN_BASE_DE_DATOS', true);
require __DIR__ . '/../config/conexion.php';

$titulo = 'Log de errores';
$seccionActiva = 'historial';
$hoy = date('Y-m-d');
$desde = Validador::leerTexto($_GET, 'desde');
$desde = $desde !== '' ? $desde : $hoy;
$hasta = Validador::leerTexto($_GET, 'hasta');
$hasta = $hasta !== '' ? $hasta : $hoy;
$errorFiltro = '';
$errores = [];

try {
    $servicioHistorial = new HistorialServicio();
    $errores = $servicioHistorial->consultarErroresArchivo($desde, $hasta);
} catch (InvalidArgumentException $e) {
    $errorFiltro = $e->getMessage();
}

require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= Formateador::escapar($baseUrl) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Historial</span>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Errores</span>
        </nav>
        <h1 class="encabezado-titulo">Log de errores</h1>
        <p class="encabezado-descripcion">Errores técnicos registrados por el aplicativo. Al operador se le muestra un mensaje amable; aquí queda el detalle para corregirlos.</p>
    </div>
    <div class="encabezado-acciones">
        <a class="boton secundario" href="acciones.php">Ver historial de acciones</a>
    </div>
</div>

<form class="filtros-facturas" method="get" action="errores.php" aria-label="Filtrar errores">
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
        <a class="boton secundario" href="errores.php">Hoy</a>
    </div>
</form>

<?php if ($errorFiltro !== ''): ?>
    <div class="mensaje error alerta alerta-error" role="alert"><?= Formateador::escapar($errorFiltro) ?></div>
<?php elseif ($errores === []): ?>
    <div class="sin-datos estado-vacio" role="status">
        <h2 class="estado-vacio-titulo">No hay errores registrados en este período</h2>
        <p class="estado-vacio-texto">Los errores se guardan en <code>logs/errores.log</code>.</p>
    </div>
<?php else: ?>
    <p class="facturas-conteo" role="status">Errores encontrados: <?= count($errores) ?></p>
    <div class="tabla-wrap tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Fecha y hora</th>
                    <th scope="col">Operación</th>
                    <th scope="col">Mensaje</th>
                    <th scope="col">Tipo y código</th>
                    <th scope="col">Ubicación</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($errores as $registro): ?>
                    <tr>
                        <td><span class="celda-fecha"><?= Formateador::escapar(date('d/m/Y H:i:s', strtotime((string)$registro['fecha']))) ?></span></td>
                        <td><?= Formateador::escapar($registro['operacion'] ?? '') ?></td>
                        <td><?= Formateador::escapar($registro['mensaje'] ?? '') ?></td>
                        <td><?= Formateador::escapar(($registro['tipo'] ?? '') . ' (' . ($registro['codigo'] ?? '') . ')') ?></td>
                        <td><span class="celda-fecha"><?= Formateador::escapar($registro['ubicacion'] ?? '') ?><br><?= Formateador::escapar($registro['pagina'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
