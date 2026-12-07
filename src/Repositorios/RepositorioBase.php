<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\ConexionBD;
use mysqli_stmt;

/**
 * Base común para repositorios SQL con consultas preparadas y cierre seguro de sentencias.
 */
abstract class RepositorioBase
{
    public function __construct(protected ConexionBD $bd)
    {
    }

    /**
     * Ejecuta una consulta y devuelve una única fila asociativa o null.
     *
     * @param array<int, mixed> $parametros
     * @return array<string, mixed>|null
     */
    protected function consultarUno(string $sql, string $tipos = '', array $parametros = []): ?array
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            $fila = $sentencia->get_result()->fetch_assoc();

            return $fila !== null ? $fila : null;
        } finally {
            $sentencia->close();
        }
    }

    /**
     * Ejecuta una consulta y devuelve todas las filas asociativas.
     *
     * @param array<int, mixed> $parametros
     * @return array<int, array<string, mixed>>
     */
    protected function consultarTodos(string $sql, string $tipos = '', array $parametros = []): array
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            $resultado = $sentencia->get_result();

            return $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
        } finally {
            $sentencia->close();
        }
    }

    /**
     * Ejecuta INSERT, UPDATE o DELETE y devuelve el número de filas afectadas.
     *
     * @param array<int, mixed> $parametros
     */
    protected function ejecutarEscritura(string $sql, string $tipos = '', array $parametros = []): int
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            return (int)$sentencia->affected_rows;
        } finally {
            $sentencia->close();
        }
    }

    /**
     * Ejecuta un INSERT con clave autoincremental y devuelve el ID generado.
     *
     * @param array<int, mixed> $parametros
     */
    protected function ejecutarInsercion(string $sql, string $tipos = '', array $parametros = []): int
    {
        $sentencia = $this->prepararYEjecutar($sql, $tipos, $parametros);

        try {
            return $this->bd->ultimoIdInsertado();
        } finally {
            $sentencia->close();
        }
    }

    /**
     * Valida si un término textual representa un entero positivo dentro del rango INT de MySQL.
     */
    protected static function extraerIdValido(string $termino): ?int
    {
        $numero = filter_var(
            trim($termino),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
        );

        return $numero === false ? null : $numero;
    }

    /**
     * @param array<int, mixed> $parametros
     */
    private function prepararYEjecutar(string $sql, string $tipos = '', array $parametros = []): mysqli_stmt
    {
        $sentencia = $this->bd->preparar($sql);

        try {
            if ($tipos !== '') {
                $sentencia->bind_param($tipos, ...$parametros);
            }

            $sentencia->execute();

            return $sentencia;
        } catch (\Throwable $e) {
            $sentencia->close();
            throw $e;
        }
    }
}
