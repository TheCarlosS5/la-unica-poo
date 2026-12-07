<?php
declare(strict_types=1);

namespace LaUnica\Servicios;

use InvalidArgumentException;
use LaUnica\Core\Entorno;
use LaUnica\Core\Validador;
use LaUnica\Entidades\RegistroAccion;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use RuntimeException;

/**
 * Consulta del historial de acciones (SQL mediante interfaz) y del log técnico de errores (sin SQL).
 */
final class HistorialServicio
{
    /** @var array<int, string> */
    public const MODULOS_VALIDOS = ['Clientes', 'Productos', 'Facturas'];

    public function __construct(private ?AuditoriaRepositorioInterface $auditoria = null)
    {
    }

    /**
     * Consulta acciones auditadas validando fechas y módulo permitido.
     *
     * @return RegistroAccion[]
     */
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

    /**
     * Lee errores técnicos desde archivo JSON sin requerir conexión a MySQL (más recientes primero).
     *
     * @return array<int, array<string, mixed>>
     */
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
