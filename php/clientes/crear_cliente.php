<?php
/**
 * Archivo: crear_cliente.php
 * Módulo: Clientes — alta.
 * Propósito: registrar un cliente con su documento (id_cliente) y nombre mediante ClienteServicio.
 * Puntos clave: exige CSRF en POST, valida reglas en el servicio y redirige con HTTP 303 en éxito.
 * El formulario conserva los datos ante errores.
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

$titulo = 'Crear cliente';
$seccionActiva = 'clientes';
$tokenCsrf = Seguridad::obtenerTokenCsrf();
$mensajeExito = (($_GET['creado'] ?? '') === '1') ? 'Cliente creado correctamente.' : '';
$mensajeError = '';
$campoError = '';

$idCliente = '';
$nombreCliente = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $idCliente = Validador::leerTexto($_POST, 'id_cliente');
    $nombreCliente = Validador::leerTexto($_POST, 'nombre');

    if (!Seguridad::validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $mensajeError = 'No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.';
    } else {
        try {
            $conexionBd = $bd ?? new ConexionBD(ConfiguracionBD::cargar());
            $servicioClientes = new ClienteServicio(
                new ClienteRepositorio($conexionBd),
                new AuditoriaRepositorio($conexionBd)
            );
            $servicioClientes->crear($idCliente, $nombreCliente);

            header('Location: crear_cliente.php?creado=1', true, 303);
            exit;
        } catch (ExcepcionValidacion $e) {
            $mensajeError = $e->getMessage();
            $campoError = $e->campo();
        } catch (ExcepcionDominio $e) {
            $mensajeError = $e->getMessage();
        } catch (Throwable $e) {
            ManejadorErrores::registrar('crear_cliente', $e);
            $mensajeError = 'No se pudo crear el cliente por un problema de base de datos. Inténtalo de nuevo.';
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
            <span>Crear cliente</span>
        </nav>
        <h1 class="encabezado-titulo">Crear cliente</h1>
        <p class="encabezado-descripcion">Registra un nuevo comprador con su documento y nombre. La fecha de registro se asigna automáticamente.</p>
    </div>
</div>

<div class="panel-formulario-wrap">
    <div class="formulario tarjeta-formulario">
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
                <label for="id_cliente">
                    <span>Documento del cliente</span>
                    <span class="ayuda" style="margin:0;">Requerido</span>
                </label>
                <input id="id_cliente" name="id_cliente" type="number" min="1" max="2147483647" step="1" inputmode="numeric" autofocus value="<?= Formateador::escapar($idCliente) ?>" placeholder="Ej. 1075123456" required <?= $campoError === 'id_cliente' ? 'aria-invalid="true"' : '' ?> aria-describedby="ayuda-id-cliente<?= $campoError === 'id_cliente' ? ' error-id_cliente' : '' ?>">
                <?php if ($campoError === 'id_cliente'): ?><span id="error-id_cliente" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
                <span id="ayuda-id-cliente" class="ayuda texto-ayuda">Número de documento sin puntos ni espacios. No puede repetirse.</span>
            </div>
            <div class="campo">
                <label for="nombre">
                    <span>Nombre completo</span>
                    <span class="ayuda" style="margin:0;">Hasta 100 caracteres</span>
                </label>
                <input id="nombre" name="nombre" type="text" maxlength="100" pattern=".*\S+.*" title="El nombre no puede estar vacío ni contener solo espacios" value="<?= Formateador::escapar($nombreCliente) ?>" placeholder="Ej. Carlos Ramirez" required <?= $campoError === 'nombre' ? 'aria-invalid="true" aria-describedby="error-nombre"' : '' ?>>
                <?php if ($campoError === 'nombre'): ?><span id="error-nombre" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
            </div>

            <div class="fila-botones">
                <button type="submit" data-texto-envio="Guardando…">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                        <polyline points="7 3 7 8 15 8" />
                    </svg>
                    <span>Crear cliente</span>
                </button>
                <a class="boton secundario" href="ver_clientes.php">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12" />
                        <polyline points="12 19 5 12 12 5" />
                    </svg>
                    <span>Ver clientes</span>
                </a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/pie.php'; ?>
