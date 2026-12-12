<?php
// Clase base con utilidades SQL preparadas para todos los repositorios.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\ConexionBD;
use LaUnica\Core\Validador;
use mysqli_stmt;
use Throwable;

abstract class RepositorioBase
{
    protected ConexionBD $bd;

    public function __construct(ConexionBD $bd)
    {
        $this->bd = $bd;
    }

    protected function consultarUno(string $sql, string $tipos = '', array $parametros = []): ?array
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            $fila = $sentencia->get_result()->fetch_assoc();
            if ($fila === null) {
                return null;
            }

            return $fila;
        } finally {
            $sentencia->close();
        }
    }

    protected function consultarTodos(string $sql, string $tipos = '', array $parametros = []): array
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            $resultado = $sentencia->get_result();
            if ($resultado === false) {
                return [];
            }

            return $resultado->fetch_all(MYSQLI_ASSOC);
        } finally {
            $sentencia->close();
        }
    }

    protected function ejecutarEscritura(string $sql, string $tipos = '', array $parametros = []): int
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            return (int)$sentencia->affected_rows;
        } finally {
            $sentencia->close();
        }
    }

    protected function ejecutarInsercion(string $sql, string $tipos = '', array $parametros = []): int
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            return $this->bd->ultimoIdInsertado();
        } finally {
            $sentencia->close();
        }
    }

    protected static function extraerIdValido(string $termino): ?int
    {
        return Validador::id(trim($termino));
    }

    private function prepararYEjecutar(string $sql, string $tipos = '', array $parametros = []): mysqli_stmt
    {
        $sentencia = $this->bd->preparar($sql);

        try {
            if ($tipos !== '') {
                $sentencia->bind_param($tipos, ...$parametros);
            }

            $sentencia->execute();

            return $sentencia;
        } catch (Throwable $e) {
            $sentencia->close();
            throw $e;
        }
    }
}
