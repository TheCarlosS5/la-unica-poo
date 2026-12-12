<?php
// Entidad Cliente con sus datos y regla de eliminación.

declare(strict_types=1);

namespace LaUnica\Entidades;

final class Cliente
{
    private int $idCliente;
    private string $nombre;
    private ?string $fechaRegistro;
    private int $totalFacturas;

    public function __construct(
        int $idCliente,
        string $nombre,
        ?string $fechaRegistro = null,
        int $totalFacturas = 0
    ) {
        $this->idCliente = $idCliente;
        $this->nombre = $nombre;
        $this->fechaRegistro = $fechaRegistro;
        $this->totalFacturas = $totalFacturas;
    }

    public function id(): int
    {
        return $this->idCliente;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function fechaRegistro(): ?string
    {
        return $this->fechaRegistro;
    }

    public function totalFacturas(): int
    {
        return $this->totalFacturas;
    }

    public function puedeEliminarse(): bool
    {
        return $this->totalFacturas === 0;
    }

    public static function desdeFila(array $fila): self
    {
        $fecha = null;
        if (isset($fila['fecha_registro'])) {
            $fecha = (string)$fila['fecha_registro'];
        }

        return new self(
            (int)$fila['id_cliente'],
            (string)$fila['nombre'],
            $fecha,
            (int)($fila['total_facturas'] ?? 0)
        );
    }

    public function aArreglo(): array
    {
        return [
            'id_cliente' => $this->idCliente,
            'nombre' => $this->nombre,
            'fecha_registro' => $this->fechaRegistro,
            'total_facturas' => $this->totalFacturas,
        ];
    }
}
