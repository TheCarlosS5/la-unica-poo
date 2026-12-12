<?php
// Contrato de acceso a datos para clientes.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Cliente;

interface ClienteRepositorioInterface extends RepositorioInterface
{
    public function buscarPorId(int $id): ?Cliente;

    public function buscarParaBloqueo(int $id): ?array;

    public function listarTodosParaSelector(): array;

    public function buscarPaginado(Paginador $paginador, string $termino, int $pagina): array;

    public function insertar(int $idCliente, string $nombre): void;

    public function actualizarNombre(int $idCliente, string $nombre): bool;

    public function contarFacturas(int $idCliente): int;

    public function eliminar(int $idCliente): bool;
}
