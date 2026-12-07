<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Producto;

/**
 * Contrato de persistencia para el agregado Producto.
 */
interface ProductoRepositorioInterface extends RepositorioInterface
{
    public function buscarPorId(int $id): ?Producto;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaBloqueo(int $id): ?array;

    /**
     * @return Producto[]
     */
    public function listarDisponiblesParaVenta(): array;

    /**
     * @return array{filas: Producto[], total: int, pagina: int, paginas: int}
     */
    public function buscarPaginado(Paginador $paginador, string $termino, int $pagina): array;

    public function insertar(string $nombre, string $unidad, int $stock, string $precio): int;

    public function actualizar(int $id, string $nombre, string $unidad, int $stock, string $precio): bool;

    public function descontarStock(int $idProducto, int $cantidad): bool;

    public function reponerStock(int $idProducto, int $cantidad): bool;

    public function contarDetalles(int $idProducto): int;

    public function eliminar(int $idProducto): bool;
}
