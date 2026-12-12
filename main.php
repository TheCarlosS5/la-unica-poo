<?php
// Punto de entrada al panel principal tras verificar la aceptación de términos.

declare(strict_types=1);

use LaUnica\Core\Entorno;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;

require_once __DIR__ . '/src/autoload.php';

Entorno::inicializar();
ManejadorErrores::registrarHandlersGlobales();
Seguridad::enviarEncabezadosHttp();
Seguridad::exigirAceptacionTerminos();

require __DIR__ . '/php/inicio/main.php';
