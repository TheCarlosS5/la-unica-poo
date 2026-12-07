<?php
/**
 * Archivo: editar_cliente.php
 * Módulo: Clientes — edición.
 * Propósito: consultar un cliente por ID y permitir la actualización de su nombre vía ClienteServicio.
 * Puntos clave: el ID y la fecha de registro son de solo consulta; únicamente se modifica el nombre.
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
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorio;
use LaUnica\Repositorios\ClienteRepositorio;
use LaUnica\Servicios\ClienteServicio;

require __DIR__ . '/../config/conexion.php';

$escapar = static fn (mixed $valor): string => method_exists(Formateador::class, 'escapar')
    ? Formateador::escapar($valor)
    : htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
$tokenCsrf = method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$validarCsrf = static fn (mixed $token): bool => method_exists(Seguridad::class, 'validarTokenCsrf')
    ? Seguridad::validarTokenCsrf($token)
    : (function_exists('validarTokenCsrf') ? (bool)validarTokenCsrf($token) : false);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$titulo = 'Editar cliente';
$seccionActiva = 'clientes';
$mensajeExito = '';
$mensajeError = '';
$campoError = '';

$idCliente = $validarIdCampo($_GET['id'] ?? '');
if ($idCliente === null) {
    http_response_code(400);
    exit('Documento de cliente no válido.');
}

try {
    $conexionBd = ($bd ?? null) instanceof ConexionBD
        ? $bd
        : new ConexionBD(ConfiguracionBD::cargar());
    $servicioClientes = new ClienteServicio(
        new ClienteRepositorio($conexionBd),
        new AuditoriaRepositorio($conexionBd)
    );
    $cliente = $servicioClientes->obtener($idCliente);
} catch (Throwable $e) {
    if (method_exists(ManejadorErrores::class, 'registrar')) {
        ManejadorErrores::registrar('leer_cliente_editar', $e);
    } elseif (function_exists('registrarErrorServidor')) {
        registrarErrorServidor('leer_cliente_editar', $e);
    }
    http_response_code(500);
    exit('No se pudo cargar la información del cliente. Inténtalo de nuevo más tarde.');
}

if ($cliente === null) {
    http_response_code(404);
    exit('No se encontró el cliente.');
}

$fechaRegistro = $cliente->fechaRegistro() ?? '';
$nombreFormulario = $cliente->nombre();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nombreLimpio = $leerCampo($_POST, 'nombre');
    $nombreFormulario = $nombreLimpio;

    if (!$validarCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $mensajeError = 'No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.';
    } else {
        try {
            $cliente = $servicioClientes->actualizarNombre($idCliente, $nombreLimpio);
            $nombreFormulario = $cliente->nombre();
            $mensajeExito = 'Cliente actualizado correctamente.';
        } catch (ExcepcionValidacion $e) {
            $mensajeError = $e->getMessage();
            $campoError = $e->campo();
        } catch (ExcepcionDominio $e) {
            $mensajeError = $e->getMessage();
        } catch (Throwable $e) {
            if (method_exists(ManejadorErrores::class, 'registrar')) {
                ManejadorErrores::registrar('editar_cliente', $e);
            } elseif (function_exists('registrarErrorServidor')) {
                registrarErrorServidor('editar_cliente', $e);
            }
            $mensajeError = 'No se pudo actualizar el cliente.';
        }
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
            <span>Editar cliente <?= $escapar($idCliente) ?></span>
        </nav>
        <h1 class="encabezado-titulo">Editar cliente</h1>
        <p class="encabezado-descripcion">Actualiza el nombre del cliente y consulta su fecha de registro.</p>
    </div>
</div>

<div class="panel-formulario-wrap">
    <div class="formulario tarjeta-formulario">
        <div class="tarjeta-id-fijo">
            <span class="etiqueta">Documento (no se puede cambiar)</span>
            <span class="valor"><?= $escapar($idCliente) ?></span>
        </div>

        <?php if ($mensajeExito !== ''): ?>
            <div class="mensaje alerta" role="status">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                <div class="alerta-contenido"><?= $escapar($mensajeExito) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($mensajeError !== ''): ?>
            <div class="mensaje error alerta alerta-error" role="alert">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
                <div class="alerta-contenido"><?= $escapar($mensajeError) ?></div>
            </div>
        <?php endif; ?>

        <form method="post">
            <?php if ($tokenCsrf !== null): ?>
                <input type="hidden" name="csrf_token" value="<?= $escapar($tokenCsrf) ?>">
            <?php endif; ?>
            <div class="campo">
                <label for="nombre">
                    <span>Nombre del cliente</span>
                    <span class="ayuda" style="margin:0;">Obligatorio</span>
                </label>
                <input id="nombre" name="nombre" type="text" maxlength="100" value="<?= $escapar($nombreFormulario) ?>" required <?= $campoError === 'nombre' ? 'aria-invalid="true"' : '' ?> aria-describedby=" <?= $campoError === 'nombre' ? 'error-nombre' : '' ?>">
                <?php if ($campoError === 'nombre'): ?><span id="error-nombre" class="error-campo"><?= $escapar($mensajeError) ?></span><?php endif; ?>
            </div>

            <div class="campo">
                <label for="fecha_registro">
                    <span>Fecha de registro</span>
                    <span class="ayuda" style="margin:0;">Solo consulta</span>
                </label>
                <input id="fecha_registro" name="fecha_registro" type="date" value="<?= $escapar($fechaRegistro) ?>" readonly aria-readonly="true">
            </div>

            <div class="fila-botones">
                <button type="submit" data-texto-envio="Guardando…">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                        <polyline points="7 3 7 8 15 8" />
                    </svg>
                    <span>Guardar cambios</span>
                </button>
                <a class="boton secundario" href="ver_clientes.php">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12" />
                        <polyline points="12 19 5 12 12 5" />
                    </svg>
                    <span>Volver</span>
                </a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/pie.php'; ?>
