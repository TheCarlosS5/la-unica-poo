<?php
// Entrada principal: redirige a main.php si los términos fueron aceptados, o a terminos.php.

declare(strict_types=1);

use LaUnica\Core\Entorno;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;

require_once __DIR__ . '/src/autoload.php';

Entorno::inicializar();
ManejadorErrores::registrarHandlersGlobales();
Seguridad::enviarEncabezadosHttp();

if (Seguridad::terminosAceptados()) {
    header('Location: main.php', true, 303);
} else {
    header('Location: terminos.php', true, 303);
}
exit;
