<?php
// Consultas, totales y metadatos del módulo de reportes.

declare(strict_types=1);

namespace LaUnica\Servicios;

use InvalidArgumentException;
use LaUnica\Core\Entorno;
use LaUnica\Core\Validador;
use LaUnica\Repositorios\ReporteRepositorioInterface;

final class ReporteServicio
{
    public const VISTAS_VENTAS = [
        'factura' => 'Factura',
        'dia' => 'Día',
        'semana' => 'Semana',
        'mes' => 'Mes',
        'anio' => 'Año',
    ];

    private ReporteRepositorioInterface $reportes;

    public function __construct(ReporteRepositorioInterface $reportes)
    {
        $this->reportes = $reportes;
    }

    public static function definicionesCatalogo(): array
    {
        return [
            'clientes' => [
                'archivo' => 'clientes_y_facturas.php',
                'titulo' => 'Clientes y cantidad de facturas',
                'descripcion' => 'Para el operador de caja. Muestra qué clientes compran con más frecuencia e incluye a los que todavía no tienen facturas.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'El conteo incluye facturas Pagado y Cancelado.',
                'vacio' => 'Todavía no hay clientes registrados.',
                'columnas' => [
                    ['campo' => 'id_cliente', 'titulo' => 'ID cliente', 'tipo' => 'id'],
                    ['campo' => 'nombre', 'titulo' => 'Cliente', 'tipo' => 'texto'],
                    ['campo' => 'total_facturas', 'titulo' => 'Facturas', 'tipo' => 'entero'],
                ],
                'enlace_factura' => false,
            ],
            'total_facturas' => [
                'archivo' => 'total_vigente_por_factura.php',
                'titulo' => 'Total por factura',
                'descripcion' => 'Suma cantidad por precio de venta de cada factura Pagado.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'Usa el precio registrado en cada venta. Las facturas canceladas y las que no tienen detalles no aparecen.',
                'vacio' => 'No hay ventas vigentes para calcular.',
                'columnas' => [
                    ['campo' => 'id_factura', 'titulo' => 'Factura', 'tipo' => 'id'],
                    ['campo' => 'cliente', 'titulo' => 'Cliente', 'tipo' => 'texto'],
                    ['campo' => 'estado_factura', 'titulo' => 'Estado', 'tipo' => 'estado'],
                    ['campo' => 'total_factura', 'titulo' => 'Total', 'tipo' => 'moneda'],
                ],
                'enlace_factura' => true,
            ],
            'unidades_productos' => [
                'archivo' => 'unidades_facturadas_por_producto.php',
                'titulo' => 'Unidades vendidas por producto',
                'descripcion' => 'Suma las cantidades vendidas de cada producto en facturas Pagado.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'Excluye las facturas canceladas, cuyas unidades ya volvieron al inventario. Solo aparecen productos con al menos una venta vigente.',
                'vacio' => 'Todavía no hay productos vendidos.',
                'columnas' => [
                    ['campo' => 'id_producto', 'titulo' => 'ID producto', 'tipo' => 'id'],
                    ['campo' => 'producto', 'titulo' => 'Producto', 'tipo' => 'texto'],
                    ['campo' => 'unidades_facturadas', 'titulo' => 'Unidades', 'tipo' => 'entero'],
                ],
                'enlace_factura' => false,
            ],
            'detalle_facturas' => [
                'archivo' => 'detalle_facturas.php',
                'titulo' => 'Detalle de facturas',
                'descripcion' => 'Para el operador de caja. Permite atender una consulta sobre una compra y verificar sus productos, cantidades, precios y subtotales.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'Incluye todos los estados (revisa la columna Estado) y ordena por ID de factura. Precio y subtotal son los registrados en la venta.',
                'vacio' => 'Todavía no hay detalles de factura.',
                'columnas' => [
                    ['campo' => 'id_factura', 'titulo' => 'Factura', 'tipo' => 'id'],
                    ['campo' => 'cliente', 'titulo' => 'Cliente', 'tipo' => 'texto'],
                    ['campo' => 'estado_factura', 'titulo' => 'Estado', 'tipo' => 'estado'],
                    ['campo' => 'fecha_factura', 'titulo' => 'Fecha', 'tipo' => 'fecha'],
                    ['campo' => 'producto', 'titulo' => 'Producto', 'tipo' => 'texto'],
                    ['campo' => 'cantidad', 'titulo' => 'Cantidad', 'tipo' => 'entero'],
                    ['campo' => 'precio_unitario', 'titulo' => 'Precio de venta', 'tipo' => 'moneda'],
                    ['campo' => 'subtotal', 'titulo' => 'Subtotal', 'tipo' => 'moneda'],
                ],
                'enlace_factura' => true,
            ],
            'stock_productos' => [
                'archivo' => 'existencias_productos.php',
                'titulo' => 'Existencias de productos',
                'descripcion' => 'Muestra las existencias y el precio unitario, ordenados por cantidad disponible.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'El orden ascendente permite revisar primero las existencias más bajas. El precio mostrado es el precio actual del catálogo.',
                'vacio' => 'Todavía no hay productos registrados.',
                'columnas' => [
                    ['campo' => 'id_producto', 'titulo' => 'ID producto', 'tipo' => 'id'],
                    ['campo' => 'nombre', 'titulo' => 'Producto', 'tipo' => 'texto'],
                    ['campo' => 'stock', 'titulo' => 'Existencias', 'tipo' => 'entero'],
                    ['campo' => 'precio_unitario', 'titulo' => 'Precio vigente', 'tipo' => 'moneda'],
                ],
                'enlace_factura' => false,
            ],
            'por_estado' => [
                'archivo' => 'facturas_por_estado.php',
                'titulo' => 'Facturas por estado',
                'descripcion' => 'Cuenta las facturas agrupadas por su estado actual.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'El reporte incluye todos los estados que tengan facturas registradas; un estado sin registros no aparece como fila.',
                'vacio' => 'Todavía no hay facturas registradas.',
                'columnas' => [
                    ['campo' => 'estado_factura', 'titulo' => 'Estado', 'tipo' => 'estado'],
                    ['campo' => 'total_facturas', 'titulo' => 'Facturas', 'tipo' => 'entero'],
                ],
                'enlace_factura' => false,
            ],
            'pendientes' => [
                'archivo' => 'facturas_pendientes.php',
                'titulo' => 'Facturas pendientes',
                'descripcion' => 'Consulta de compatibilidad con la otra versión del proyecto. La Única 2 no implementa ventas por cobrar.',
                'fuente' => 'Consulta de las tablas de esta versión',
                'nota' => 'Esta versión solo registra Pagado y Cancelado; no permite crear ventas por cobrar ni registrar pagos pendientes.',
                'vacio' => 'No aplicable: esta versión no admite facturas Pendiente.',
                'columnas' => [
                    ['campo' => 'id_factura', 'titulo' => 'Factura', 'tipo' => 'id'],
                    ['campo' => 'cliente', 'titulo' => 'Cliente', 'tipo' => 'texto'],
                    ['campo' => 'fecha_factura', 'titulo' => 'Fecha', 'tipo' => 'fecha'],
                    ['campo' => 'estado_factura', 'titulo' => 'Estado', 'tipo' => 'estado'],
                ],
                'enlace_factura' => true,
            ],
        ];
    }

