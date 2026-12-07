<?php
/**
 * Archivo: main.php
 * Módulo: Enrutamiento inicial hacia el panel de control.
 * Propósito: verificar la aceptación de términos y condiciones antes de
 *            delegar la página principal al módulo de Inicio.
 */

declare(strict_types=1);

use LaUnica\Core\Entorno;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;

require_once __DIR__ . '/src/autoload.php';
Entorno::inicializar();
ManejadorErrores::registrarHandlersGlobales();
Seguridad::enviarEncabezadosHttp();
Seguridad::exigirAceptacionTerminos();

// Cargar página principal del sistema
require __DIR__ . '/php/inicio/main.php';
