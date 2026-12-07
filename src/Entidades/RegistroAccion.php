<?php
declare(strict_types=1);

namespace LaUnica\Entidades;

/**
 * Representa un registro de auditoría en la tabla log_acciones.
 */
final class RegistroAccion
{
    private ?int $idLog;
    private string $fecha;
    private string $modulo;
    private string $accion;
    private string $descripcion;

    public function __construct(
        ?int $idLog,
        string $fecha,
        string $modulo,
        string $accion,
        string $descripcion
    ) {
        $this->idLog = $idLog;
        $this->fecha = $fecha;
        $this->modulo = $modulo;
        $this->accion = $accion;
        $this->descripcion = $descripcion;
    }

    public function id(): ?int
    {
        return $this->idLog;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function modulo(): string
    {
        return $this->modulo;
    }

    public function accion(): string
    {
        return $this->accion;
    }

    public function descripcion(): string
    {
        return $this->descripcion;
    }

    /**
     * @param array<string, mixed> $fila
     */
    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_log']) ? (int)$fila['id_log'] : null,
            (string)$fila['fecha'],
            (string)$fila['modulo'],
            (string)$fila['accion'],
            (string)$fila['descripcion']
        );
    }

    /**
     * @return array{id_log: ?int, fecha: string, modulo: string, accion: string, descripcion: string}
     */
    public function aArreglo(): array
    {
        return [
            'id_log' => $this->idLog,
            'fecha' => $this->fecha,
            'modulo' => $this->modulo,
            'accion' => $this->accion,
            'descripcion' => $this->descripcion,
        ];
    }
}
