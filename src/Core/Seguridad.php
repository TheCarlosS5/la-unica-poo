<?php
// Encabezados de seguridad, sesiones, términos de uso y tokens CSRF.

declare(strict_types=1);

namespace LaUnica\Core;

final class Seguridad
{
    public const COOKIE_TERMINOS = 'la_unica_terminos';
    public const VALOR_COOKIE_TERMINOS = 'aceptados';
    public const DIAS_COOKIE_TERMINOS = 30;

    private const CSP = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; media-src 'self'; object-src 'self'; frame-src 'self'; "
        . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'";

    public static function enviarEncabezadosHttp(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header('Content-Security-Policy: ' . self::CSP);
        header('Cache-Control: no-store');
    }

    public static function iniciarSesion(): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_strict_mode', '1');

            $hashProyecto = substr(hash('sha256', dirname(__DIR__, 2)), 0, 12);
            session_name('la_unica_' . $hashProyecto);

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => Entorno::baseUrl() . '/',
                'secure' => self::esHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }

        return session_status() === PHP_SESSION_ACTIVE;
    }

    public static function terminosAceptados(): bool
    {
        self::iniciarSesion();

        $aceptadoEnSesion = !empty($_SESSION['terminos_aceptados']);
        $aceptadoEnCookie = ($_COOKIE[self::COOKIE_TERMINOS] ?? '') === self::VALOR_COOKIE_TERMINOS;

        return $aceptadoEnSesion || $aceptadoEnCookie;
    }

    public static function exigirAceptacionTerminos(): void
    {
        if (!self::terminosAceptados()) {
            header('Location: ' . Entorno::baseUrl() . '/terminos.php', true, 303);
            exit;
        }

        $_SESSION['terminos_aceptados'] = true;
    }

    public static function aceptarTerminos(): void
    {
        Entorno::inicializar();
        self::iniciarSesion();

        $_SESSION['terminos_aceptados'] = true;
        $_SESSION['fecha_aceptacion_terminos'] = date('Y-m-d H:i:s');

        $expiracion = time() + (86400 * self::DIAS_COOKIE_TERMINOS);
        self::guardarCookieTerminos(self::VALOR_COOKIE_TERMINOS, $expiracion);
    }

    public static function revocarTerminos(): void
    {
        self::iniciarSesion();

        unset($_SESSION['terminos_aceptados']);
        unset($_SESSION['fecha_aceptacion_terminos']);

        self::guardarCookieTerminos('', time() - 3600);
    }

    public static function obtenerTokenCsrf(): ?string
    {
        if (!self::iniciarSesion()) {
            return null;
        }

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function validarTokenCsrf(mixed $tokenRecibido): bool
    {
        if (!is_string($tokenRecibido)) {
            return false;
        }

        $tokenEsperado = self::obtenerTokenCsrf();
        if ($tokenEsperado === null) {
            return false;
        }

        return hash_equals($tokenEsperado, $tokenRecibido);
    }

    private static function guardarCookieTerminos(string $valor, int $expiracion): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        setcookie(self::COOKIE_TERMINOS, $valor, [
            'expires' => $expiracion,
            'path' => Entorno::baseUrl() . '/',
            'secure' => self::esHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function esHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
