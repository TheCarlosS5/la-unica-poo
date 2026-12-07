<?php
/**
 * Pruebas unitarias CLI sin base de datos para servicios de negocio y protección CSV.
 * Ejecución: php tests/servicios.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use LaUnica\Core\Entorno;
use LaUnica\Entidades\RegistroAccion;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use LaUnica\Repositorios\ReporteRepositorioInterface;
use LaUnica\Servicios\ExportadorCsv;
use LaUnica\Servicios\HistorialServicio;
use LaUnica\Servicios\ReporteServicio;

require_once __DIR__ . '/../src/autoload.php';

Entorno::inicializar();

$pruebas = 0;

function verificarServicio(bool $condicion, string $caso): void
{
    global $pruebas;

    if (!$condicion) {
        fwrite(STDERR, 'FALLO: ' . $caso . PHP_EOL);
        exit(1);
    }

    $pruebas++;
}

function verificarExcepcion(callable $operacion, string $claseEsperada, string $caso): void
{
    try {
        $operacion();
    } catch (Throwable $e) {
        verificarServicio($e instanceof $claseEsperada, $caso);
        return;
    }

    verificarServicio(false, $caso . ' (no lanzó excepción)');
}

// 1. HistorialServicio — con doble de AuditoriaRepositorioInterface (DIP)
$auditoriaFalsa = new class implements AuditoriaRepositorioInterface {
    /** @var array<int, RegistroAccion> */
    public array $registros = [];

    public function registrar(string $modulo, string $accion, string $descripcion, bool $enTransaccion = false): void
    {
        $this->registros[] = new RegistroAccion(count($this->registros) + 1, date('Y-m-d H:i:s'), $modulo, $accion, $descripcion);
    }

    public function consultar(string $desde, string $hasta, string $modulo = ''): array
    {
        return array_values(array_filter(
            $this->registros,
            static fn (RegistroAccion $r): bool => $modulo === '' || $r->modulo() === $modulo
        ));
    }
};

$auditoriaFalsa->registrar('Clientes', 'Crear', 'Cliente #1 creado');
$auditoriaFalsa->registrar('Facturas', 'Cancelar', 'Factura #10 cancelada');

$historialConBd = new HistorialServicio($auditoriaFalsa);
$todas = $historialConBd->consultarAcciones('2026-12-01', '2026-12-31');
$soloFacturas = $historialConBd->consultarAcciones('2026-12-01', '2026-12-31', 'Facturas');

verificarServicio(count($todas) === 2, 'HistorialServicio consulta todas las acciones');
verificarServicio(count($soloFacturas) === 1 && $soloFacturas[0]->modulo() === 'Facturas', 'HistorialServicio filtra por módulo');

verificarExcepcion(
    static fn () => $historialConBd->consultarAcciones('2026-02-30', '2026-12-07'),
    InvalidArgumentException::class,
    'HistorialServicio rechaza fechas inválidas'
);
verificarExcepcion(
    static fn () => $historialConBd->consultarAcciones('2026-12-10', '2026-12-07'),
    InvalidArgumentException::class,
    'HistorialServicio rechaza rango invertido'
);
verificarExcepcion(
    static fn () => $historialConBd->consultarAcciones('2026-12-01', '2026-12-07', 'ModuloInvalido'),
    InvalidArgumentException::class,
    'HistorialServicio rechaza módulo no permitido'
);

// 2. HistorialServicio — modo sin BD (errores en archivo JSON)
$historialSinBd = new HistorialServicio();
verificarExcepcion(
    static fn () => $historialSinBd->consultarAcciones('2026-12-01', '2026-12-07'),
    RuntimeException::class,
    'HistorialServicio sin BD impide consultar SQL'
);

$archivoLog = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'la_unica_test_historial_' . uniqid('', true) . '.log';
try {
    $lineas = [
        json_encode(['fecha' => '2026-12-06 18:00:00', 'operacion' => 'antiguo', 'mensaje' => 'Fuera de rango']),
        'linea_corrupta_no_json',
        json_encode(['fecha' => '2026-12-07 08:00:00', 'operacion' => 'primero', 'mensaje' => 'Error temprano']),
        json_encode(['fecha' => '2026-12-07 11:30:00', 'operacion' => 'segundo', 'mensaje' => 'Error reciente']),
    ];
    file_put_contents($archivoLog, implode(PHP_EOL, $lineas) . PHP_EOL);

    $errores = $historialSinBd->consultarErroresArchivo('2026-12-07', '2026-12-07', $archivoLog);
    verificarServicio(count($errores) === 2, 'HistorialServicio filtra errores por fecha e ignora líneas corruptas');
    verificarServicio(($errores[0]['operacion'] ?? '') === 'segundo', 'HistorialServicio ordena errores más recientes primero');
    verificarServicio(($errores[1]['operacion'] ?? '') === 'primero', 'HistorialServicio conserva segundo error en orden');
} finally {
    if (is_file($archivoLog)) {
        @unlink($archivoLog);
    }
}

