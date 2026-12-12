<?php
// Contrato de acceso a datos para facturas y detalles de factura.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Factura;

interface FacturaRepositorioInterface extends RepositorioInterface
{
    public function buscarPorId(int $id): ?Factura;

    public function buscarResumenCancelacion(int $idFactura): ?array;

    public function buscarParaBloqueo(int $idFactura): ?array;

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

    public function obtenerDetalles(int $idFactura): array;

    public function calcularTotalEnBD(int $idFactura): ?string;

    public function marcarComoCancelada(int $idFactura): bool;
}
