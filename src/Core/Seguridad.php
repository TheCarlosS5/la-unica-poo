<?php
declare(strict_types=1);

namespace LaUnica\Core;

/**
 * Encabezados HTTP de seguridad, gestión de sesiones, aceptación de términos y tokens CSRF.
 */
final class Seguridad
{
    public const COOKIE_TERMINOS = 'la_unica_terminos';
    public const VALOR_COOKIE_TERMINOS = 'aceptados';
    public const DIAS_COOKIE_TERMINOS = 30;

    private const CSP = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; media-src 'self'; object-src 'self'; frame-src 'self'; "
        . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'";

    /**
     * Envía encabezados defensivos en peticiones web cuando aún no se han emitido cabeceras.
     */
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

    /**
     * Inicia la sesión PHP con parámetros endurecidos si aún no está activa.
     */
    public static function iniciarSesion(): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            session_name('la_unica_' . substr(hash('sha256', dirname(__DIR__, 2)), 0, 12));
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

    /**
     * Indica si los términos fueron aceptados en la sesión o recordados en la cookie local.
     */
    public static function terminosAceptados(): bool
    {
        self::iniciarSesion();

        return !empty($_SESSION['terminos_aceptados'])
            || ($_COOKIE[self::COOKIE_TERMINOS] ?? null) === self::VALOR_COOKIE_TERMINOS;
    }

    /**
     * Redirige al portal de términos si aún no han sido aceptados.
     */
    public static function exigirAceptacionTerminos(): void
    {
        if (!self::terminosAceptados()) {
            header('Location: ' . Entorno::baseUrl() . '/terminos.php', true, 303);
            exit;
        }

        $_SESSION['terminos_aceptados'] = true;
    }

    /**
     * Registra la aceptación de términos en la sesión y en cookie persistente por 30 días.
     */
    public static function aceptarTerminos(): void
    {
        Entorno::inicializar();
        self::iniciarSesion();

        $_SESSION['terminos_aceptados'] = true;
        $_SESSION['fecha_aceptacion_terminos'] = date('Y-m-d H:i:s');

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie(self::COOKIE_TERMINOS, self::VALOR_COOKIE_TERMINOS, [
                'expires' => time() + (86400 * self::DIAS_COOKIE_TERMINOS),
                'path' => Entorno::baseUrl() . '/',
                'secure' => self::esHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Revoca la aceptación de términos en sesión y elimina la cookie persistente.
     */
    public static function revocarTerminos(): void
    {
        self::iniciarSesion();

        unset($_SESSION['terminos_aceptados'], $_SESSION['fecha_aceptacion_terminos']);

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie(self::COOKIE_TERMINOS, '', [
                'expires' => time() - 3600,
                'path' => Entorno::baseUrl() . '/',
                'secure' => self::esHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Recupera o genera el token CSRF criptográfico de 32 bytes para la sesión actual.
     */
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

    /**
     * Compara de forma constante el token recibido contra el almacenado en sesión.
     */
    public static function validarTokenCsrf(mixed $tokenRecibido): bool
    {
        $tokenEsperado = self::obtenerTokenCsrf();

        return is_string($tokenRecibido)
            && $tokenEsperado !== null
            && hash_equals($tokenEsperado, $tokenRecibido);
    }

    private static function esHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
