<?php
/**
 * Pruebas unitarias CLI sin base de datos para las cinco entidades de dominio.
 * Ejecución: php tests/entidades.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use LaUnica\Core\Entorno;
use LaUnica\Entidades\Cliente;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;
use LaUnica\Entidades\Producto;
use LaUnica\Entidades\RegistroAccion;

require_once __DIR__ . '/../src/autoload.php';

Entorno::inicializar();

$pruebas = 0;

function verificarEntidad(bool $condicion, string $caso): void
{
    global $pruebas;

    if (!$condicion) {
        fwrite(STDERR, 'FALLO: ' . $caso . PHP_EOL);
        exit(1);
    }

    $pruebas++;
}

// 1. Cliente
$clienteSinFacturas = Cliente::desdeFila([
    'id_cliente' => 1001,
    'nombre' => 'Tienda La Esperanza',
    'fecha_registro' => '2026-12-01 09:00:00',
    'total_facturas' => 0,
]);
$clienteConFacturas = new Cliente(1002, 'Mercado Central', '2026-12-01 09:30:00', 3);

verificarEntidad($clienteSinFacturas->id() === 1001, 'Cliente::id()');
verificarEntidad($clienteSinFacturas->nombre() === 'Tienda La Esperanza', 'Cliente::nombre()');
verificarEntidad($clienteSinFacturas->puedeEliminarse() === true, 'Cliente sin facturas puede eliminarse');
verificarEntidad($clienteConFacturas->puedeEliminarse() === false, 'Cliente con facturas no puede eliminarse');
verificarEntidad($clienteSinFacturas->aArreglo()['id_cliente'] === 1001, 'Cliente::aArreglo()');

// 2. Producto
$productoAgotado = new Producto(10, 'Arroz 500g', 'Bolsa', 0, '3200.00', 0);
$productoBajo = new Producto(11, 'Aceite 1L', 'Botella', Entorno::STOCK_BAJO, '9500.00', 2);
$productoNormal = Producto::desdeFila([
    'id_producto' => 12,
    'nombre' => 'Azúcar 1kg',
    'unidad_medida' => 'Bolsa',
    'stock' => Entorno::STOCK_BAJO + 1,
    'precio_unitario' => '4100.50',
    'total_detalles' => 0,
]);

verificarEntidad($productoAgotado->estaAgotado() === true, 'Producto con stock 0 está agotado');
verificarEntidad($productoAgotado->tieneStockBajo() === true, 'Producto agotado tiene stock bajo');
verificarEntidad($productoAgotado->puedeEliminarse() === true, 'Producto sin detalles puede eliminarse');
verificarEntidad($productoBajo->estaAgotado() === false, 'Producto con stock 5 no está agotado');
verificarEntidad($productoBajo->tieneStockBajo() === true, 'Producto en umbral STOCK_BAJO tiene stock bajo');
verificarEntidad($productoBajo->puedeEliminarse() === false, 'Producto con detalles no puede eliminarse');
verificarEntidad($productoNormal->tieneStockBajo() === false, 'Producto sobre umbral STOCK_BAJO no tiene stock bajo');
verificarEntidad($productoNormal->aArreglo()['precio_unitario'] === '4100.50', 'Producto::aArreglo()');

// 3. DetalleFactura
$detalle1 = DetalleFactura::desdeFila([
    'id_detalle_factura' => 1,
    'id_factura' => 50,
    'id_producto' => 10,
    'nombre_producto' => 'Arroz 500g',
    'unidad_medida' => 'Bolsa',
    'precio_unitario' => '3200.50',
    'cantidad' => 2,
]);
$detalle2 = new DetalleFactura(2, 50, 11, 'Aceite 1L', 'Botella', '9500.00', 3);

verificarEntidad($detalle1->calcularSubtotal() === 6401.0, 'DetalleFactura::calcularSubtotal() exacto');
verificarEntidad($detalle2->calcularSubtotal() === 28500.0, 'DetalleFactura::calcularSubtotal() múltiple');
verificarEntidad($detalle1->aArreglo()['subtotal'] === 6401.0, 'DetalleFactura::aArreglo() incluye subtotal');

// 4. Factura
$hoy = date('Y-m-d') . ' 11:20:00';
$facturaHoy = Factura::desdeFila([
    'id_factura' => 50,
    'id_cliente' => 1001,
    'nombre_cliente' => 'Tienda La Esperanza',
    'estado_factura' => Factura::ESTADO_PAGADO,
    'fecha_factura' => $hoy,
], [$detalle1, $detalle2]);

$facturaCancelada = new Factura(51, 1001, 'Tienda La Esperanza', Factura::ESTADO_CANCELADO, $hoy, [$detalle1]);
$facturaAyer = new Factura(52, 1001, 'Tienda La Esperanza', Factura::ESTADO_PAGADO, '2025-01-10 08:00:00', [$detalle1]);

verificarEntidad($facturaHoy->estaPagada() === true, 'Factura pagada reconocida');
verificarEntidad($facturaHoy->esCancelableHoy() === true, 'Factura Pagado de hoy es cancelable');
verificarEntidad($facturaCancelada->esCancelableHoy() === false, 'Factura ya cancelada no es cancelable');
verificarEntidad($facturaAyer->esCancelableHoy() === false, 'Factura de fecha anterior no es cancelable');
verificarEntidad($facturaHoy->calcularTotal() === 34901.0, 'Factura::calcularTotal() suma detalles');
verificarEntidad($facturaHoy->cantidadUnidades() === 5, 'Factura::cantidadUnidades() suma cantidades');
verificarEntidad(count($facturaHoy->aArreglo()['detalles']) === 2, 'Factura::aArreglo() serializa detalles');

// 5. RegistroAccion
$accion = RegistroAccion::desdeFila([
    'id_log' => 99,
    'fecha' => $hoy,
    'modulo' => 'Facturas',
    'accion' => 'Crear',
    'descripcion' => 'Factura #50 registrada.',
]);

verificarEntidad($accion->id() === 99, 'RegistroAccion::id()');
verificarEntidad($accion->modulo() === 'Facturas', 'RegistroAccion::modulo()');
verificarEntidad($accion->accion() === 'Crear', 'RegistroAccion::accion()');
verificarEntidad($accion->descripcion() === 'Factura #50 registrada.', 'RegistroAccion::descripcion()');
verificarEntidad($accion->aArreglo()['modulo'] === 'Facturas', 'RegistroAccion::aArreglo()');

echo $pruebas . " verificaciones de entidades correctas.\n";
