<?php
/**
 * Archivo: datos_reportes.php
 * Módulo: Reportes — puente de servicios y compatibilidad.
 * Propósito: instanciar ReporteServicio con ReporteRepositorio y exponer utilidades comunes de las vistas.
 */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Validador;
use LaUnica\Repositorios\ReporteRepositorio;
use LaUnica\Servicios\ReporteServicio;

if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

/**
 * Construye el servicio de reportes reutilizando ConexionBD si ya fue inicializada.
 */
function crearServicioReportes(?ConexionBD $bd = null): ReporteServicio
{
    $conexionBd = $bd ?? new ConexionBD(ConfiguracionBD::cargar());

    return new ReporteServicio(new ReporteRepositorio($conexionBd));
}

function registrarErrorReporte(string $operacion, Throwable $error): void
{
    if (class_exists(ManejadorErrores::class)) {
        ManejadorErrores::registrar($operacion, $error);
        return;
    }

    if (function_exists('registrarErrorServidor')) {
        registrarErrorServidor($operacion, $error);
        return;
    }

    error_log($operacion . ': ' . $error->getMessage());
}

function escaparReporte(mixed $valor): string
{
    if (class_exists(Formateador::class)) {
        return Formateador::escapar($valor);
    }

    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function monedaReporte(mixed $valor): string
{
    if (class_exists(Formateador::class)) {
        return Formateador::monedaCop($valor);
    }

    return '$' . number_format((float)$valor, 2, ',', '.') . ' COP';
}

/**
 * @param array<string, mixed> $origen
 */
function leerTextoReporte(array $origen, string $campo): string
{
    if (class_exists(Validador::class)) {
        return Validador::leerTexto($origen, $campo);
    }

    return isset($origen[$campo]) && is_string($origen[$campo]) ? trim($origen[$campo]) : '';
}

function umbralStockBajoReporte(): int
{
    return class_exists(Entorno::class) ? Entorno::STOCK_BAJO : ReporteServicio::umbralStockBajo();
}

/**
 * Compatibilidad para consumidores del catálogo de reportes sin abrir conexión SQL.
 *
 * @return array<string, array<string, mixed>>
 */
function catalogoReportes(): array
{
    return (new ReporteServicio(new class implements \LaUnica\Repositorios\ReporteRepositorioInterface {
        public function ventasPorFecha(?string $desde, ?string $hasta): array { return []; }
        public function ventasPorPeriodo(string $desde, string $hasta, string $agrupacion): array { return []; }
        public function unidadesVendidas(?string $desde, ?string $hasta): array { return []; }
        public function existencias(): array { return []; }
        public function consultarReporteCatalogo(string $clave): array { return []; }
    }))->catalogo();
}
