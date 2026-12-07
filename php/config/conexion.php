<?php
/** Inicializa el autoloader PSR-4, el entorno seguro y, salvo SIN_BASE_DE_DATOS, la conexión POO de la página. */

declare(strict_types=1);

use LaUnica\Core\ConexionBD;
use LaUnica\Core\ConfiguracionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;

require_once dirname(__DIR__, 2) . '/src/autoload.php';

Entorno::inicializar();
ManejadorErrores::registrarHandlersGlobales();
Seguridad::enviarEncabezadosHttp();
Seguridad::exigirAceptacionTerminos();

$baseUrl = Entorno::baseUrl();
$bd = null;
$conexion = null;

if (!defined('SIN_BASE_DE_DATOS')) {
    try {
        $bd = new ConexionBD(ConfiguracionBD::cargar());
        $conexion = $bd->obtenerMysqli();
    } catch (Throwable $error) {
        ManejadorErrores::registrar('conexion_mysql', $error);
        ManejadorErrores::mostrarPaginaError(
            'No se pudo conectar a la base de datos',
            'Comprueba que el servicio de base de datos de Laragon esté iniciado. Si el problema continúa, consulta al responsable del proyecto para revisar la configuración local.'
        );
    }
}
