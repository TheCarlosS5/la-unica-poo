<?php
// Puente de compatibilidad para exportar reportes a CSV.

declare(strict_types=1);

use LaUnica\Servicios\ExportadorCsv;

if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/src/autoload.php';

function exportarReporteCsv(string $nombre, array $columnas, array $filas, bool $disponible): void
{
    ExportadorCsv::exportarSiSolicitado($nombre, $columnas, $filas, $disponible);
}
