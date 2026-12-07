<?php
declare(strict_types=1);

namespace LaUnica\Entidades;

use DateTimeImmutable;
use DateTimeZone;
use LaUnica\Core\Formateador;

/**
 * Representa una factura de venta junto con la copia histórica del cliente y sus líneas.
 */
final class Factura
{
    public const ESTADO_PAGADO = 'Pagado';
    public const ESTADO_CANCELADO = 'Cancelado';

    private ?int $idFactura;
    private int $idCliente;
    private string $nombreCliente;
    private string $estado;
    private ?string $fechaFactura;

    /** @var DetalleFactura[] */
    private array $detalles;

    /**
     * @param DetalleFactura[] $detalles
     */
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

    /**
     * @return DetalleFactura[]
     */
    public function detalles(): array
    {
        return $this->detalles;
    }

    public function estaPagada(): bool
    {
        return $this->estado === self::ESTADO_PAGADO;
    }

    /**
     * Regla de dominio: solo se cancela una factura Pagado del mismo día en America/Bogota.
     */
    public function esCancelableHoy(): bool
    {
        if (!$this->estaPagada() || $this->fechaFactura === null) {
            return false;
        }

        if (class_exists(Formateador::class)) {
            return Formateador::esFechaDeHoy($this->fechaFactura);
        }

        $hoyBogota = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');

        return substr($this->fechaFactura, 0, 10) === $hoyBogota;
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

    /**
     * @param array<string, mixed> $fila
     * @param DetalleFactura[] $detalles
     */
    public static function desdeFila(array $fila, array $detalles = []): self
    {
        $nombreCliente = (string)($fila['nombre_cliente'] ?? $fila['cliente'] ?? '');

        return new self(
            isset($fila['id_factura']) ? (int)$fila['id_factura'] : null,
            (int)$fila['id_cliente'],
            $nombreCliente,
            (string)$fila['estado_factura'],
            isset($fila['fecha_factura']) ? (string)$fila['fecha_factura'] : null,
            $detalles
        );
    }

    /**
     * @return array{id_factura: ?int, id_cliente: int, nombre_cliente: string, estado_factura: string, fecha_factura: ?string, total_factura: float, detalles: array<int, array<string, mixed>>}
     */
    public function aArreglo(): array
    {
        return [
            'id_factura' => $this->idFactura,
            'id_cliente' => $this->idCliente,
            'nombre_cliente' => $this->nombreCliente,
            'estado_factura' => $this->estado,
            'fecha_factura' => $this->fechaFactura,
            'total_factura' => $this->calcularTotal(),
            'detalles' => array_map(
                static fn (DetalleFactura $detalle): array => $detalle->aArreglo(),
                $this->detalles
            ),
        ];
    }
}
