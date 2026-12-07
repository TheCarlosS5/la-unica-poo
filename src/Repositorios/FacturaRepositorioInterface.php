<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;

/**
 * Contrato de persistencia para el agregado Factura y sus detalles históricos.
 */
interface FacturaRepositorioInterface extends RepositorioInterface
{
    public function buscarPorId(int $id): ?Factura;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarResumenCancelacion(int $idFactura): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaBloqueo(int $idFactura): ?array;

    /**
     * @return array{filas: array<int, array<string, mixed>>, total: int, pagina: int, paginas: int}
     */
    public function buscarPaginado(Paginador $paginador, string $termino, string $fecha, int $pagina): array;

    public function insertarFactura(int $idCliente, string $nombreCliente): int;

    public function insertarDetalle(
        int $idFactura,
        int $idProducto,
        string $nombre,
        string $unidad,
        string $precio,
        int $cantidad
    ): void;

    /**
     * @return DetalleFactura[]
     */
    public function obtenerDetalles(int $idFactura): array;

    public function calcularTotalEnBD(int $idFactura): ?string;

    public function marcarComoCancelada(int $idFactura): bool;
}
