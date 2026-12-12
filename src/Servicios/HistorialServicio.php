<?php
// Consulta del historial de acciones y del archivo local de errores.

declare(strict_types=1);

namespace LaUnica\Servicios;

use InvalidArgumentException;
use LaUnica\Core\Entorno;
use LaUnica\Core\Validador;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use RuntimeException;

final class HistorialServicio
{
    public const MODULOS_VALIDOS = ['Clientes', 'Productos', 'Facturas'];

    private ?AuditoriaRepositorioInterface $auditoria;

    public function __construct(?AuditoriaRepositorioInterface $auditoria = null)
    {
        $this->auditoria = $auditoria;
    }

    public function consultarAcciones(string $desde, string $hasta, string $modulo = ''): array
    {
        $this->validarRangoFechas($desde, $hasta);

        if ($modulo !== '' && !in_array($modulo, self::MODULOS_VALIDOS, true)) {
            throw new InvalidArgumentException('El módulo seleccionado no es válido.');
        }

        if ($this->auditoria === null) {
            throw new RuntimeException('El repositorio de auditoría no está disponible sin conexión a la base de datos.');
        }

        return $this->auditoria->consultar($desde, $hasta, $modulo);
    }

    public function consultarErroresArchivo(string $desde, string $hasta, ?string $rutaLog = null): array
    {
        $this->validarRangoFechas($desde, $hasta);

        $archivo = $rutaLog ?? Entorno::RUTA_LOG_ERRORES;
        if (!is_file($archivo)) {
            return [];
        }

        $lineas = @file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return [];
        }

        $errores = [];
        foreach ($lineas as $linea) {
            $registro = json_decode($linea, true);
            if (!is_array($registro) || !isset($registro['fecha']) || !is_string($registro['fecha'])) {
                continue;
            }

            $dia = substr($registro['fecha'], 0, 10);
            if ($dia >= $desde && $dia <= $hasta) {
                $errores[] = $registro;
            }
        }

        return array_reverse($errores);
    }

    private function validarRangoFechas(string $desde, string $hasta): void
    {
        if (!Validador::fecha($desde) || !Validador::fecha($hasta)) {
            throw new InvalidArgumentException('Ingresa fechas válidas.');
        }

        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha "desde" no puede ser posterior a la fecha "hasta".');
        }
    }
}