    public function catalogo(): array
    {
        return self::definicionesCatalogo();
    }

    public function obtenerDefinicion(string $clave): ?array
    {
        $catalogo = $this->catalogo();
        if (!isset($catalogo[$clave])) {
            return null;
        }

        return $catalogo[$clave];
    }

    public function obtenerResumenDelDia(string $hoy): array
    {
        if (!Validador::fecha($hoy)) {
            throw new InvalidArgumentException('Ingresa una fecha válida.');
        }

        $facturasHoy = $this->reportes->ventasPorFecha($hoy, $hoy);
        $productosHoy = $this->reportes->unidadesVendidas($hoy, $hoy);
        $existencias = $this->reportes->existencias();

        $ventasHoy = 0;
        $totalHoy = 0.0;
        foreach ($facturasHoy as $factura) {
            if (($factura['estado_factura'] ?? '') === 'Pagado') {
                $ventasHoy++;
                $totalHoy += (float)($factura['total_factura'] ?? 0);
            }
        }

        $unidadesHoy = 0;
        foreach ($productosHoy as $producto) {
            $unidadesHoy += (int)($producto['unidades_vendidas'] ?? 0);
        }

        $umbral = self::umbralStockBajo();
        $alertas = $this->contarAlertasStock($existencias, $umbral);

        return [
            'ventas_hoy' => $ventasHoy,
            'total_hoy' => $totalHoy,
            'unidades_hoy' => $unidadesHoy,
            'productos_hoy' => count($productosHoy),
            'agotados' => $alertas['agotados'],
            'bajos' => $alertas['bajos'],
            'stock_bajo' => $umbral,
        ];
    }

