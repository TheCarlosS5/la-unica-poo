<?php
declare(strict_types=1);

namespace LaUnica\Core;

use mysqli;
use mysqli_stmt;

/**
 * Encapsula la conexión mysqli, transacciones y ejecución de procedimientos almacenados.
 */
final class ConexionBD
{
    private mysqli $mysqli;

    public function __construct(ConfiguracionBD $config)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->mysqli = new mysqli(
            $config->host(),
            $config->usuario(),
            $config->contrasena(),
            $config->baseDatos(),
            $config->puerto()
        );

        $this->mysqli->set_charset('utf8mb4');
        $this->mysqli->query("SET time_zone = '-05:00'");
    }

    public function obtenerMysqli(): mysqli
    {
        return $this->mysqli;
    }

    public function preparar(string $sql): mysqli_stmt
    {
        return $this->mysqli->prepare($sql);
    }

    public function iniciarTransaccion(): void
    {
        $this->mysqli->begin_transaction();
    }

    public function confirmar(): void
    {
        $this->mysqli->commit();
    }

    public function revertir(): void
    {
        $this->mysqli->rollback();
    }

    public function ultimoIdInsertado(): int
    {
        return (int)$this->mysqli->insert_id;
    }

    /**
     * Ejecuta un procedimiento almacenado con parámetros y drena resultados adicionales de MySQL.
     *
     * @param array<int, mixed> $parametros
     * @return array<int, array<string, mixed>>
     */
    public function llamarProcedimiento(string $llamada, string $tipos = '', array $parametros = []): array
    {
        $sentencia = $this->preparar($llamada);

        try {
            if ($tipos !== '') {
                $sentencia->bind_param($tipos, ...$parametros);
            }

            $sentencia->execute();
            $resultado = $sentencia->get_result();
            $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

            while ($sentencia->more_results() && $sentencia->next_result()) {
                // Descarta el estado final que MySQL envía después del CALL.
            }

            return $filas;
        } finally {
            $sentencia->close();
        }
    }
}
