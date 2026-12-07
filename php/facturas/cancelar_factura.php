<?php
/**
 * Archivo: cancelar_factura.php
 * Módulo: Facturas — cancelación.
 * Propósito: confirmar y ejecutar la cancelación de una factura Pagado del mismo día vía FacturaServicio.
 * Puntos clave: exige POST y CSRF, muestra confirmación con motivo obligatorio (1..160),
 * delega la transacción y reposición de stock al servicio y redirige con HTTP 303 + flash.
 */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;
use LaUnica\Core\Validador;
use LaUnica\Excepciones\ExcepcionDominio;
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
$validarIdCampo = static function (mixed $valor): ?int {
    if (method_exists(Validador::class, 'id')) {
        return Validador::id($valor);
    }
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    return $numero === false ? null : (int)$numero;
};
$medirLongitud = static fn (string $valor): int => method_exists(Validador::class, 'longitud')
    ? Validador::longitud($valor)
    : mb_strlen($valor, 'UTF-8');
$iniciarSesion = static fn (): bool => method_exists(Seguridad::class, 'iniciarSesion')
    ? Seguridad::iniciarSesion()
    : (function_exists('sesionDisponible') ? (bool)sesionDisponible() : session_status() === PHP_SESSION_ACTIVE);
$validarCsrf = static fn (mixed $token): bool => method_exists(Seguridad::class, 'validarTokenCsrf')
    ? Seguridad::validarTokenCsrf($token)
    : (function_exists('validarTokenCsrf') ? (bool)validarTokenCsrf($token) : false);
$obtenerCsrf = static fn (): ?string => method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

$idFactura = $validarIdCampo($_POST['id_factura'] ?? null);
if ($idFactura === null) {
    http_response_code(400);
    exit('El identificador de factura no es válido.');
}

if (!$validarCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.');
}

$redirigirConResultado = static function (int $id, bool $exito, string $mensaje) use ($iniciarSesion): never {
    if ($iniciarSesion()) {
        $_SESSION['resultado_cancelacion_factura'] = [
            'id' => $id,
            'exito' => $exito,
            'mensaje' => $mensaje,
        ];
    }
    header('Location: imprimir_factura.php?id=' . $id, true, 303);
    exit;
};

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
} catch (Throwable $e) {
    if (method_exists(ManejadorErrores::class, 'registrar')) {
        ManejadorErrores::registrar('cancelar_factura', $e);
    } elseif (function_exists('registrarErrorServidor')) {
        registrarErrorServidor('cancelar_factura', $e);
    }
    $redirigirConResultado($idFactura, false, 'No se pudo cargar la factura.');
}

$motivo = $leerCampo($_POST, 'motivo');
$esConfirmado = (($_POST['confirmar'] ?? '') === 'si');
$errorMotivo = $esConfirmado && ($motivo === '' || $medirLongitud($motivo) > 160);