// 3. ExportadorCsv — protección contra fórmulas CSV, BOM UTF-8 y moneda
verificarServicio(ExportadorCsv::sanitizarCelda('=1+1') === "'=1+1", 'CSV neutraliza fórmula con =');
verificarServicio(ExportadorCsv::sanitizarCelda('+CMD|calc') === "'+CMD|calc", 'CSV neutraliza fórmula con +');
verificarServicio(ExportadorCsv::sanitizarCelda('-10+2') === "'-10+2", 'CSV neutraliza fórmula con -');
verificarServicio(ExportadorCsv::sanitizarCelda('@SUM(A1:A2)') === "'@SUM(A1:A2)", 'CSV neutraliza fórmula con @');
verificarServicio(ExportadorCsv::sanitizarCelda('  =HYPERLINK()') === "'  =HYPERLINK()", 'CSV neutraliza fórmula con espacios previos');
verificarServicio(ExportadorCsv::sanitizarCelda('1250.75', 'moneda') === '1250,75', 'CSV formatea moneda con coma decimal');

$csv = ExportadorCsv::construirContenido(
    [
        ['campo' => 'cliente', 'titulo' => 'Cliente'],
        ['campo' => 'total', 'titulo' => 'Total', 'tipo' => 'moneda'],
    ],
    [
        ['cliente' => '=1+1', 'total' => '2500.50'],
    ]
);
verificarServicio(str_starts_with($csv, "\xEF\xBB\xBF"), 'CSV inicia con BOM UTF-8');
verificarServicio(str_contains($csv, "Cliente;Total\r\n"), 'CSV usa separador ; y CRLF');
verificarServicio(str_contains($csv, "'=1+1;2500,50\r\n"), 'CSV exporta celda protegida y moneda formateada');

// 4. ReporteServicio — con doble de ReporteRepositorioInterface (DIP)
$repositorioReportesFalso = new class implements ReporteRepositorioInterface {
    public function ventasPorFecha(?string $desde, ?string $hasta): array
    {
        return [
            ['id_factura' => 1, 'total_factura' => '10000.00', 'estado_factura' => 'Pagado'],
            ['id_factura' => 2, 'total_factura' => '5000.00', 'estado_factura' => 'Pagado'],
        ];
    }

    public function ventasPorPeriodo(string $desde, string $hasta, string $agrupacion): array
    {
        return [
            ['inicio_periodo' => '2026-12-07', 'cantidad_facturas' => 2, 'total_ventas' => '15000.00'],
        ];
    }

    public function unidadesVendidas(?string $desde, ?string $hasta): array
    {
        return [
            ['id_producto' => 10, 'producto' => 'Arroz', 'unidades_vendidas' => 4, 'total_vendido' => '12800.00'],
        ];
    }

    public function existencias(): array
    {
        return [
            ['id_producto' => 10, 'nombre' => 'Arroz', 'stock' => 0, 'precio_unitario' => '3200.00'],
            ['id_producto' => 11, 'nombre' => 'Aceite', 'stock' => 3, 'precio_unitario' => '9000.00'],
            ['id_producto' => 12, 'nombre' => 'Azúcar', 'stock' => 10, 'precio_unitario' => '4000.00'],
        ];
    }

    public function consultarReporteCatalogo(string $clave): array
    {
        return [];
    }
};

$reporteServicio = new ReporteServicio($repositorioReportesFalso);
$resumen = $reporteServicio->obtenerResumenDelDia('2026-12-07');
$existencias = $reporteServicio->consultarExistencias();

verificarServicio($resumen['ventas_hoy'] === 2, 'ReporteServicio cuenta facturas Pagado del día');
verificarServicio($resumen['total_hoy'] === 15000.0, 'ReporteServicio suma total de ventas del día');
verificarServicio($resumen['unidades_hoy'] === 4, 'ReporteServicio suma unidades vendidas del día');
verificarServicio($existencias['agotados'] === 1, 'ReporteServicio cuenta productos agotados');
verificarServicio($existencias['bajos'] === 1, 'ReporteServicio cuenta productos con stock bajo');
verificarServicio($existencias['valor_inventario'] === 67000.0, 'ReporteServicio calcula valor de inventario');

echo $pruebas . " verificaciones de servicios correctas.\n";
