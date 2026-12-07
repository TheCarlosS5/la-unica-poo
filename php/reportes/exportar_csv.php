<?php
/**
 * Archivo: exportar_csv.php
 * Módulo: Reportes — puente de compatibilidad hacia ExportadorCsv.
 */

declare(strict_types=1);

use LaUnica\Servicios\ExportadorCsv;

if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/src/autoload.php';

/**
 * Compatibilidad con llamadas previas: delega en LaUnica\Servicios\ExportadorCsv.
 *
 * @param array<int, array<string, string>> $columnas
 * @param array<int, array<string, mixed>> $filas
 */
function exportarReporteCsv(string $nombre, array $columnas, array $filas, bool $disponible): void
{
    ExportadorCsv::exportarSiSolicitado($nombre, $columnas, $filas, $disponible);
}
