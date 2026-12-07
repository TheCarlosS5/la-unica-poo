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

$titulo = 'Editar cliente';
$seccionActiva = 'clientes';
$tokenCsrf = Seguridad::obtenerTokenCsrf();
$mensajeExito = '';
$mensajeError = '';
$campoError = '';

$idCliente = Validador::id($_GET['id'] ?? '');
if ($idCliente === null) {
    http_response_code(400);
    exit('Documento de cliente no válido.');
}

try {
    $conexionBd = $bd ?? new ConexionBD(ConfiguracionBD::cargar());
    $servicioClientes = new ClienteServicio(
        new ClienteRepositorio($conexionBd),
        new AuditoriaRepositorio($conexionBd)
    );
    $cliente = $servicioClientes->obtener($idCliente);
} catch (Throwable $e) {
    ManejadorErrores::registrar('leer_cliente_editar', $e);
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
    $nombreLimpio = Validador::leerTexto($_POST, 'nombre');
    $nombreFormulario = $nombreLimpio;

    if (!Seguridad::validarTokenCsrf($_POST['csrf_token'] ?? null)) {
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
            ManejadorErrores::registrar('editar_cliente', $e);
            $mensajeError = 'No se pudo actualizar el cliente.';
        }
    }
}

require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= Formateador::escapar($baseUrl) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <a href="ver_clientes.php">Clientes</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Editar cliente <?= Formateador::escapar($idCliente) ?></span>
        </nav>
        <h1 class="encabezado-titulo">Editar cliente</h1>
        <p class="encabezado-descripcion">Actualiza el nombre del cliente y consulta su fecha de registro.</p>
    </div>
</div>

<div class="panel-formulario-wrap">
    <div class="formulario tarjeta-formulario">
        <div class="tarjeta-id-fijo">
            <span class="etiqueta">Documento (no se puede cambiar)</span>
            <span class="valor"><?= Formateador::escapar($idCliente) ?></span>
        </div>

        <?php if ($mensajeExito !== ''): ?>
            <div class="mensaje alerta" role="status">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <polyline points="22 4 12 14.01 9 11.01" />
                </svg>
                <div class="alerta-contenido"><?= Formateador::escapar($mensajeExito) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($mensajeError !== ''): ?>
            <div class="mensaje error alerta alerta-error" role="alert">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
                <div class="alerta-contenido"><?= Formateador::escapar($mensajeError) ?></div>
            </div>
        <?php endif; ?>

        <form method="post">
            <?php if ($tokenCsrf !== null): ?>
                <input type="hidden" name="csrf_token" value="<?= Formateador::escapar($tokenCsrf) ?>">
            <?php endif; ?>
            <div class="campo">
                <label for="nombre">
                    <span>Nombre del cliente</span>
                    <span class="ayuda" style="margin:0;">Obligatorio</span>
                </label>
                <input id="nombre" name="nombre" type="text" maxlength="100" value="<?= Formateador::escapar($nombreFormulario) ?>" required <?= $campoError === 'nombre' ? 'aria-invalid="true" aria-describedby="error-nombre"' : '' ?>>
                <?php if ($campoError === 'nombre'): ?><span id="error-nombre" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
            </div>

            <div class="campo">
                <label for="fecha_registro">
                    <span>Fecha de registro</span>
                    <span class="ayuda" style="margin:0;">Solo consulta</span>
                </label>
                <input id="fecha_registro" name="fecha_registro" type="date" value="<?= Formateador::escapar($fechaRegistro) ?>" readonly aria-readonly="true">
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
