<?php
// Repositorio SQL para guardar y consultar la auditoría en log_acciones.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\ManejadorErrores;
use LaUnica\Entidades\RegistroAccion;
use Throwable;

final class AuditoriaRepositorio extends RepositorioBase implements AuditoriaRepositorioInterface
{
    private const LONGITUD_MAXIMA_DESCRIPCION = 255;

    public function registrar(string $modulo, string $accion, string $descripcion, bool $enTransaccion = false): void
    {
        try {
            $textoCorto = mb_substr($descripcion, 0, self::LONGITUD_MAXIMA_DESCRIPCION, 'UTF-8');
            $this->ejecutarEscritura(
                'INSERT INTO log_acciones (modulo, accion, descripcion) VALUES (?, ?, ?)',
                'sss',
                [$modulo, $accion, $textoCorto]
            );
        } catch (Throwable $e) {
            if ($enTransaccion) {
                throw $e;
            }

            ManejadorErrores::registrar('registrar_accion', $e);
        }
    }

    public function consultar(string $desde, string $hasta, string $modulo = ''): array
    {
        $sql = 'SELECT id_log, fecha, modulo, accion, descripcion FROM log_acciones '
            . "WHERE fecha >= ? AND fecha < ? + INTERVAL 1 DAY AND (? = '' OR modulo = ?) "
            . 'ORDER BY fecha DESC, id_log DESC';

        $filas = $this->consultarTodos($sql, 'ssss', [$desde, $hasta, $modulo, $modulo]);
        $registros = [];

        foreach ($filas as $fila) {
            $registros[] = RegistroAccion::desdeFila($fila);
        }

        return $registros;
    }
}
