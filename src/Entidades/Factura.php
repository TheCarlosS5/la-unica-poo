<?php
// Entidad Factura con sus líneas de detalle, cálculo de totales y regla de cancelación.

declare(strict_types=1);

namespace LaUnica\Entidades;

use LaUnica\Core\Formateador;

final class Factura
{
    public const ESTADO_PAGADO = 'Pagado';
    public const ESTADO_CANCELADO = 'Cancelado';

    private ?int $idFactura;
    private int $idCliente;
    private string $nombreCliente;
    private string $estado;
    private ?string $fechaFactura;
    private array $detalles;

    public function __construct(
        ?int $idFactura,
        int $idCliente,
        string $nombreCliente,
        string $estado = self::ESTADO_PAGADO,
        ?string $fechaFactura = null,
        array $detalles = []
    ) {
        $this->idFactura = $idFactura;
        $this->idCliente = $idCliente;
        $this->nombreCliente = $nombreCliente;
        $this->estado = $estado;
        $this->fechaFactura = $fechaFactura;
        $this->detalles = [];

        foreach ($detalles as $detalle) {
            $this->agregarDetalle($detalle);
        }
    }

    public function id(): ?int
    {
        return $this->idFactura;
    }

    public function idCliente(): int
    {
        return $this->idCliente;
    }

    public function nombreCliente(): string
    {
        return $this->nombreCliente;
    }

    public function estado(): string
    {
        return $this->estado;
    }

    public function fechaFactura(): ?string
    {
        return $this->fechaFactura;
    }

    public function agregarDetalle(DetalleFactura $detalle): void
    {
        $this->detalles[] = $detalle;
    }

    public function detalles(): array
    {
        return $this->detalles;
    }

    public function estaPagada(): bool
    {
        return $this->estado === self::ESTADO_PAGADO;
    }

    public function esCancelableHoy(): bool
    {
        if (!$this->estaPagada() || $this->fechaFactura === null) {
            return false;
        }

        return Formateador::esFechaDeHoy($this->fechaFactura);
    }

    public function calcularTotal(): float
    {
        $total = 0.0;
        foreach ($this->detalles as $detalle) {
            $total += $detalle->calcularSubtotal();
        }

        return round($total, 2);
    }

    public function cantidadUnidades(): int
    {
        $unidades = 0;
        foreach ($this->detalles as $detalle) {
            $unidades += $detalle->cantidad();
        }

        return $unidades;
    }

    public static function desdeFila(array $fila, array $detalles = []): self
    {
        $idFactura = isset($fila['id_factura']) ? (int)$fila['id_factura'] : null;
        $nombreCliente = (string)($fila['nombre_cliente'] ?? $fila['cliente'] ?? '');
        $fecha = isset($fila['fecha_factura']) ? (string)$fila['fecha_factura'] : null;

        return new self(
            $idFactura,
            (int)$fila['id_cliente'],
            $nombreCliente,
            (string)$fila['estado_factura'],
            $fecha,
            $detalles
        );
    }

    public function aArreglo(): array
    {
        $detallesArreglo = [];
        foreach ($this->detalles as $detalle) {
            $detallesArreglo[] = $detalle->aArreglo();
        }

        return [
            'id_factura' => $this->idFactura,
            'id_cliente' => $this->idCliente,
            'nombre_cliente' => $this->nombreCliente,
            'estado_factura' => $this->estado,
            'fecha_factura' => $this->fechaFactura,
            'total_factura' => $this->calcularTotal(),
            'detalles' => $detallesArreglo,
        ];
    }
}
