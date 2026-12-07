<?php
/**
 * Pruebas CLI de integración para Core BD, Entidades y Repositorios SQL.
 * Ejecutar sobre base exclusiva de pruebas: php tests/repositorios.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../src/autoload.php';

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Paginador;
use LaUnica\Entidades\Cliente;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;
use LaUnica\Entidades\Producto;
use LaUnica\Entidades\RegistroAccion;
use LaUnica\Repositorios\AuditoriaRepositorio;
use LaUnica\Repositorios\ClienteRepositorio;
use LaUnica\Repositorios\FacturaRepositorio;
use LaUnica\Repositorios\ProductoRepositorio;

$pruebas = 0;

/**
 * Registra una aserción booleana y detiene la ejecución ante el primer fallo.
 */
function verificar(bool $condicion, string $caso): void
{
    global $pruebas;
    if (!$condicion) {
        fwrite(STDERR, 'FALLO: ' . $caso . PHP_EOL);
        exit(1);
    }
    $pruebas++;
}

/**
 * Construye la configuración de pruebas garantizando el uso exclusivo de la_unica_test*.
 */
function obtenerConfiguracionPruebas(): ConfiguracionBD
{
    $host = getenv('DB_HOST') !== false ? (string)getenv('DB_HOST') : '127.0.0.1';
    $puertoTexto = getenv('DB_PORT') !== false ? (string)getenv('DB_PORT') : '3306';
    $baseDatos = getenv('DB_DATABASE') !== false ? (string)getenv('DB_DATABASE') : 'la_unica_test';
    $usuario = getenv('DB_USERNAME') !== false ? (string)getenv('DB_USERNAME') : 'root';
    $contrasena = getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : '';

    if (!str_starts_with($baseDatos, 'la_unica_test')) {
        fwrite(STDERR, "ERROR: tests/repositorios.php solo puede ejecutarse contra una base con prefijo la_unica_test (actual: {$baseDatos})." . PHP_EOL);
        exit(1);
    }

    return new ConfiguracionBD($host, (int)$puertoTexto, $baseDatos, $usuario, $contrasena);
}

/**
 * Limpia todas las tablas de pruebas para garantizar ejecuciones repetibles.
 */
function limpiarBasePruebas(ConexionBD $bd): void
{
    $mysqli = $bd->obtenerMysqli();
    foreach (['detalle_facturas', 'facturas', 'productos', 'clientes', 'log_acciones'] as $tabla) {
        $mysqli->query("DELETE FROM {$tabla}");
    }
    foreach (['detalle_facturas', 'facturas', 'productos', 'log_acciones'] as $tablaAuto) {
        $mysqli->query("ALTER TABLE {$tablaAuto} AUTO_INCREMENT = 1");
    }
}

// 0. Validar inmediatamente la regla de seguridad de base de pruebas
$configPruebas = obtenerConfiguracionPruebas();

// 1. Pruebas de ConfiguracionBD::cargar() (prioridad DB_*, archivo local e invariantes)
$archivoTemp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'la_unica_cfg_' . uniqid() . '.php';
file_put_contents($archivoTemp, "<?php return ['host' => '127.0.0.2', 'puerto' => 3307, 'base_datos' => 'la_unica_test', 'usuario' => 'tester', 'contrasena' => 'clave'];\n");

