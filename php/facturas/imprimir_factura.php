<?php
/**
 * Archivo: imprimir_factura.php
 * Módulo: Facturas — consulta y comprobante.
 * Propósito: presentar el detalle de una factura y su vista imprimible delegando en FacturaServicio.
 * Puntos clave: usa la entidad Factura con sus DetalleFactura históricos y conserva CSRF para cancelar.
 */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;
use LaUnica\Core\Validador;
use LaUnica\Entidades\Factura;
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
$validarIdCampo = static function (mixed $valor): ?int {
    if (method_exists(Validador::class, 'id')) {
        return Validador::id($valor);
    }
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    return $numero === false ? null : (int)$numero;
};
$iniciarSesion = static fn (): bool => method_exists(Seguridad::class, 'iniciarSesion')
    ? Seguridad::iniciarSesion()
    : (function_exists('sesionDisponible') ? (bool)sesionDisponible() : session_status() === PHP_SESSION_ACTIVE);
$tokenCsrf = method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$idFactura = $validarIdCampo($_GET['id'] ?? null);
$factura = null;
$detalles = [];
$totalFactura = 0.0;
$errorLectura = false;
$mensajeError = '';
$mensajeCancelacion = '';
$cancelacionExitosa = false;

if ($iniciarSesion() && isset($_SESSION['resultado_cancelacion_factura']) && is_array($_SESSION['resultado_cancelacion_factura'])) {
    $resultadoCancelacion = $_SESSION['resultado_cancelacion_factura'];
    unset($_SESSION['resultado_cancelacion_factura']);
    if ((int)($resultadoCancelacion['id'] ?? 0) === (int)$idFactura) {
        $mensajeCancelacion = (string)($resultadoCancelacion['mensaje'] ?? '');
        $cancelacionExitosa = ($resultadoCancelacion['exito'] ?? false) === true;
    }
}

if ($idFactura === null) {
    http_response_code(400);
    $mensajeError = 'El identificador de factura no es válido.';
} else {
    try {
        $conexionBd = ($bd ?? null) instanceof ConexionBD
            ? $bd
            : new ConexionBD(ConfiguracionBD::cargar());
        $servicioFacturas = new FacturaServicio(
            $conexionBd,
            new FacturaRepositorio($conexionBd),
            new ClienteRepositorio($conexionBd),
            new ProductoRepositorio($conexionBd),
            new AuditoriaRepositorio($conexionBd)
        );
        $factura = $servicioFacturas->obtenerComprobante($idFactura);

        if ($factura === null) {
            http_response_code(404);
            $mensajeError = 'No existe una factura con ese identificador.';
        } else {
            $detalles = $factura->detalles();
            $totalFactura = $factura->calcularTotal();
        }
    } catch (Throwable $e) {
        if (method_exists(ManejadorErrores::class, 'registrar')) {
            ManejadorErrores::registrar('consultar_factura', $e);
        } elseif (function_exists('registrarErrorServidor')) {
            registrarErrorServidor('consultar_factura', $e);
        }
        $errorLectura = true;
        $mensajeError = 'No se pudo cargar el comprobante. Inténtalo de nuevo más tarde.';
        $factura = null;
        $detalles = [];
        $totalFactura = 0.0;
    }
}

$titulo = $idFactura === null ? 'Comprobante' : 'Factura #' . $idFactura;
$seccionActiva = 'facturas';
require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista acciones-superiores solo-pantalla">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= $escapar($baseUrlVista) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <a href="ver_facturas.php">Facturas</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Comprobante</span>
        </nav>
        <h1 class="encabezado-titulo"><?= $factura !== null ? 'Factura #' . (int)$factura->id() : 'Comprobante' ?></h1>
        <p class="encabezado-descripcion">Consulta e imprime el detalle con los precios registrados en la venta.</p>
    </div>
    <div class="encabezado-acciones factura-acciones">
        <?php if ($factura !== null): ?>
            <button class="boton" type="button" onclick="window.print()">Imprimir</button>
            <?php if ($factura->estaPagada() && !$factura->esCancelableHoy()): ?>
                <button class="boton secundario" type="button" disabled title="Las facturas solo se pueden cancelar el mismo día de la venta.">Solo se cancela el día de la venta</button>
            <?php elseif ($factura->estaPagada() && $tokenCsrf !== null): ?>
                <form class="form-cancelar-factura" method="post" action="cancelar_factura.php">
                    <input type="hidden" name="csrf_token" value="<?= $escapar($tokenCsrf) ?>">
                    <input type="hidden" name="id_factura" value="<?= (int)$factura->id() ?>">
                    <button class="boton-peligro" type="submit">Cancelar factura</button>
                </form>
            <?php elseif ($factura->estado() === Factura::ESTADO_CANCELADO): ?>
                <button class="boton-peligro" type="button" disabled>Factura cancelada</button>
            <?php elseif ($factura->estaPagada()): ?>
                <button class="boton secundario" type="button" disabled>Sesión segura no disponible</button>
            <?php else: ?>
                <button class="boton secundario" type="button" disabled>No disponible para este estado</button>
            <?php endif; ?>
        <?php endif; ?>
        <a class="boton secundario" href="ver_facturas.php">Volver a facturas</a>
    </div>
