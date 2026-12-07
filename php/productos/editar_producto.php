<?php
/**
 * Archivo: editar_producto.php
 * Módulo: Productos — edición.
 * Propósito: cargar y actualizar los datos vigentes de un producto delegando en ProductoServicio.
 * Puntos clave: las facturas emitidas conservan su propia copia histórica de nombre, unidad y precio.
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
use LaUnica\Repositorios\ProductoRepositorio;
use LaUnica\Servicios\ProductoServicio;

require __DIR__ . '/../config/conexion.php';

$titulo = 'Editar producto';
$seccionActiva = 'productos';
$tokenCsrf = Seguridad::obtenerTokenCsrf();
$mensajeExito = '';
$mensajeError = '';
$campoError = '';

$idProducto = Validador::id($_GET['id'] ?? '');
if ($idProducto === null) {
    http_response_code(400);
    exit('ID de producto no válido.');
}

try {
    $conexionBd = $bd ?? new ConexionBD(ConfiguracionBD::cargar());
    $servicioProductos = new ProductoServicio(
        new ProductoRepositorio($conexionBd),
        new AuditoriaRepositorio($conexionBd)
    );
    $producto = $servicioProductos->obtener($idProducto);
} catch (Throwable $e) {
    ManejadorErrores::registrar('leer_producto_editar', $e);
    http_response_code(500);
    exit('No se pudo cargar la información del producto. Inténtalo de nuevo más tarde.');
}

if ($producto === null) {
    http_response_code(404);
    exit('No se encontró el producto.');
}

$nombreFormulario = $producto->nombre();
$unidadFormulario = $producto->unidadMedida();
$stockFormulario = (string)$producto->stock();
$precioFormulario = $producto->precioUnitario();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $nombreNuevo = Validador::leerTexto($_POST, 'nombre');
    $unidadNueva = Validador::leerTexto($_POST, 'unidad_medida');
    $stockTexto = Validador::leerTexto($_POST, 'stock');
    $precioNuevo = Validador::leerTexto($_POST, 'precio_unitario');

    $nombreFormulario = $nombreNuevo;
    $unidadFormulario = $unidadNueva;
    $stockFormulario = $stockTexto;
    $precioFormulario = $precioNuevo;

    if (!Seguridad::validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $mensajeError = 'No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.';
    } else {
        try {
            $producto = $servicioProductos->actualizar(
                $idProducto,
                $nombreNuevo,
                $unidadNueva,
                $stockTexto,
                $precioNuevo
            );
            $nombreFormulario = $producto->nombre();
            $unidadFormulario = $producto->unidadMedida();
            $stockFormulario = (string)$producto->stock();
            $precioFormulario = $producto->precioUnitario();
            $mensajeExito = 'Producto actualizado correctamente.';
        } catch (ExcepcionValidacion $e) {
            $mensajeError = $e->getMessage();
            $campoError = $e->campo();
        } catch (ExcepcionDominio $e) {
            $mensajeError = $e->getMessage();
        } catch (Throwable $e) {
            ManejadorErrores::registrar('editar_producto', $e);
            $mensajeError = 'No se pudo actualizar el producto.';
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
            <a href="ver_productos.php">Productos</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Editar producto #<?= Formateador::escapar($idProducto) ?></span>
        </nav>
        <h1 class="encabezado-titulo">Editar producto</h1>
        <p class="encabezado-descripcion">Modifica el catálogo de productos, existencias disponibles y precio unitario.</p>
    </div>
</div>

<div class="panel-formulario-wrap">
    <div class="formulario tarjeta-formulario">
        <div class="tarjeta-id-fijo">
            <span class="etiqueta">Identificador fijo</span>
            <span class="valor">#<?= Formateador::escapar($idProducto) ?></span>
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
            <div class="formulario-grid">
                <div class="campo col-completa">
                    <label for="nombre">
                        <span>Nombre del producto</span>
                        <span class="ayuda" style="margin:0;">Hasta 100 caracteres</span>
                    </label>
                    <input id="nombre" name="nombre" type="text" maxlength="100" value="<?= Formateador::escapar($nombreFormulario) ?>" required <?= $campoError === 'nombre' ? 'aria-invalid="true" aria-describedby="error-nombre"' : '' ?>>
                <?php if ($campoError === 'nombre'): ?><span id="error-nombre" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
                </div>

                <div class="campo">
                    <label for="unidad_medida">
                        <span>Unidad de medida</span>
                        <span class="ayuda" style="margin:0;">Hasta 20 car.</span>
                    </label>
                    <input id="unidad_medida" name="unidad_medida" type="text" maxlength="20" value="<?= Formateador::escapar($unidadFormulario) ?>" required <?= $campoError === 'unidad_medida' ? 'aria-invalid="true" aria-describedby="error-unidad_medida"' : '' ?>>
                <?php if ($campoError === 'unidad_medida'): ?><span id="error-unidad_medida" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
                    <span class="ayuda texto-ayuda">Las facturas anteriores conservan la unidad con la que se vendieron.</span>
                </div>

                <div class="campo">
                    <label for="stock">
                        <span>Existencias disponibles</span>
                        <span class="ayuda" style="margin:0;">Entero ≥ 0</span>
                    </label>
                    <input id="stock" name="stock" type="number" min="0" max="2147483647" step="1" value="<?= Formateador::escapar($stockFormulario) ?>" required <?= $campoError === 'stock' ? 'aria-invalid="true" aria-describedby="error-stock"' : '' ?>>
                <?php if ($campoError === 'stock'): ?><span id="error-stock" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
                    <span class="ayuda texto-ayuda">Unidades en inventario.</span>
                </div>

                <div class="campo col-completa">
                    <label for="precio_unitario">
                        <span>Precio unitario ($)</span>
                        <span class="ayuda" style="margin:0;">Hasta 2 decimales</span>
                    </label>
                    <input id="precio_unitario" name="precio_unitario" type="number" min="0" max="99999999.99" step="0.01" value="<?= Formateador::escapar($precioFormulario) ?>" required <?= $campoError === 'precio_unitario' ? 'aria-invalid="true" aria-describedby="error-precio_unitario"' : '' ?>>
                <?php if ($campoError === 'precio_unitario'): ?><span id="error-precio_unitario" class="error-campo"><?= Formateador::escapar($mensajeError) ?></span><?php endif; ?>
                    <span class="ayuda texto-ayuda">Valor unitario de venta.</span>
                </div>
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
                <a class="boton secundario" href="ver_productos.php">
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
