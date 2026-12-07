<?php
/**
 * Archivo: crear_factura.php
 * Módulo: Facturas — registro de ventas.
 * Propósito: crear una factura con cliente y líneas de productos delegando en FacturaServicio.
 * Puntos clave: exige CSRF en POST, delega transacción y bloqueo ordenado al servicio,
 * conserva sesión flash factura_creada y redirección HTTP 303 en éxito.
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
$iniciarSesion = static fn (): bool => method_exists(Seguridad::class, 'iniciarSesion')
    ? Seguridad::iniciarSesion()
    : (function_exists('sesionDisponible') ? (bool)sesionDisponible() : session_status() === PHP_SESSION_ACTIVE);
$tokenCsrf = method_exists(Seguridad::class, 'obtenerTokenCsrf')
    ? Seguridad::obtenerTokenCsrf()
    : (function_exists('obtenerTokenCsrf') ? obtenerTokenCsrf() : null);
$validarCsrf = static fn (mixed $token): bool => method_exists(Seguridad::class, 'validarTokenCsrf')
    ? Seguridad::validarTokenCsrf($token)
    : (function_exists('validarTokenCsrf') ? (bool)validarTokenCsrf($token) : false);
$baseUrlVista = method_exists(Entorno::class, 'baseUrl') ? Entorno::baseUrl() : (string)($baseUrl ?? '');

$titulo = 'Crear factura';
$seccionActiva = 'facturas';
$mensajeError = '';
$mensajeExito = '';
$campoError = '';
$clienteSeleccionado = '';
$lineasFormulario = [['id_producto' => '', 'cantidad' => '1']];
$clientes = [];
$productos = [];
$productosDisponibles = 0;
$errorCatalogo = false;

if ($iniciarSesion() && isset($_SESSION['factura_creada']) && is_array($_SESSION['factura_creada'])) {
    $facturaCreada = $_SESSION['factura_creada'];
    unset($_SESSION['factura_creada']);
    $mensajeExito = 'Factura #' . (int)($facturaCreada['id'] ?? 0)
        . ' registrada como Pagado. Total: '
        . $moneda($facturaCreada['total'] ?? '0.00') . '.';
}

$servicioFacturas = null;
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
        ManejadorErrores::registrar('cargar_catalogos_factura', $e);
    } elseif (function_exists('registrarErrorServidor')) {
        registrarErrorServidor('cargar_catalogos_factura', $e);
    }
    $errorCatalogo = true;
    $mensajeError = 'No se pudieron cargar los clientes y productos. Recarga la página o verifica la conexión.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $clienteSeleccionado = $leerCampo($_POST, 'id_cliente');

    $productosEntrada = (array)($_POST['id_producto'] ?? []);
    $cantidadesEntrada = (array)($_POST['cantidad'] ?? []);
    $lineasEnviar = [];
    foreach ($productosEntrada as $indice => $productoEntrada) {
        $lineasEnviar[] = [
            'id_producto' => is_scalar($productoEntrada) ? trim((string)$productoEntrada) : '',
            'cantidad' => isset($cantidadesEntrada[$indice]) && is_scalar($cantidadesEntrada[$indice])
                ? trim((string)$cantidadesEntrada[$indice])
                : '',
        ];
    }
    $lineasFormulario = $lineasEnviar !== []
        ? $lineasEnviar
        : [['id_producto' => '', 'cantidad' => '1']];

    if (!$validarCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $mensajeError = 'No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.';
    } elseif ($servicioFacturas !== null) {
        try {
            $resultado = $servicioFacturas->registrarVenta($clienteSeleccionado, $lineasEnviar);
            if ($iniciarSesion()) {
                $_SESSION['factura_creada'] = $resultado;
            }
            header('Location: crear_factura.php', true, 303);
            exit;
        } catch (ExcepcionValidacion $e) {
            $mensajeError = $e->getMessage();
            $campoError = $e->campo();
        } catch (ExcepcionDominio $e) {
            http_response_code(409);
            $mensajeError = $e->getMessage();
        } catch (Throwable $e) {
            if (method_exists(ManejadorErrores::class, 'registrar')) {
                ManejadorErrores::registrar('crear_factura', $e);
            } elseif (function_exists('registrarErrorServidor')) {
                registrarErrorServidor('crear_factura', $e);
            }
            $mensajeError = 'No se pudo registrar la factura. No se aplicaron cambios; verifica la conexión e inténtalo de nuevo.';
        }
    }
}

if ($servicioFacturas !== null) {
    try {
        $datosFormulario = $servicioFacturas->obtenerDatosFormularioVenta();
        $clientes = $datosFormulario['clientes'];
        $productos = $datosFormulario['productos'];
        $productosDisponibles = $datosFormulario['productos_disponibles'];
    } catch (Throwable $e) {
        if (method_exists(ManejadorErrores::class, 'registrar')) {
            ManejadorErrores::registrar('cargar_catalogos_factura', $e);
        } elseif (function_exists('registrarErrorServidor')) {
            registrarErrorServidor('cargar_catalogos_factura', $e);
        }
        $errorCatalogo = true;
        $mensajeError = 'No se pudieron cargar los clientes y productos. Recarga la página o verifica la conexión.';
        $clientes = [];
        $productos = [];
        $productosDisponibles = 0;
    }
}

$opcionesProductos = '<option value="">Selecciona un producto</option>';
foreach ($productos as $producto) {
    $idProducto = (int)$producto->id();
    $stockProducto = $producto->stock();
    $etiqueta = $producto->nombre() . ' · ' . $producto->unidadMedida() . ' · '
        . $moneda($producto->precioUnitario()) . ' · existencias disponibles: ' . $stockProducto;
    $opcionesProductos .= '<option value="' . $idProducto . '" data-stock="' . $stockProducto
        . '" data-precio="' . $escapar($producto->precioUnitario()) . '"'
        . ($producto->estaAgotado() ? ' disabled' : '') . '>' . $escapar($etiqueta) . '</option>';
}

$errorCliente = !$errorCatalogo && $mensajeError !== '' && ($campoError === 'id_cliente' || str_contains($mensajeError, 'cliente'));
$errorLineas = !$errorCatalogo && $mensajeError !== '' && !$errorCliente && http_response_code() !== 403;
require __DIR__ . '/../includes/menu.php';
?>
<div class="encabezado-vista">
    <div class="encabezado-info">
        <nav class="miga-pan" aria-label="Ruta de navegación">
            <a href="<?= $escapar($baseUrlVista) ?>/main.php">Inicio</a>
            <span class="miga-separador" aria-hidden="true">/</span>
            <span>Crear factura</span>
        </nav>
        <h1 class="encabezado-titulo">Registrar una venta</h1>
        <p class="encabezado-descripcion">Selecciona el cliente y agrega los productos. El inventario se valida y actualiza al guardar la factura.</p>
    </div>
</div>

<div class="panel-formulario-wrap">
    <section class="formulario tarjeta-formulario factura-formulario" aria-labelledby="titulo-formulario-factura">
        <h2 id="titulo-formulario-factura" class="titulo-seccion">Datos de la venta</h2>

        <?php if ($mensajeExito !== ''): ?>
            <div class="mensaje alerta" role="status">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><polyline points="22 4 12 14.01 9 11.01" /></svg>
                <div class="alerta-contenido"><?= $escapar($mensajeExito) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($mensajeError !== ''): ?>
            <div class="mensaje error alerta alerta-error" role="alert">
                <svg class="alerta-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><line x1="12" y1="8" x2="12" y2="12" /><line x1="12" y1="16" x2="12.01" y2="16" /></svg>
                <div class="alerta-contenido"><?= $escapar($mensajeError) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($errorCatalogo): ?>
            <p><a class="boton secundario" href="<?= $escapar($baseUrlVista) ?>/main.php">Volver al inicio</a></p>
        <?php elseif ($tokenCsrf === null): ?>
            <div class="mensaje aviso alerta alerta-aviso" role="status"><div class="alerta-contenido">La sesión de seguridad no está disponible. Recarga la página antes de registrar una venta.</div></div>
        <?php elseif ($clientes === []): ?>
            <div class="estado-vacio" role="status"><h2>No hay clientes registrados</h2><p>Registra un cliente antes de crear una factura.</p><a class="boton" href="<?= $escapar($baseUrlVista) ?>/php/clientes/crear_cliente.php">Crear cliente</a></div>
        <?php elseif ($productos === []): ?>
            <div class="estado-vacio" role="status"><h2>No hay productos registrados</h2><p>Registra productos antes de crear una factura.</p><a class="boton" href="<?= $escapar($baseUrlVista) ?>/php/productos/crear_producto.php">Crear producto</a></div>
        <?php elseif ($productosDisponibles === 0): ?>
            <div class="mensaje aviso alerta alerta-aviso" role="status"><div class="alerta-contenido">No hay productos con existencias disponibles para vender.</div></div>
        <?php else: ?>
            <form method="post" id="formulario-factura" data-moneda="COP">
                <input type="hidden" name="csrf_token" value="<?= $escapar($tokenCsrf) ?>">

                <div class="campo">
                    <label for="id_cliente"><span>Cliente</span><span class="ayuda" style="margin:0">Requerido</span></label>
                    <select id="id_cliente" name="id_cliente" required <?= $errorCliente ? 'aria-invalid="true" aria-describedby="error-cliente"' : '' ?>>
                        <option value="">Selecciona un cliente</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?= $cliente->id() ?>" <?= $clienteSeleccionado === (string)$cliente->id() ? 'selected' : '' ?>><?= $escapar($cliente->nombre()) ?> · Doc. <?= $cliente->id() ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($errorCliente): ?><p class="error-campo" id="error-cliente"><?= $escapar($mensajeError) ?></p><?php endif; ?>
                </div>
                <div class="factura-lineas-cabecera">
                    <div><h3>Productos</h3><p class="ayuda">Cada producto puede agregarse una sola vez; ajusta su cantidad.</p></div>
                    <button class="boton secundario" type="button" id="agregar-linea-factura">Agregar producto</button>
                </div>

                <div id="lineas-factura" class="factura-lineas" aria-live="polite" role="group" aria-label="Líneas de la factura" <?= $errorLineas ? 'aria-describedby="error-lineas"' : '' ?>>
                    <?php if ($errorLineas): ?><p class="error-campo" id="error-lineas"><?= $escapar($mensajeError) ?></p><?php endif; ?>
                    <?php foreach ($lineasFormulario as $indice => $linea): ?>
                        <div class="factura-linea" data-linea-factura>
                            <div class="campo factura-producto-campo">
                                <label for="id_producto_<?= $indice ?>">Producto</label>
                                <select id="id_producto_<?= $indice ?>" name="id_producto[]" data-producto-select required>
                                    <?php
                                    $opcionesLinea = str_replace(
                                        '<option value="' . $escapar((string)$linea['id_producto']) . '"',
                                        '<option value="' . $escapar((string)$linea['id_producto']) . '" selected',
                                        $opcionesProductos
                                    );
                                    echo $opcionesLinea;
                                    ?>
                                </select>
                                <span class="ayuda" data-detalle-producto>Selecciona un producto para consultar precio y existencias.</span>
                                <span class="error-campo" data-error-producto hidden></span>
                            </div>
                            <div class="campo factura-cantidad-campo">
                                <label for="cantidad_<?= $indice ?>">Cantidad</label>
                                <input id="cantidad_<?= $indice ?>" name="cantidad[]" type="number" min="1" max="2147483647" step="1" inputmode="numeric" value="<?= $escapar($linea['cantidad']) ?>" data-cantidad required>
                                <span class="error-campo" data-error-cantidad hidden></span>
                            </div>
                            <button class="boton-peligro factura-quitar-linea" type="button" data-quitar-linea aria-label="Quitar este producto">Quitar</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <template id="plantilla-linea-factura">
                    <div class="factura-linea" data-linea-factura>
                        <div class="campo factura-producto-campo">
                            <label>Producto</label>
                            <select name="id_producto[]" data-producto-select required><?= $opcionesProductos ?></select>
                            <span class="ayuda" data-detalle-producto>Selecciona un producto para consultar precio y existencias.</span>
                            <span class="error-campo" data-error-producto hidden></span>
                        </div>
                        <div class="campo factura-cantidad-campo">
                            <label>Cantidad</label>
                            <input name="cantidad[]" type="number" min="1" max="2147483647" step="1" inputmode="numeric" value="1" data-cantidad required>
                            <span class="error-campo" data-error-cantidad hidden></span>
                        </div>
                        <button class="boton-peligro factura-quitar-linea" type="button" data-quitar-linea aria-label="Quitar este producto">Quitar</button>
                    </div>
                </template>

                <div class="factura-resumen" aria-live="polite">
                    <span>Total estimado</span>
                    <output id="total-factura" for="lineas-factura">$0,00 COP</output>
                    <p>El precio de cada producto queda guardado en la factura; si después cambia en el catálogo, esta factura no se modifica.</p>
                </div>

                <div class="fila-botones">
                    <button type="submit">
                        <svg class="boton-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11z" /><path d="M17 21v-8H7v8M7 3v5h8" /></svg>
                        <span>Guardar venta</span>
                    </button>
                    <a class="boton secundario" href="<?= $escapar($baseUrlVista) ?>/main.php">Volver al inicio</a>
                </div>
            </form>
            <script src="<?= $escapar($baseUrlVista) ?>/assets/js/facturas.js" defer></script>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/pie.php'; ?>
