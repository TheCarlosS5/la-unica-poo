<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Entidades\RegistroAccion;

/**
 * Contrato segregado para el registro y consulta de auditoría en log_acciones.
 */
interface AuditoriaRepositorioInterface
{
    public function registrar(string $modulo, string $accion, string $descripcion, bool $enTransaccion = false): void;

    /**
     * @return RegistroAccion[]
     */
    public function consultar(string $desde, string $hasta, string $modulo = ''): array;
}
