<?php
// Procesa la aceptación o rechazo de términos de uso mediante POST y CSRF.

declare(strict_types=1);

use LaUnica\Core\Entorno;
use LaUnica\Core\Seguridad;

require_once __DIR__ . '/src/autoload.php';

Entorno::inicializar();
Seguridad::enviarEncabezadosHttp();
Seguridad::iniciarSesion();

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

$token = $_POST['csrf_token'] ?? null;
if (!Seguridad::validarTokenCsrf($token)) {
    http_response_code(403);
    exit('Solicitud no válida. Actualiza la página de términos.');
}

$acepto = isset($_POST['aceptar']);
$rechazo = isset($_POST['rechazar']);

if ($acepto === $rechazo) {
    http_response_code(400);
    exit('Selecciona una sola acción.');
}

if ($acepto) {
    Seguridad::aceptarTerminos();
    header('Location: main.php', true, 303);
    exit;
}

Seguridad::revocarTerminos();
header('Location: terminos.php?rechazado=1', true, 303);
exit;
