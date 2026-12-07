<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

/**
 * Contrato mínimo común para repositorios con consulta por identificador.
 */
interface RepositorioInterface
{
    public function buscarPorId(int $id): ?object;
}
