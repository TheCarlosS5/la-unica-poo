<?php
declare(strict_types=1);

namespace LaUnica\Entidades;

/**
 * Representa un cliente registrado en el sistema La Única.
 * Encapsula su documento único, nombre comercial, fecha de registro y conteo de facturas.
 */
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

    /**
     * Regla de dominio: un cliente solo puede eliminarse si no tiene facturas asociadas.
     */
    public function puedeEliminarse(): bool
    {
        return $this->totalFacturas === 0;
    }

    /**
     * Reconstruye la entidad desde una fila asociativa devuelta por MySQL.
     *
     * @param array<string, mixed> $fila
     */
    public static function desdeFila(array $fila): self
    {
        return new self(
            (int)$fila['id_cliente'],
            (string)$fila['nombre'],
            isset($fila['fecha_registro']) ? (string)$fila['fecha_registro'] : null,
            (int)($fila['total_facturas'] ?? 0)
        );
    }

    /**
     * @return array{id_cliente: int, nombre: string, fecha_registro: ?string, total_facturas: int}
     */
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
