<?php
// Clase base para validar peticiones POST, CSRF, redirecciones y mensajes flash.

declare(strict_types=1);

namespace LaUnica\Core;

abstract class ControladorBase
{
    public function esPost(): bool
    {
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        return $metodo === 'POST';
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
        if (!Seguridad::validarTokenCsrf($token)) {
            http_response_code(403);
            exit('No se pudo validar la solicitud. Actualiza la página e inténtalo de nuevo.');
        }
    }

    public function redirigir(string $destino, int $codigo = 303): void
    {
        header('Location: ' . $destino, true, $codigo);
        exit;
    }

    public function guardarFlash(string $clave, mixed $valor): void
    {
        if (Seguridad::iniciarSesion()) {
            $_SESSION[$clave] = $valor;
        }
    }

    public function tomarFlash(string $clave): mixed
    {
        if (!Seguridad::iniciarSesion() || !isset($_SESSION[$clave])) {
            return null;
        }

        $valor = $_SESSION[$clave];
        unset($_SESSION[$clave]);

        return $valor;
    }
}