    public function consultarVentas(string $desde, string $hasta, string $ver): array
    {
        $this->validarRangoFechas($desde, $hasta);

        if (!isset(self::VISTAS_VENTAS[$ver])) {
            throw new InvalidArgumentException('La opción "Ver por" no es válida.');
        }

        if ($ver === 'factura') {
            $filas = $this->reportes->ventasPorFecha($desde, $hasta);
        } else {
            $filas = $this->reportes->ventasPorPeriodo($desde, $hasta, $ver);
        }

        $ventas = 0;
        $totalVendido = 0.0;
        $canceladas = 0;
        $totalCancelado = 0.0;

        foreach ($filas as $fila) {
            if ($ver === 'factura') {
                if (($fila['estado_factura'] ?? '') === 'Pagado') {
                    $ventas++;
                    $totalVendido += (float)($fila['total_factura'] ?? 0);
                } else {
                    $canceladas++;
                    $totalCancelado += (float)($fila['total_factura'] ?? 0);
                }
            } else {
                $ventas += (int)($fila['ventas'] ?? 0);
                $totalVendido += (float)($fila['total_vendido'] ?? 0);
                $canceladas += (int)($fila['canceladas'] ?? 0);
                $totalCancelado += (float)($fila['total_cancelado'] ?? 0);
            }
        }

        $promedio = 0.0;
        if ($ventas > 0) {
            $promedio = $totalVendido / $ventas;
        }

        return [
            'filas' => $filas,
            'ventas' => $ventas,
            'total_vendido' => $totalVendido,
            'promedio' => $promedio,
            'canceladas' => $canceladas,
            'total_cancelado' => $totalCancelado,
        ];
    }

    public function consultarUnidadesVendidas(string $desde, string $hasta): array
    {
        $this->validarRangoFechas($desde, $hasta);

        $productos = $this->reportes->unidadesVendidas($desde, $hasta);
        $totalUnidades = 0;
        $totalVendido = 0.0;

        foreach ($productos as $producto) {
            $totalUnidades += (int)($producto['unidades_vendidas'] ?? 0);
            $totalVendido += (float)($producto['total_vendido'] ?? 0);
        }

        return [
            'filas' => $productos,
            'total_unidades' => $totalUnidades,
            'total_vendido' => $totalVendido,
            'total_productos' => count($productos),
        ];
    }

    public function consultarExistencias(): array
    {
        $productos = $this->reportes->existencias();
        $umbral = self::umbralStockBajo();
        $alertas = $this->contarAlertasStock($productos, $umbral);

        $valorInventario = 0.0;
        foreach ($productos as $producto) {
            $stock = (int)($producto['stock'] ?? 0);
            $precio = (float)($producto['precio_unitario'] ?? 0);
            $valorInventario += $stock * $precio;
        }

        return [
            'filas' => $productos,
            'agotados' => $alertas['agotados'],
            'bajos' => $alertas['bajos'],
            'total_productos' => count($productos),
            'valor_inventario' => $valorInventario,
            'stock_bajo' => $umbral,
        ];
    }

    public function consultarReporteCatalogo(string $clave): array
    {
        if ($this->obtenerDefinicion($clave) === null) {
            throw new InvalidArgumentException('El reporte solicitado no está disponible.');
        }

        return $this->reportes->consultarReporteCatalogo($clave);
    }

    public function etiquetaPeriodo(string $inicio, string $ver): string
    {
        $meses = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];
        $dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

        $fecha = strtotime($inicio);
        if ($fecha === false) {
            return $inicio;
        }

        if ($ver === 'semana') {
            $finSemana = strtotime('+6 days', $fecha);
            return date('d/m', $fecha) . ' al ' . date('d/m/Y', $finSemana);
        }

        if ($ver === 'mes') {
            $numeroMes = (int)date('n', $fecha);
            return $meses[$numeroMes] . ' ' . date('Y', $fecha);
        }

        if ($ver === 'anio') {
            return date('Y', $fecha);
        }

        $numeroDia = (int)date('w', $fecha);
        return $dias[$numeroDia] . ' ' . date('d/m/Y', $fecha);
    }

    public static function umbralStockBajo(): int
    {
        return Entorno::STOCK_BAJO;
    }

    private function validarRangoFechas(string $desde, string $hasta): void
    {
        if (!Validador::fecha($desde) || !Validador::fecha($hasta)) {
            throw new InvalidArgumentException('Ingresa fechas válidas.');
        }

        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha "desde" no puede ser posterior a la fecha "hasta".');
        }
    }

    private function contarAlertasStock(array $productos, int $umbral): array
    {
        $agotados = 0;
        $bajos = 0;

        foreach ($productos as $producto) {
            $stock = (int)($producto['stock'] ?? 0);
            if ($stock === 0) {
                $agotados++;
            } elseif ($stock <= $umbral) {
                $bajos++;
            }
        }

        return [
            'agotados' => $agotados,
            'bajos' => $bajos,
        ];
    }
}
