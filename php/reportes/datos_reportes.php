<?php
/**
 * Archivo: datos_reportes.php
 * Módulo: Reportes — puente de instanciación y compatibilidad del catálogo.
 */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Repositorios\ReporteRepositorio;
use LaUnica\Repositorios\ReporteRepositorioInterface;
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

/**
 * Compatibilidad para consumidores del catálogo de reportes sin abrir conexión SQL.
 *
 * @return array<string, array<string, mixed>>
 */
function catalogoReportes(): array
{
    return (new ReporteServicio(new class implements ReporteRepositorioInterface {
        public function ventasPorFecha(?string $desde, ?string $hasta): array { return []; }
        public function ventasPorPeriodo(string $desde, string $hasta, string $agrupacion): array { return []; }
        public function unidadesVendidas(?string $desde, ?string $hasta): array { return []; }
        public function existencias(): array { return []; }
        public function consultarReporteCatalogo(string $clave): array { return []; }
    }))->catalogo();
}
