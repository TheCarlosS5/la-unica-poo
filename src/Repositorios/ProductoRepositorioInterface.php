<?php
// Contrato de acceso a datos para productos e inventario.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Producto;

interface ProductoRepositorioInterface extends RepositorioInterface
{
    public function buscarPorId(int $id): ?Producto;

    public function buscarParaBloqueo(int $id): ?array;

    public function listarDisponiblesParaVenta(): array;

    public function buscarPaginado(Paginador $paginador, string $termino, int $pagina): array;

    public function insertar(string $nombre, string $unidad, int $stock, string $precio): int;

    public function actualizar(int $id, string $nombre, string $unidad, int $stock, string $precio): bool;

    public function descontarStock(int $idProducto, int $cantidad): bool;

    public function reponerStock(int $idProducto, int $cantidad): bool;

    public function contarDetalles(int $idProducto): int;

    public function eliminar(int $idProducto): bool;
}
