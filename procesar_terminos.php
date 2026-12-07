<?php
/**
 * Archivo: procesar_terminos.php
 * Módulo: Procesamiento de aceptación de términos y condiciones.
 * Propósito: Gestionar la acción del usuario (Aceptar o Rechazar) mediante POST y CSRF,
 *            establecer o revocar la sesión y cookie de permanencia, y redirigir con HTTP 303.
 */

declare(strict_types=1);

use LaUnica\Core\Entorno;
use LaUnica\Core\Seguridad;

require_once __DIR__ . '/src/autoload.php';

Entorno::inicializar();
Seguridad::enviarEncabezadosHttp();
Seguridad::iniciarSesion();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

if (!Seguridad::validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Solicitud no válida. Actualiza la página de términos.');
}

$acciones = (int)isset($_POST['aceptar']) + (int)isset($_POST['rechazar']);
if ($acciones !== 1) {
    http_response_code(400);
    exit('Selecciona una sola acción.');
}

if (isset($_POST['aceptar'])) {
    Seguridad::aceptarTerminos();
    header('Location: main.php', true, 303);
    exit;
}

Seguridad::revocarTerminos();
header('Location: terminos.php?rechazado=1', true, 303);
exit;
