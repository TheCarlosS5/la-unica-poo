<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\ManejadorErrores;
use LaUnica\Entidades\RegistroAccion;
use Throwable;

/**
 * Persistencia de auditoría en la tabla log_acciones.
 * Respeta el modo transaccional para que ventas y cancelaciones confirmen o reviertan junto a su log.
 */
final class AuditoriaRepositorio extends RepositorioBase implements AuditoriaRepositorioInterface
{
    private const LONGITUD_MAXIMA_DESCRIPCION = 255;

    public function registrar(string $modulo, string $accion, string $descripcion, bool $enTransaccion = false): void
    {
        try {
            $descripcionAcotada = mb_substr($descripcion, 0, self::LONGITUD_MAXIMA_DESCRIPCION, 'UTF-8');
            $this->ejecutarEscritura(
                'INSERT INTO log_acciones (modulo, accion, descripcion) VALUES (?, ?, ?)',
                'sss',
                [$modulo, $accion, $descripcionAcotada]
            );
        } catch (Throwable $e) {
            if ($enTransaccion) {
                throw $e;
            }

            if (class_exists(ManejadorErrores::class)) {
                ManejadorErrores::registrar('registrar_accion', $e);
                return;
            }

            error_log('registrar_accion: ' . $e->getMessage());
        }
    }

    /**
     * @return RegistroAccion[]
     */
    public function consultar(string $desde, string $hasta, string $modulo = ''): array
    {
        $filas = $this->consultarTodos(
            'SELECT id_log, fecha, modulo, accion, descripcion FROM log_acciones '
            . "WHERE fecha >= ? AND fecha < ? + INTERVAL 1 DAY AND (? = '' OR modulo = ?) "
            . 'ORDER BY fecha DESC, id_log DESC',
            'ssss',
            [$desde, $hasta, $modulo, $modulo]
        );

        return array_map(
            static fn (array $fila): RegistroAccion => RegistroAccion::desdeFila($fila),
            $filas
        );
    }
}
