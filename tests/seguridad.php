<?php
/**
 * Pruebas de regresión CLI sin base de datos para Core de seguridad, validación y errores.
 * Ejecución: php tests/seguridad.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Seguridad;
use LaUnica\Core\Validador;

require_once __DIR__ . '/../src/autoload.php';

Entorno::inicializar();

$pruebas = 0;

function verificarSeguridad(bool $condicion, string $caso): void
{
    global $pruebas;

    if (!$condicion) {
        fwrite(STDERR, 'FALLO: ' . $caso . PHP_EOL);
        exit(1);
    }

    $pruebas++;
}

// 1. Entorno
verificarSeguridad(date_default_timezone_get() === Entorno::ZONA_HORARIA, 'Zona horaria America/Bogota');
verificarSeguridad(Entorno::STOCK_BAJO === 5, 'Constante STOCK_BAJO = 5');
verificarSeguridad(Entorno::ENTERO_MAXIMO === 2147483647, 'Constante ENTERO_MAXIMO');

// 2. Términos de uso (sesión y cookie)
unset($_SESSION['terminos_aceptados'], $_COOKIE[Seguridad::COOKIE_TERMINOS]);
verificarSeguridad(!Seguridad::terminosAceptados(), 'Entrada sin aceptación de términos');

Seguridad::aceptarTerminos();
verificarSeguridad(Seguridad::terminosAceptados(), 'Aceptación guardada en sesión');

Seguridad::revocarTerminos();
verificarSeguridad(!Seguridad::terminosAceptados(), 'Revocación de términos en sesión');

$_COOKIE[Seguridad::COOKIE_TERMINOS] = Seguridad::VALOR_COOKIE_TERMINOS;
verificarSeguridad(Seguridad::terminosAceptados(), 'Aceptación recordada por cookie');
unset($_COOKIE[Seguridad::COOKIE_TERMINOS]);

// 3. Tokens CSRF
$token = Seguridad::obtenerTokenCsrf();
verificarSeguridad(is_string($token) && strlen($token) === 64, 'Token CSRF de 32 bytes hex');
verificarSeguridad(Seguridad::validarTokenCsrf($token), 'CSRF válido');
foreach ([null, '', 'incorrecto', str_repeat('a', 64), [], [$token]] as $invalido) {
    verificarSeguridad(!Seguridad::validarTokenCsrf($invalido), 'CSRF inválido o manipulado rechazado');
}

// 4. Validaciones de entrada
verificarSeguridad(Validador::entero('2147483648') === null, 'Entero fuera de INT rechazado');
verificarSeguridad(Validador::entero('-1') === null, 'Existencias negativas rechazadas');
verificarSeguridad(Validador::entero('0') === 0, 'Existencias cero permitidas');
verificarSeguridad(Validador::entero(true) === null, 'Booleano rechazado como entero');
verificarSeguridad(Validador::id('0') === null, 'Documento cero rechazado');
verificarSeguridad(Validador::id('123456') === 123456, 'Documento positivo válido');
verificarSeguridad(Validador::fecha('2026-02-30') === false, 'Fecha inexistente rechazada');
verificarSeguridad(Validador::fecha('2026-12-07') === true, 'Fecha válida aceptada');
verificarSeguridad(Validador::leerTexto(['pagina' => ['2']], 'pagina') === '', 'Parámetro anidado neutralizado');
verificarSeguridad(Validador::leerTexto(['nombre' => '  Ana  '], 'nombre') === 'Ana', 'Texto recortado correctamente');
verificarSeguridad(Validador::longitud('Ñandú') === 5, 'Longitud UTF-8 correcta');
verificarSeguridad(Validador::precioDecimal('1500.50') === true, 'Precio con 2 decimales válido');
verificarSeguridad(Validador::precioDecimal('100.123') === false, 'Precio con 3 decimales rechazado');
verificarSeguridad(Validador::precioDecimal('-10') === false, 'Precio negativo rechazado');

// 5. Formateo y escape HTML
verificarSeguridad(
    Formateador::escapar('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
    'Escape HTML contra XSS'
);
verificarSeguridad(Formateador::monedaCop(1234.5) === '$1.234,50 COP', 'Formato moneda COP');
verificarSeguridad(Formateador::esFechaDeHoy(date('Y-m-d') . ' 10:15:00') === true, 'Fecha de hoy reconocida');
verificarSeguridad(Formateador::esFechaDeHoy('2020-01-01 10:15:00') === false, 'Fecha pasada rechazada como hoy');

// 6. Registro técnico JSON sin SQL
$archivoTemporal = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'la_unica_test_error_' . uniqid('', true) . '.log';
try {
    ManejadorErrores::registrar('prueba_cli', new RuntimeException('Fallo simulado', 500), $archivoTemporal);
    $contenido = file_get_contents($archivoTemporal);
    $decodificado = is_string($contenido) ? json_decode(trim($contenido), true) : null;
    verificarSeguridad(is_array($decodificado), 'Log JSON válido generado');
    verificarSeguridad(($decodificado['operacion'] ?? '') === 'prueba_cli', 'Operación registrada en log JSON');
    verificarSeguridad(($decodificado['mensaje'] ?? '') === 'Fallo simulado', 'Mensaje registrado en log JSON');
} finally {
    if (is_file($archivoTemporal)) {
        @unlink($archivoTemporal);
    }
}

echo $pruebas . " verificaciones de seguridad correctas.\n";
