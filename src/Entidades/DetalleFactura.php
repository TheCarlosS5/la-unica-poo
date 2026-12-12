<?php
// Entidad DetalleFactura que guarda cada producto vendido dentro de una factura.

declare(strict_types=1);

namespace LaUnica\Entidades;

final class DetalleFactura
{
    private ?int $idDetalle;
    private ?int $idFactura;
    private int $idProducto;
    private string $nombreProducto;
    private string $unidadMedida;
    private string $precioUnitario;
    private int $cantidad;

    public function __construct(
        ?int $idDetalle,
        ?int $idFactura,
        int $idProducto,
        string $nombreProducto,
        string $unidadMedida,
        string $precioUnitario,
        int $cantidad
    ) {
        $this->idDetalle = $idDetalle;
        $this->idFactura = $idFactura;
        $this->idProducto = $idProducto;
        $this->nombreProducto = $nombreProducto;
        $this->unidadMedida = $unidadMedida;
        $this->precioUnitario = $precioUnitario;
        $this->cantidad = $cantidad;
    }

    public function id(): ?int
    {
        return $this->idDetalle;
    }

    public function idFactura(): ?int
    {
        return $this->idFactura;
    }

    public function idProducto(): int
    {
        return $this->idProducto;
    }

    public function nombreProducto(): string
    {
        return $this->nombreProducto;
    }

    public function unidadMedida(): string
    {
        return $this->unidadMedida;
    }

    public function precioUnitario(): string
    {
        return $this->precioUnitario;
    }

    public function cantidad(): int
    {
        return $this->cantidad;
    }

    public function calcularSubtotal(): float
    {
        return round((float)$this->precioUnitario * $this->cantidad, 2);
    }

    public static function desdeFila(array $fila): self
    {
        $idDetalle = isset($fila['id_detalle_factura']) ? (int)$fila['id_detalle_factura'] : null;
        $idFactura = isset($fila['id_factura']) ? (int)$fila['id_factura'] : null;
        $nombre = (string)($fila['nombre_producto'] ?? $fila['producto'] ?? '');

        return new self(
            $idDetalle,
            $idFactura,
            (int)$fila['id_producto'],
            $nombre,
            (string)$fila['unidad_medida'],
            (string)$fila['precio_unitario'],
            (int)$fila['cantidad']
        );
    }

    public function aArreglo(): array
    {
        return [
            'id_detalle_factura' => $this->idDetalle,
            'id_factura' => $this->idFactura,
            'id_producto' => $this->idProducto,
            'nombre_producto' => $this->nombreProducto,
            'unidad_medida' => $this->unidadMedida,
            'precio_unitario' => $this->precioUnitario,
            'cantidad' => $this->cantidad,
            'subtotal' => $this->calcularSubtotal(),
        ];
    }
}