</div>

<?php if ($mensajeCancelacion !== ''): ?>
    <div class="mensaje <?= $cancelacionExitosa ? '' : 'error ' ?>alerta <?= $cancelacionExitosa ? '' : 'alerta-error' ?>" role="<?= $cancelacionExitosa ? 'status' : 'alert' ?>"><?= $escapar($mensajeCancelacion) ?></div>
<?php endif; ?>

<?php if ($mensajeError !== ''): ?>
    <div class="mensaje error alerta alerta-error" role="alert"><?= $escapar($mensajeError) ?></div>
    <?php if ($factura === null): ?><p class="solo-pantalla"><a class="boton secundario" href="ver_facturas.php">Volver a facturas</a></p><?php endif; ?>
<?php endif; ?>

<?php if ($factura !== null): ?>
    <?php
    $fechaCruda = $factura->fechaFactura();
    $hayFechaFactura = $fechaCruda !== null && trim($fechaCruda) !== '';
    $fechaFactura = 'Sin fecha registrada';
    if ($hayFechaFactura) {
        try {
            $fechaFactura = (new DateTimeImmutable($fechaCruda))->format('d/m/Y H:i');
        } catch (Throwable) {
            $fechaFactura = $fechaCruda;
            $hayFechaFactura = false;
        }
    }
    ?>
    <article class="comprobante-factura" aria-labelledby="titulo-comprobante">
        <header class="comprobante-cabecera">
            <div>
                <p class="comprobante-marca">La Única</p>
                <h2 id="titulo-comprobante">Comprobante interno de venta</h2>
            </div>
            <div class="comprobante-identificador">
                <span>Número de factura</span>
                <strong>#<?= (int)$factura->id() ?></strong>
            </div>
        </header>

        <dl class="comprobante-datos">
            <div><dt>Cliente</dt><dd><?= $escapar($factura->nombreCliente()) ?></dd></div>
            <div><dt>Documento del cliente</dt><dd><?= $factura->idCliente() ?></dd></div>
            <div><dt>Fecha</dt><dd><?= $escapar($fechaFactura) ?><?= $hayFechaFactura ? ' (Bogotá)' : '' ?></dd></div>
            <div><dt>Estado</dt><dd><span class="estado-factura <?= strtolower($escapar($factura->estado())) ?>"><span aria-hidden="true"><?= $factura->estaPagada() ? '✓' : '×' ?></span> <?= $escapar($factura->estado()) ?></span></dd></div>
        </dl>

        <?php if ($detalles === []): ?>
            <div class="mensaje aviso alerta alerta-aviso" role="status">Esta factura no tiene líneas de detalle registradas.</div>
        <?php else: ?>
            <div class="tabla-wrap tabla-contenedor comprobante-tabla">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th scope="col">Producto</th>
                            <th scope="col">Unidad</th>
                            <th scope="col" class="texto-centro">Cantidad</th>
                            <th scope="col" class="texto-derecha">Precio unitario</th>
                            <th scope="col" class="texto-derecha">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detalles as $detalle): ?>
                            <tr>
                                <td><span class="celda-destacada"><?= $escapar($detalle->nombreProducto()) ?></span></td>
                                <td><?= $escapar($detalle->unidadMedida()) ?></td>
                                <td class="texto-centro"><?= $detalle->cantidad() ?></td>
                                <td class="texto-derecha"><?= $escapar($moneda($detalle->precioUnitario())) ?></td>
                                <td class="texto-derecha"><?= $escapar($moneda($detalle->calcularSubtotal())) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" scope="row" class="texto-derecha">Total</th>
                            <th class="texto-derecha"><?= $escapar($moneda($totalFactura)) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>

        <p class="comprobante-nota">Los importes corresponden a los precios registrados al momento de la venta. Este documento es un comprobante interno; no es una factura fiscal o electrónica.</p>
    </article>

    <div class="fila-botones solo-pantalla factura-acciones-inferiores">
        <button type="button" onclick="window.print()">Imprimir comprobante</button>
        <a class="boton secundario" href="ver_facturas.php">Volver al listado</a>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
