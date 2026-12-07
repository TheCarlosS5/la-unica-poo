<?php

declare(strict_types=1);

namespace LaUnica\Core;

/**
 * Clase base abstracta para los controladores HTTP de la aplicación.
 * Centraliza la verificación de método POST, validación CSRF, redirecciones PRG y mensajes flash.
 */
abstract class ControladorBase
{
    public function esPost(): bool
    {
        return (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
    }

    public function exigirPost(): void
    {
        if (!$this->esPost()) {
            header('Allow: POST');
            http_response_code(405);
            exit('Método no permitido.');
        }
    }

    public function exigirCsrf(mixed $token): void
    {
        $valido = false;
        if (class_exists(Seguridad::class)) {
            $valido = Seguridad::validarTokenCsrf($token);
        } elseif (function_exists('validarTokenCsrf')) {
            $valido = validarTokenCsrf($token);
        }

        if (!$valido) {
            http_response_code(403);
            exit('No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.');
        }
    }

    public function redirigir(string $destino, int $codigo = 303): never
    {
        header('Location: ' . $destino, true, $codigo);
        exit;
    }

    public function guardarFlash(string $clave, mixed $valor): void
    {
        if ($this->asegurarSesion()) {
            $_SESSION[$clave] = $valor;
        }
    }

    public function tomarFlash(string $clave): mixed
    {
        if (!$this->asegurarSesion() || !array_key_exists($clave, $_SESSION)) {
            return null;
        }

        $valor = $_SESSION[$clave];
        unset($_SESSION[$clave]);
        return $valor;
    }

    private function asegurarSesion(): bool
    {
        if (class_exists(Seguridad::class)) {
            return Seguridad::iniciarSesion();
        }
        if (function_exists('sesionDisponible')) {
            return (bool)sesionDisponible();
        }

        return session_status() === PHP_SESSION_ACTIVE;
    }
}
