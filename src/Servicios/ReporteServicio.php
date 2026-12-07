<?php
declare(strict_types=1);

namespace LaUnica\Servicios;

use DateTimeImmutable;
use InvalidArgumentException;
use LaUnica\Core\Entorno;
use LaUnica\Core\Validador;
use LaUnica\Repositorios\ReporteRepositorioInterface;

/**
 * Orquesta consultas, agregaciones, validaciones y metadatos del módulo de reportes (DIP).
 */
final class ReporteServicio
{
    private const STOCK_BAJO_DEFECTO = 5;

    /** @var array<string, string> */
    public const VISTAS_VENTAS = [
        'factura' => 'Factura',
        'dia' => 'Día',
        'semana' => 'Semana',
        'mes' => 'Mes',
        'anio' => 'Año',
    ];

    public function __construct(private ReporteRepositorioInterface $reportes)
    {
    }

    /**
     * Devuelve los metadatos de los reportes auxiliares y sus rutas de compatibilidad.
     *
     * @return array<string, array<string, mixed>>
     */
    public function catalogo(): array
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

    /**
     * @return array<string, mixed>|null
     */
    public function obtenerDefinicion(string $clave): ?array
    {
        $catalogo = $this->catalogo();

        return $catalogo[$clave] ?? null;
    }

    /**
     * Calcula los indicadores diarios de ventas, unidades vendidas y estado de inventario.
     *
     * @return array{
     *     ventas_hoy: int,
     *     total_hoy: float,
     *     unidades_hoy: int,
     *     productos_hoy: int,
     *     agotados: int,
     *     bajos: int,
     *     stock_bajo: int
     * }
     */
    public function obtenerResumenDelDia(string $hoy): array
    {
        if (!self::esFechaValida($hoy)) {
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

        $unidadesHoy = (int)array_sum(array_column($productosHoy, 'unidades_vendidas'));
        $umbral = self::umbralStockBajo();
        ['agotados' => $agotados, 'bajos' => $bajos] = self::contarAlertasStock($existencias, $umbral);

        return [
            'ventas_hoy' => $ventasHoy,
            'total_hoy' => $totalHoy,
            'unidades_hoy' => $unidadesHoy,
            'productos_hoy' => count($productosHoy),
            'agotados' => $agotados,
            'bajos' => $bajos,
            'stock_bajo' => $umbral,
        ];
    }

    /**
     * Consulta ventas por factura o agrupadas por período y calcula los totales del rango.
     *
     * @return array{
     *     filas: array<int, array<string, mixed>>,
     *     ventas: int,
     *     total_vendido: float,
     *     promedio: float,
     *     canceladas: int,
     *     total_cancelado: float
     * }
     */
    public function consultarVentas(string $desde, string $hasta, string $ver): array
    {
        self::validarRangoFechas($desde, $hasta);

        if (!isset(self::VISTAS_VENTAS[$ver])) {
            throw new InvalidArgumentException('La opción "Ver por" no es válida.');
        }

        $filas = $ver === 'factura'
            ? $this->reportes->ventasPorFecha($desde, $hasta)
            : $this->reportes->ventasPorPeriodo($desde, $hasta, $ver);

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

        return [
            'filas' => $filas,
            'ventas' => $ventas,
            'total_vendido' => $totalVendido,
            'promedio' => $ventas > 0 ? $totalVendido / $ventas : 0.0,
            'canceladas' => $canceladas,
            'total_cancelado' => $totalCancelado,
        ];
    }

    /**
     * Consulta unidades vendidas por producto en un rango y totaliza unidades e importe.
     *
     * @return array{
     *     filas: array<int, array<string, mixed>>,
     *     total_unidades: int,
     *     total_vendido: float,
     *     total_productos: int
     * }
     */
    public function consultarUnidadesVendidas(string $desde, string $hasta): array
    {
        self::validarRangoFechas($desde, $hasta);

        $productos = $this->reportes->unidadesVendidas($desde, $hasta);
        $totalUnidades = (int)array_sum(array_column($productos, 'unidades_vendidas'));
        $totalVendido = (float)array_sum(array_map('floatval', array_column($productos, 'total_vendido')));

        return [
            'filas' => $productos,
            'total_unidades' => $totalUnidades,
            'total_vendido' => $totalVendido,
            'total_productos' => count($productos),
        ];
    }

    /**
     * Consulta existencias ordenadas ascendentemente y calcula alertas e inventario valorizado.
     *
     * @return array{
     *     filas: array<int, array<string, mixed>>,
     *     agotados: int,
     *     bajos: int,
     *     total_productos: int,
     *     valor_inventario: float,
     *     stock_bajo: int
     * }
     */
    public function consultarExistencias(): array
    {
        $productos = $this->reportes->existencias();
        $umbral = self::umbralStockBajo();
        ['agotados' => $agotados, 'bajos' => $bajos] = self::contarAlertasStock($productos, $umbral);

        $valorInventario = 0.0;
        foreach ($productos as $producto) {
            $valorInventario += (int)($producto['stock'] ?? 0) * (float)($producto['precio_unitario'] ?? 0);
        }

        return [
            'filas' => $productos,
            'agotados' => $agotados,
            'bajos' => $bajos,
            'total_productos' => count($productos),
            'valor_inventario' => $valorInventario,
            'stock_bajo' => $umbral,
        ];
    }

    /**
     * Valida la clave del catálogo y devuelve las filas del reporte auxiliar.
     *
     * @return array<int, array<string, mixed>>
     */
    public function consultarReporteCatalogo(string $clave): array
    {
        if ($this->obtenerDefinicion($clave) === null) {
            throw new InvalidArgumentException('El reporte solicitado no está disponible.');
        }

        return $this->reportes->consultarReporteCatalogo($clave);
    }

    /**
     * Formatea la fecha inicial de un período agrupado en una etiqueta legible en español.
     */
    public function etiquetaPeriodo(string $inicio, string $ver): string
    {
        $meses = [
            1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
        ];
        $dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

        $fecha = strtotime($inicio);
        if ($fecha === false) {
            return $inicio;
        }

        if ($ver === 'semana') {
            return date('d/m', $fecha) . ' al ' . date('d/m/Y', strtotime('+6 days', $fecha));
        }

        if ($ver === 'mes') {
            return $meses[(int)date('n', $fecha)] . ' ' . date('Y', $fecha);
        }

        if ($ver === 'anio') {
            return date('Y', $fecha);
        }

        return $dias[(int)date('w', $fecha)] . ' ' . date('d/m/Y', $fecha);
    }

    public static function umbralStockBajo(): int
    {
        return class_exists(Entorno::class) ? Entorno::STOCK_BAJO : self::STOCK_BAJO_DEFECTO;
    }

    private static function validarRangoFechas(string $desde, string $hasta): void
    {
        if (!self::esFechaValida($desde) || !self::esFechaValida($hasta)) {
            throw new InvalidArgumentException('Ingresa fechas válidas.');
        }

        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha "desde" no puede ser posterior a la fecha "hasta".');
        }
    }

    private static function esFechaValida(string $valor): bool
    {
        if (class_exists(Validador::class)) {
            return Validador::fecha($valor);
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }

    /**
     * @param array<int, array<string, mixed>> $productos
     * @return array{agotados: int, bajos: int}
     */
    private static function contarAlertasStock(array $productos, int $umbral): array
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

        return ['agotados' => $agotados, 'bajos' => $bajos];
    }
}