// Primer paso: sin confirmar=si (o con motivo inválido) se muestra la pantalla de confirmación.
if (!$esConfirmado || $errorMotivo) {
    try {
        $factura = $servicioFacturas->obtenerResumenCancelacion($idFactura);
    } catch (ExcepcionDominio $e) {
        $redirigirConResultado($idFactura, false, $e->getMessage());
    } catch (Throwable $e) {
        if (method_exists(ManejadorErrores::class, 'registrar')) {
            ManejadorErrores::registrar('confirmar_cancelacion_factura', $e);
        } elseif (function_exists('registrarErrorServidor')) {
            registrarErrorServidor('confirmar_cancelacion_factura', $e);
        }
        $redirigirConResultado($idFactura, false, 'No se pudo cargar la factura.');
    }

    $fechaTexto = (string)($factura['fecha_factura'] ?? '');
    try {
        $fechaConfirmacion = $fechaTexto !== ''
            ? (new DateTimeImmutable($fechaTexto))->format('d/m/Y H:i')
            : 'Sin fecha registrada';
    } catch (Throwable) {
        $fechaConfirmacion = $fechaTexto;
    }

    $titulo = 'Cancelar factura';
    $seccionActiva = 'facturas';
    $tokenCsrf = $obtenerCsrf();
    require __DIR__ . '/../includes/menu.php';
    ?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= $escapar($baseUrlVista) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <a href="ver_facturas.php">Facturas</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Cancelar factura #<?= (int)$idFactura ?></span>
        </nav>
        <h1 class="encabezado-titulo">Confirmar cancelación</h1>
        <p class="encabezado-descripcion">La factura quedará como Cancelado y su total dejará de sumar en las ventas.</p>
    </div>
</div>

<section class="panel-confirmacion" aria-labelledby="titulo-confirmacion">
    <div class="panel-confirmacion-cabecera">
        <div class="panel-confirmacion-icono" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
        </div>
        <div>
            <h2 id="titulo-confirmacion" style="font-size: 1.15rem; margin: 0 0 4px; color: var(--color-peligro);">Cancelar factura</h2>
            <p style="font-size: 0.88rem; margin: 0; color: var(--color-texto-secundario);">Una factura cancelada no se puede volver a activar.</p>
        </div>
    </div>

    <div class="panel-confirmacion-cuerpo">
        <p style="margin: 0; font-size: 0.94rem; color: var(--color-texto);">¿Está seguro de que desea cancelar la siguiente factura?</p>

        <dl class="tarjeta-registro-eliminar">
            <dt>Factura</dt>
            <dd><span class="chip-id">#<?= (int)$idFactura ?></span></dd>
            <dt>Cliente</dt>
            <dd><?= $escapar($factura['nombre_cliente']) ?></dd>
            <dt>Fecha</dt>
            <dd><?= $escapar($fechaConfirmacion) ?></dd>
            <dt>Total</dt>
            <dd><?= $escapar($moneda($factura['total'])) ?></dd>
        </dl>

        <div class="nota nota-informativa" style="margin: 0;">
            <svg class="nota-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="1 4 1 10 7 10" />
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10" />
            </svg>
            <span>Se repondrán al inventario las <?= (int)$factura['unidades'] ?> unidades de sus <?= (int)$factura['lineas'] ?> <?= (int)$factura['lineas'] === 1 ? 'línea' : 'líneas' ?> de producto.</span>
        </div>
    </div>

    <form method="post" action="cancelar_factura.php">
        <?php if ($tokenCsrf !== null): ?>
            <input type="hidden" name="csrf_token" value="<?= $escapar($tokenCsrf) ?>">
        <?php endif; ?>
        <input type="hidden" name="id_factura" value="<?= (int)$idFactura ?>">
        <input type="hidden" name="confirmar" value="si">
        <div class="campo motivo-cancelacion">
            <label for="motivo">Motivo de la cancelación</label>
            <textarea id="motivo" name="motivo" maxlength="160" required aria-describedby="ayuda-motivo<?= $errorMotivo ? ' error-motivo' : '' ?>" <?= $errorMotivo ? 'aria-invalid="true"' : '' ?>><?= $escapar($motivo) ?></textarea>
            <span class="ayuda" id="ayuda-motivo">Escribe el motivo, hasta 160 caracteres. Quedará en el historial.</span>
            <?php if ($errorMotivo): ?><span class="error-campo" id="error-motivo" role="alert">El motivo es obligatorio y admite hasta 160 caracteres.</span><?php endif; ?>
        </div>
        <div class="panel-confirmacion-pie">
            <a class="boton secundario" href="imprimir_factura.php?id=<?= (int)$idFactura ?>">Volver</a>
            <button type="submit" class="boton-peligro-solido">
                <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="15" y1="9" x2="9" y2="15" />
                    <line x1="9" y1="9" x2="15" y2="15" />
                </svg>
                <span>Confirmar cancelación</span>
            </button>
        </div>
    </form>
</section>
<?php
    require __DIR__ . '/../includes/pie.php';
    exit;
}

try {
    $servicioFacturas->cancelarFactura($idFactura, $motivo);
    $redirigirConResultado($idFactura, true, 'Factura cancelada. Se repuso el inventario.');
} catch (ExcepcionDominio $e) {
    $redirigirConResultado($idFactura, false, $e->getMessage());
} catch (Throwable $e) {
    if (method_exists(ManejadorErrores::class, 'registrar')) {
        ManejadorErrores::registrar('cancelar_factura', $e);
    } elseif (function_exists('registrarErrorServidor')) {
        registrarErrorServidor('cancelar_factura', $e);
    }
    $redirigirConResultado($idFactura, false, 'No se pudo cancelar la factura. No se aplicaron cambios; inténtalo de nuevo.');
}
