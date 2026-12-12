<?php
// Contrato mínimo común para repositorios que buscan por ID.

declare(strict_types=1);

namespace LaUnica\Repositorios;

interface RepositorioInterface
{
    public function buscarPorId(int $id): ?object;
}