$varsEnv = ['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
$prevEnv = [];
foreach ($varsEnv as $var) {
    $prevEnv[$var] = getenv($var);
    putenv($var);
}

try {
    $cfgLocal = ConfiguracionBD::cargar($archivoTemp);
    verificar($cfgLocal->host() === '127.0.0.2' && $cfgLocal->puerto() === 3307, 'ConfiguracionBD carga archivo local');
    verificar($cfgLocal->baseDatos() === 'la_unica_test' && $cfgLocal->usuario() === 'tester', 'ConfiguracionBD lee base y usuario locales');

    putenv('DB_HOST=127.0.0.9');
    putenv('DB_PORT=3308');
    $cfgEnv = ConfiguracionBD::cargar($archivoTemp);
    verificar($cfgEnv->host() === '127.0.0.9' && $cfgEnv->puerto() === 3308, 'ConfiguracionBD prioriza variables DB_*');
} finally {
    foreach ($prevEnv as $var => $valorPrevio) {
        putenv($valorPrevio !== false ? $var . '=' . $valorPrevio : $var);
    }
    @unlink($archivoTemp);
}

$falloPuerto = false;
try {
    new ConfiguracionBD('127.0.0.1', 70000, 'la_unica_test', 'root', '');
} catch (RuntimeException) {
    $falloPuerto = true;
}
verificar($falloPuerto, 'ConfiguracionBD rechaza puerto fuera de rango');

// 2. Conexión real a la_unica_test
try {
    $bd = new ConexionBD($configPruebas);
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR de conexión a la_unica_test: ' . $e->getMessage() . PHP_EOL);
    fwrite(STDERR, 'Crea la base la_unica_test importando referencias/db.sql antes de ejecutar esta prueba.' . PHP_EOL);
    exit(1);
}

$mysqli = $bd->obtenerMysqli();
$charset = (string)($mysqli->query('SELECT @@character_set_connection AS c')->fetch_assoc()['c'] ?? '');
$zona = (string)($mysqli->query('SELECT @@session.time_zone AS z')->fetch_assoc()['z'] ?? '');
verificar($charset === 'utf8mb4', 'ConexionBD fija charset utf8mb4');
verificar($zona === '-05:00', 'ConexionBD fija zona horaria -05:00');

limpiarBasePruebas($bd);

$paginador = new Paginador($bd);
$clienteRepo = new ClienteRepositorio($bd);
$productoRepo = new ProductoRepositorio($bd);
$facturaRepo = new FacturaRepositorio($bd);
$auditoriaRepo = new AuditoriaRepositorio($bd);

// 3. Pruebas de ClienteRepositorio
$clienteRepo->insertar(1075001, 'Ana María Gómez');
$clienteRepo->insertar(1075002, 'Carlos Pérez');
$clienteTemporal = $clienteRepo->buscarPorId(1075002);
verificar($clienteTemporal instanceof Cliente && $clienteTemporal->nombre() === 'Carlos Pérez', 'ClienteRepositorio inserta y busca por ID');
verificar($clienteTemporal->totalFacturas() === 0 && $clienteTemporal->puedeEliminarse(), 'Cliente sin facturas puede eliminarse');

$pagClientesId = $clienteRepo->buscarPaginado($paginador, '1075001', 1);
$pagClientesNombre = $clienteRepo->buscarPaginado($paginador, 'Carlos', 1);
verificar($pagClientesId['total'] === 1 && $pagClientesId['filas'][0] instanceof Cliente, 'ClienteRepositorio::buscarPaginado filtra por ID');
verificar($pagClientesNombre['total'] === 1 && $pagClientesNombre['filas'][0]->id() === 1075002, 'ClienteRepositorio::buscarPaginado filtra por nombre');
verificar(count($clienteRepo->listarTodosParaSelector()) === 2, 'ClienteRepositorio::listarTodosParaSelector lista clientes');

verificar($clienteRepo->actualizarNombre(1075002, 'Carlos Pérez Editado'), 'ClienteRepositorio::actualizarNombre actualiza');
verificar($clienteRepo->buscarPorId(1075002)?->nombre() === 'Carlos Pérez Editado', 'ClienteRepositorio persiste nombre actualizado');
verificar($clienteRepo->contarFacturas(1075002) === 0, 'ClienteRepositorio::contarFacturas devuelve 0 sin facturas');
verificar($clienteRepo->eliminar(1075002), 'ClienteRepositorio::eliminar borra cliente sin facturas');
verificar($clienteRepo->buscarPorId(1075002) === null, 'Cliente eliminado ya no existe');

// 4. Pruebas de ProductoRepositorio
$idProd1 = $productoRepo->insertar('Arroz Diana', 'kg', 10, '4500.50');
$idProd2 = $productoRepo->insertar('Aceite Girasol', 'lt', 3, '9800.00');
verificar($idProd1 > 0 && $idProd2 > 0, 'ProductoRepositorio::insertar retorna IDs generados');

$prod1 = $productoRepo->buscarPorId($idProd1);
verificar($prod1 instanceof Producto && $prod1->stock() === 10 && !$prod1->tieneStockBajo(), 'ProductoRepositorio::buscarPorId hidrata entidad');
$prod2 = $productoRepo->buscarPorId($idProd2);
verificar($prod2 instanceof Producto && $prod2->tieneStockBajo() && $prod2->puedeEliminarse(), 'Producto con stock 3 marca stock bajo');

$pagProductos = $productoRepo->buscarPaginado($paginador, 'Arroz', 1);
verificar($pagProductos['total'] === 1 && $pagProductos['filas'][0] instanceof Producto, 'ProductoRepositorio::buscarPaginado filtra por nombre');
verificar(count($productoRepo->listarDisponiblesParaVenta()) === 2, 'ProductoRepositorio::listarDisponiblesParaVenta devuelve catálogo');

verificar($productoRepo->actualizar($idProd2, 'Aceite Vegetal', 'lt', 4, '9900.00'), 'ProductoRepositorio::actualizar modifica producto');
verificar($productoRepo->buscarPorId($idProd2)?->nombre() === 'Aceite Vegetal', 'Producto actualizado refleja nuevo nombre');

$bd->iniciarTransaccion();
$bloqueoProd = $productoRepo->buscarParaBloqueo($idProd1);
verificar($bloqueoProd !== null && (int)$bloqueoProd['stock'] === 10, 'ProductoRepositorio::buscarParaBloqueo lee fila en transacción');
verificar($productoRepo->descontarStock($idProd1, 4), 'ProductoRepositorio::descontarStock descuenta cuando hay existencias');
verificar(!$productoRepo->descontarStock($idProd1, 100), 'ProductoRepositorio::descontarStock rechaza si stock insuficiente');
$bd->confirmar();
verificar($productoRepo->buscarPorId($idProd1)?->stock() === 6, 'Stock queda en 6 tras descuento y rechazo');

verificar($productoRepo->reponerStock($idProd1, 4), 'ProductoRepositorio::reponerStock repone existencias');
verificar($productoRepo->buscarPorId($idProd1)?->stock() === 10, 'Stock vuelve a 10 tras reposición');

$idProdDescartable = $productoRepo->insertar('Sal Refisal', 'kg', 0, '1500.00');
verificar($productoRepo->buscarPorId($idProdDescartable)?->estaAgotado() === true, 'Producto con stock 0 figura agotado');
verificar($productoRepo->contarDetalles($idProdDescartable) === 0, 'ProductoRepositorio::contarDetalles es 0 sin ventas');
verificar($productoRepo->eliminar($idProdDescartable), 'ProductoRepositorio::eliminar borra producto sin detalles');

// 5. Pruebas de FacturaRepositorio e inmutabilidad histórica
$bd->iniciarTransaccion();
$bloqueoCli = $clienteRepo->buscarParaBloqueo(1075001);
verificar($bloqueoCli !== null && $bloqueoCli['nombre'] === 'Ana María Gómez', 'ClienteRepositorio::buscarParaBloqueo funciona en transacción');
$idFactura = $facturaRepo->insertarFactura(1075001, (string)$bloqueoCli['nombre']);
$facturaRepo->insertarDetalle($idFactura, $idProd1, 'Arroz Diana', 'kg', '4500.50', 2);
$facturaRepo->insertarDetalle($idFactura, $idProd2, 'Aceite Vegetal', 'lt', '9900.00', 1);
verificar($productoRepo->descontarStock($idProd1, 2) && $productoRepo->descontarStock($idProd2, 1), 'Descuento de stock en factura');
$totalBD = $facturaRepo->calcularTotalEnBD($idFactura);
verificar($totalBD === '18901.00', 'FacturaRepositorio::calcularTotalEnBD calcula suma exacta');
$bd->confirmar();

// Editar catálogo y cliente después de vender NO debe alterar el comprobante histórico
$clienteRepo->actualizarNombre(1075001, 'Ana María Gómez Modificada');
$productoRepo->actualizar($idProd1, 'Arroz Premium', 'bulto', 8, '8000.00');

$factura = $facturaRepo->buscarPorId($idFactura);
verificar($factura instanceof Factura && count($factura->detalles()) === 2, 'FacturaRepositorio::buscarPorId hidrata Factura y DetalleFactura[]');
verificar($factura->nombreCliente() === 'Ana María Gómez', 'Factura conserva copia histórica del cliente');
verificar($factura->detalles()[0] instanceof DetalleFactura && $factura->detalles()[0]->nombreProducto() === 'Arroz Diana', 'Detalle conserva copia histórica del producto');
verificar($factura->calcularTotal() === 18901.0 && $factura->cantidadUnidades() === 3, 'Factura calcula total y unidades');
verificar($factura->estaPagada() && $factura->esCancelableHoy(), 'Factura recién creada es cancelable hoy');
verificar($clienteRepo->contarFacturas(1075001) === 1, 'ClienteRepositorio::contarFacturas detecta factura asociada');
verificar($productoRepo->contarDetalles($idProd1) === 1, 'ProductoRepositorio::contarDetalles detecta detalle asociado');

$resumenCancel = $facturaRepo->buscarResumenCancelacion($idFactura);
verificar($resumenCancel !== null && (int)$resumenCancel['lineas'] === 2 && (int)$resumenCancel['unidades'] === 3, 'FacturaRepositorio::buscarResumenCancelacion resume factura');

$hoyBogota = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
$pagFacturas = $facturaRepo->buscarPaginado($paginador, (string)$idFactura, $hoyBogota, 1);
verificar($pagFacturas['total'] === 1 && (string)$pagFacturas['filas'][0]['total_factura'] === '18901.00', 'FacturaRepositorio::buscarPaginado filtra por ID y fecha');

$bd->iniciarTransaccion();
$bloqueoFactura = $facturaRepo->buscarParaBloqueo($idFactura);
verificar($bloqueoFactura !== null && $bloqueoFactura['estado_factura'] === 'Pagado', 'FacturaRepositorio::buscarParaBloqueo lee estado Pagado');
verificar($facturaRepo->marcarComoCancelada($idFactura) === true, 'FacturaRepositorio::marcarComoCancelada cambia a Cancelado la primera vez');
verificar($facturaRepo->marcarComoCancelada($idFactura) === false, 'FacturaRepositorio::marcarComoCancelada rechaza segunda cancelación');
$bd->confirmar();

// 6. Pruebas de AuditoriaRepositorio (transacción + rollback vs commit + consultar)
$bd->iniciarTransaccion();
$auditoriaRepo->registrar('Facturas', 'Crear', 'Registro que debe revertirse', true);
$bd->revertir();
verificar(count($auditoriaRepo->consultar($hoyBogota, $hoyBogota, 'Facturas')) === 0, 'AuditoriaRepositorio dentro de transacción se revierte con rollback');

$bd->iniciarTransaccion();
$auditoriaRepo->registrar('Facturas', 'Cancelar', 'Motivo: prueba integración. ' . str_repeat('á', 260), true);
$bd->confirmar();
$registros = $auditoriaRepo->consultar($hoyBogota, $hoyBogota, 'Facturas');
verificar(count($registros) === 1 && $registros[0] instanceof RegistroAccion, 'AuditoriaRepositorio persiste tras commit y devuelve RegistroAccion[]');
verificar(mb_strlen($registros[0]->descripcion(), 'UTF-8') === 255, 'AuditoriaRepositorio recorta descripciones largas a 255 caracteres UTF-8');

// 7. Pruebas de ConexionBD::llamarProcedimiento() con los 4 procedimientos de referencias/db.sql
$repVentas = $bd->llamarProcedimiento('CALL reporte_ventas_por_fecha(?, ?)', 'ss', [$hoyBogota, $hoyBogota]);
$repPeriodo = $bd->llamarProcedimiento('CALL reporte_ventas_por_periodo(?, ?, ?)', 'sss', [$hoyBogota, $hoyBogota, 'dia']);
$repUnidades = $bd->llamarProcedimiento('CALL reporte_unidades_vendidas(?, ?)', 'ss', [$hoyBogota, $hoyBogota]);
$repExistencias = $bd->llamarProcedimiento('CALL reporte_existencias()');

verificar(count($repVentas) === 1 && $repVentas[0]['estado_factura'] === 'Cancelado', 'llamarProcedimiento ejecuta reporte_ventas_por_fecha');
verificar(count($repPeriodo) === 1 && (int)$repPeriodo[0]['canceladas'] === 1, 'llamarProcedimiento ejecuta reporte_ventas_por_periodo');
verificar(count($repUnidades) === 0, 'llamarProcedimiento ejecuta reporte_unidades_vendidas excluyendo canceladas');
verificar(count($repExistencias) === 2, 'llamarProcedimiento ejecuta reporte_existencias y drena resultados');

limpiarBasePruebas($bd);

echo $pruebas . " verificaciones de repositorios correctas.\n";
