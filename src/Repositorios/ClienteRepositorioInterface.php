<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Cliente;

/**
 * Contrato de persistencia para el agregado Cliente.
 */
interface ClienteRepositorioInterface extends RepositorioInterface
{
    public function buscarPorId(int $id): ?Cliente;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaBloqueo(int $id): ?array;

    /**
     * @return Cliente[]
     */
    public function listarTodosParaSelector(): array;

    /**
     * @return array{filas: Cliente[], total: int, pagina: int, paginas: int}
     */
    public function buscarPaginado(Paginador $paginador, string $termino, int $pagina): array;

    public function insertar(int $idCliente, string $nombre): void;

    public function actualizarNombre(int $idCliente, string $nombre): bool;

    public function contarFacturas(int $idCliente): int;

    public function eliminar(int $idCliente): bool;
}
