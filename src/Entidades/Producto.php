<?php
// Entidad Producto con sus reglas de inventario y eliminación.

declare(strict_types=1);

namespace LaUnica\Entidades;

use LaUnica\Core\Entorno;

final class Producto
{
    private ?int $idProducto;
    private string $nombre;
    private string $unidadMedida;
    private int $stock;
    private string $precioUnitario;
    private int $totalDetalles;

    public function __construct(
        ?int $idProducto,
        string $nombre,
        string $unidadMedida,
        int $stock,
        string $precioUnitario,
        int $totalDetalles = 0
    ) {
        $this->idProducto = $idProducto;
        $this->nombre = $nombre;
        $this->unidadMedida = $unidadMedida;
        $this->stock = $stock;
        $this->precioUnitario = $precioUnitario;
        $this->totalDetalles = $totalDetalles;
    }

    public function id(): ?int
    {
        return $this->idProducto;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function unidadMedida(): string
    {
        return $this->unidadMedida;
    }

    public function stock(): int
    {
        return $this->stock;
    }

    public function precioUnitario(): string
    {
        return $this->precioUnitario;
    }

    public function totalDetalles(): int
    {
        return $this->totalDetalles;
    }

    public function estaAgotado(): bool
    {
        return $this->stock <= 0;
    }

    public function tieneStockBajo(): bool
    {
        return $this->stock <= Entorno::STOCK_BAJO;
    }

    public function puedeEliminarse(): bool
    {
        return $this->totalDetalles === 0;
    }

    public static function desdeFila(array $fila): self
    {
        $id = null;
        if (isset($fila['id_producto'])) {
            $id = (int)$fila['id_producto'];
        }

        return new self(
            $id,
            (string)$fila['nombre'],
            (string)$fila['unidad_medida'],
            (int)$fila['stock'],
            (string)$fila['precio_unitario'],
            (int)($fila['total_detalles'] ?? 0)
        );
    }

    public function aArreglo(): array
    {
        return [
            'id_producto' => $this->idProducto,
            'nombre' => $this->nombre,
            'unidad_medida' => $this->unidadMedida,
            'stock' => $this->stock,
            'precio_unitario' => $this->precioUnitario,
            'total_detalles' => $this->totalDetalles,
        ];
    }
}
