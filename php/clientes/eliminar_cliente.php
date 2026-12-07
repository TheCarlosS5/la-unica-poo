<?php
/**
 * Archivo: eliminar_cliente.php
 * Módulo: Clientes — eliminación protegida.
 * Propósito: solicitar confirmación y eliminar un cliente sin facturas asociadas vía ClienteServicio.
 * Puntos clave: exige POST con CSRF, confirma en dos pasos y delega la integridad referencial al servicio.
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
use LaUnica\Servicios\ClienteServicio;

require __DIR__ . '/../config/conexion.php';

$escapar = static fn (mixed $valor): string => method_exists(Formateador::class, 'escapar')
    ? Formateador::escapar($valor)
    : htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$validarIdCampo = static function (mixed $valor): ?int {
    if (method_exists(Validador::class, 'id')) {
        return Validador::id($valor);
    }
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    return $numero === false ? null : (int)$numero;
};
$tokenCsrf = method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$validarCsrf = static fn (mixed $token): bool => method_exists(Seguridad::class, 'validarTokenCsrf')
    ? Seguridad::validarTokenCsrf($token)
    : (function_exists('validarTokenCsrf') ? (bool)validarTokenCsrf($token) : false);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$titulo = 'Eliminar cliente';
$seccionActiva = 'clientes';

$mensajeResultado = '';
$esError = false;
$mostrarConfirmacion = false;
$nombreCliente = '';

$idCliente = $validarIdCampo($_POST['id_cliente'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(400);
    $mensajeResultado = 'Solicitud no válida.';
    $esError = true;
} elseif (!$validarCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $mensajeResultado = 'No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.';
    $esError = true;
} elseif ($idCliente === null) {
    http_response_code(400);
    $mensajeResultado = 'Solicitud no válida.';
    $esError = true;
} else {
    try {
        $conexionBd = ($bd ?? null) instanceof ConexionBD
            ? $bd
            : new ConexionBD(ConfiguracionBD::cargar());
        $servicioClientes = new ClienteServicio(
            new ClienteRepositorio($conexionBd),
            new AuditoriaRepositorio($conexionBd)
        );
        $esConfirmado = (($_POST['confirmar'] ?? '') === 'si');

        if (!$esConfirmado) {
            $cliente = $servicioClientes->obtener($idCliente);
            if ($cliente === null) {
                http_response_code(404);
                $mensajeResultado = 'No se encontró el cliente.';
                $esError = true;
            } else {
                $nombreCliente = $cliente->nombre();
                $mostrarConfirmacion = true;
            }
        } else {
            $servicioClientes->eliminar($idCliente);
            $mensajeResultado = 'Cliente eliminado correctamente.';
            $esError = false;
        }
    } catch (ExcepcionDominio $e) {
        if (in_array((int)$e->getCode(), [400, 404, 409], true)) {
            http_response_code((int)$e->getCode());
        }
        $mensajeResultado = $e->getMessage();
        $esError = true;
    } catch (Throwable $e) {
        if (method_exists(ManejadorErrores::class, 'registrar')) {
            ManejadorErrores::registrar('eliminar_cliente', $e);
        } elseif (function_exists('registrarErrorServidor')) {
            registrarErrorServidor('eliminar_cliente', $e);
        }
        $mensajeResultado = 'Error en el servidor al procesar la eliminación.';
        $esError = true;
    }
}

require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= $escapar($baseUrlVista) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <a href="ver_clientes.php">Clientes</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Baja de cliente</span>
        </nav>
        <h1 class="encabezado-titulo"><?= $mostrarConfirmacion ? 'Confirmar eliminación' : 'Estado de la operación' ?></h1>
        <p class="encabezado-descripcion">Protocolo de seguridad para preservación de registros comerciales e integridad referencial.</p>
    </div>
</div>

<?php if ($mostrarConfirmacion): ?>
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
                <h2 id="titulo-confirmacion" style="font-size: 1.15rem; margin: 0 0 4px; color: var(--color-peligro);">Confirmar baja permanente</h2>
                <p style="font-size: 0.88rem; margin: 0; color: var(--color-texto-secundario);">Esta acción no se puede deshacer una vez ejecutada.</p>
            </div>
        </div>

        <div class="panel-confirmacion-cuerpo">
            <p style="margin: 0; font-size: 0.94rem; color: var(--color-texto);">
                ¿Está seguro de que desea eliminar al siguiente cliente del sistema?
            </p>

            <dl class="tarjeta-registro-eliminar">
                <dt>Documento</dt>
                <dd><span class="chip-id">#<?= $escapar($idCliente) ?></span></dd>
                <dt>Nombre</dt>
                <dd><?= $escapar($nombreCliente) ?></dd>
            </dl>

            <div class="nota nota-informativa" style="margin: 0;">
                <svg class="nota-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <span>Validación de relaciones: Si el cliente posee facturas asociadas en la base de datos, la eliminación será rechazada automáticamente.</span>
            </div>
        </div>

        <form method="post" action="eliminar_cliente.php">
            <?php if ($tokenCsrf !== null): ?>
                <input type="hidden" name="csrf_token" value="<?= $escapar($tokenCsrf) ?>">
            <?php endif; ?>
            <input type="hidden" name="id_cliente" value="<?= $escapar($idCliente) ?>">
            <input type="hidden" name="confirmar" value="si">
            <div class="panel-confirmacion-pie">
                <a class="boton secundario" href="ver_clientes.php">Cancelar</a>
                <button type="submit" class="boton-peligro-solido">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                    </svg>
                    <span>Confirmar eliminación</span>
                </button>
            </div>
        </form>
    </section>
<?php else: ?>
    <div class="panel-formulario-wrap">
        <div class="tarjeta-formulario" style="max-width: 580px; text-align: center;">
            <div class="alerta <?= $esError ? 'mensaje error alerta-error' : 'mensaje alerta' ?>" style="text-align: left;" role="<?= $esError ? 'alert' : 'status' ?>">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <?php if ($esError): ?>
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="8" x2="12" y2="12" />
                        <line x1="12" y1="16" x2="12.01" y2="16" />
                    <?php else: ?>
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                    <?php endif; ?>
                </svg>
                <div class="alerta-contenido">
                    <strong><?= $esError ? 'Operación bloqueada' : 'Operación exitosa' ?>:</strong> <?= $escapar($mensajeResultado) ?>
                </div>
            </div>

            <div style="margin-top: 24px;">
                <a class="boton" href="ver_clientes.php">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12" />
                        <polyline points="12 19 5 12 12 5" />
                    </svg>
                    <span>Volver a clientes</span>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/pie.php'; ?>
