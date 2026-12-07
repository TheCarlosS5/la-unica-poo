<?php
/**
 * Archivo: crear_producto.php
 * Módulo: Productos — alta.
 * Propósito: agregar un producto al catálogo con unidad, stock inicial y precio vía ProductoServicio.
 * Puntos clave: exige CSRF en POST, valida reglas en el servicio y redirige con HTTP 303 en éxito.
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
use LaUnica\Repositorios\ProductoRepositorio;
use LaUnica\Servicios\ProductoServicio;

require __DIR__ . '/../config/conexion.php';

$escapar = static fn (mixed $valor): string => method_exists(Formateador::class, 'escapar')
    ? Formateador::escapar($valor)
    : htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$leerCampo = static fn (array $origen, string $campo): string => method_exists(Validador::class, 'leerTexto')
    ? Validador::leerTexto($origen, $campo)
    : (isset($origen[$campo]) && is_string($origen[$campo]) ? trim($origen[$campo]) : '');
$tokenCsrf = method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$validarCsrf = static fn (mixed $token): bool => method_exists(Seguridad::class, 'validarTokenCsrf')
    ? Seguridad::validarTokenCsrf($token)
    : (function_exists('validarTokenCsrf') ? (bool)validarTokenCsrf($token) : false);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$titulo = 'Crear producto';
$seccionActiva = 'productos';
$mensajeExito = (($_GET['creado'] ?? '') === '1') ? 'Producto creado correctamente.' : '';
$mensajeError = '';
$campoError = '';

$nombreProducto = '';
$unidadMedida = '';
$stockInicial = '';
$precioUnitario = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nombreProducto = $leerCampo($_POST, 'nombre');
    $unidadMedida = $leerCampo($_POST, 'unidad_medida');
    $stockInicial = $leerCampo($_POST, 'stock');
    $precioUnitario = $leerCampo($_POST, 'precio_unitario');

    if (!$validarCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $mensajeError = 'No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.';
    } else {
        try {
            $conexionBd = ($bd ?? null) instanceof ConexionBD
                ? $bd
                : new ConexionBD(ConfiguracionBD::cargar());
            $servicioProductos = new ProductoServicio(
                new ProductoRepositorio($conexionBd),
                new AuditoriaRepositorio($conexionBd)
            );
            $servicioProductos->crear($nombreProducto, $unidadMedida, $stockInicial, $precioUnitario);

            header('Location: crear_producto.php?creado=1', true, 303);
            exit;
        } catch (ExcepcionValidacion $e) {
            $mensajeError = $e->getMessage();
            $campoError = $e->campo();
        } catch (ExcepcionDominio $e) {
            $mensajeError = $e->getMessage();
        } catch (Throwable $e) {
            if (method_exists(ManejadorErrores::class, 'registrar')) {
                ManejadorErrores::registrar('crear_producto', $e);
            } elseif (function_exists('registrarErrorServidor')) {
                registrarErrorServidor('crear_producto', $e);
            }
            $mensajeError = 'No se pudo crear el producto.';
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
            <a href="ver_productos.php">Productos</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Crear producto</span>
        </nav>
        <h1 class="encabezado-titulo">Crear producto</h1>
        <p class="encabezado-descripcion">Agrega un nuevo producto al catálogo con sus existencias iniciales y precio unitario de comercialización.</p>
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
            <div class="formulario-grid">
                <div class="campo col-completa">
                    <label for="nombre">
                        <span>Nombre del producto</span>
                        <span class="ayuda" style="margin:0;">Hasta 100 caracteres</span>
                    </label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" value="<?= $escapar($nombreProducto) ?>" placeholder="Ej. Café molido 500g" required <?= $campoError === 'nombre' ? 'aria-invalid="true"' : '' ?> aria-describedby=" <?= $campoError === 'nombre' ? 'error-nombre' : '' ?>">
                <?php if ($campoError === 'nombre'): ?><span id="error-nombre" class="error-campo"><?= $escapar($mensajeError) ?></span><?php endif; ?>
                </div>
                <div class="campo">
                    <label for="unidad_medida">
                        <span>Unidad de medida</span>
                        <span class="ayuda" style="margin:0;">Hasta 20 car.</span>
                    </label>
                    <input id="unidad_medida" name="unidad_medida" type="text" maxlength="20" value="<?= $escapar($unidadMedida) ?>" placeholder="Ej. Kilogramo, Litro, Paquete" required <?= $campoError === 'unidad_medida' ? 'aria-invalid="true"' : '' ?> aria-describedby=" <?= $campoError === 'unidad_medida' ? 'error-unidad_medida' : '' ?>">
                <?php if ($campoError === 'unidad_medida'): ?><span id="error-unidad_medida" class="error-campo"><?= $escapar($mensajeError) ?></span><?php endif; ?>
                    <span class="ayuda texto-ayuda">Define la unidad para cuantificar ventas y existencias.</span>
                </div>

                <div class="campo">
                    <label for="stock">
                        <span>Existencias iniciales</span>
                        <span class="ayuda" style="margin:0;">Entero ≥ 0</span>
                    </label>
                    <input id="stock" name="stock" type="number" min="0" max="2147483647" step="1" value="<?= $escapar($stockInicial) ?>" placeholder="0" required <?= $campoError === 'stock' ? 'aria-invalid="true"' : '' ?> aria-describedby=" <?= $campoError === 'stock' ? 'error-stock' : '' ?>">
                <?php if ($campoError === 'stock'): ?><span id="error-stock" class="error-campo"><?= $escapar($mensajeError) ?></span><?php endif; ?>
                    <span class="ayuda texto-ayuda">Unidades disponibles en almacén.</span>
                </div>

                <div class="campo col-completa">
                    <label for="precio_unitario">
                        <span>Precio unitario ($)</span>
                        <span class="ayuda" style="margin:0;">Hasta 2 decimales</span>
                    </label>
                    <input id="precio_unitario" name="precio_unitario" type="number" min="0" max="99999999.99" step="0.01" value="<?= $escapar($precioUnitario) ?>" placeholder="0.00" required <?= $campoError === 'precio_unitario' ? 'aria-invalid="true"' : '' ?> aria-describedby=" <?= $campoError === 'precio_unitario' ? 'error-precio_unitario' : '' ?>">
                <?php if ($campoError === 'precio_unitario'): ?><span id="error-precio_unitario" class="error-campo"><?= $escapar($mensajeError) ?></span><?php endif; ?>
                    <span class="ayuda texto-ayuda">Tarifa monetaria de venta por cada unidad de medida.</span>
                </div>
            </div>

            <div class="fila-botones">
                <button type="submit" data-texto-envio="Guardando…">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                        <polyline points="7 3 7 8 15 8" />
                    </svg>
                    <span>Crear producto</span>
                </button>
                <a class="boton secundario" href="ver_productos.php">
                    <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12" />
                        <polyline points="12 19 5 12 12 5" />
                    </svg>
                    <span>Ver productos</span>
                </a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/pie.php'; ?>
