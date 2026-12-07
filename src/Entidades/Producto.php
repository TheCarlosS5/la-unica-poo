<?php
declare(strict_types=1);

namespace LaUnica\Entidades;

use LaUnica\Core\Entorno;

/**
 * Representa un producto del catálogo comercial y su inventario vigente.
 */
final class Producto
{
    private const STOCK_BAJO_DEFECTO = 5;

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

    /**
     * Indica si el stock está en umbral bajo (1..STOCK_BAJO) o agotado (<= STOCK_BAJO).
     */
    public function tieneStockBajo(): bool
    {
        $umbral = class_exists(Entorno::class) ? Entorno::STOCK_BAJO : self::STOCK_BAJO_DEFECTO;

        return $this->stock <= $umbral;
    }

    /**
     * Regla de dominio: un producto solo se elimina si no aparece en detalle_facturas.
     */
    public function puedeEliminarse(): bool
    {
        return $this->totalDetalles === 0;
    }

    /**
     * @param array<string, mixed> $fila
     */
    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_producto']) ? (int)$fila['id_producto'] : null,
            (string)$fila['nombre'],
            (string)$fila['unidad_medida'],
            (int)$fila['stock'],
            (string)$fila['precio_unitario'],
            (int)($fila['total_detalles'] ?? 0)
        );
    }

    /**
     * @return array{id_producto: ?int, nombre: string, unidad_medida: string, stock: int, precio_unitario: string, total_detalles: int}
     */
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
