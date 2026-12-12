<?php
// Utilidades para crear el servicio de reportes y consultar el catálogo.

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Repositorios\ReporteRepositorio;
use LaUnica\Servicios\ReporteServicio;

if (PHP_SAPI !== 'cli' && realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

function crearServicioReportes(?ConexionBD $bd = null): ReporteServicio
{
    $conexionBd = $bd ?? new ConexionBD(ConfiguracionBD::cargar());

    return new ReporteServicio(new ReporteRepositorio($conexionBd));
}

function catalogoReportes(): array
{
    return ReporteServicio::definicionesCatalogo();
}
