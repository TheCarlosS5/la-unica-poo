<?php
// Contrato para registrar y consultar acciones en log_acciones.

declare(strict_types=1);

namespace LaUnica\Repositorios;

interface AuditoriaRepositorioInterface
{
    public function registrar(string $modulo, string $accion, string $descripcion, bool $enTransaccion = false): void;

    public function consultar(string $desde, string $hasta, string $modulo = ''): array;
}
