<?php
// Repositorio SQL para facturas y sus líneas de detalle.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;

final class FacturaRepositorio extends RepositorioBase implements FacturaRepositorioInterface
{
    public function buscarPorId(int $id): ?Factura
    {
        $sql = 'SELECT id_factura, id_cliente, nombre_cliente, estado_factura, fecha_factura '
            . 'FROM facturas WHERE id_factura = ?';

        $fila = $this->consultarUno($sql, 'i', [$id]);
        if ($fila === null) {
            return null;
        }

        $detalles = $this->obtenerDetalles($id);

        return Factura::desdeFila($fila, $detalles);
    }

    public function buscarResumenCancelacion(int $idFactura): ?array
    {
        $sql = 'SELECT f.nombre_cliente, f.fecha_factura, f.estado_factura, '
            . 'COUNT(d.id_detalle_factura) AS lineas, '
            . 'COALESCE(SUM(d.cantidad), 0) AS unidades, '
            . 'COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS total '
            . 'FROM facturas f '
            . 'LEFT JOIN detalle_facturas d ON d.id_factura = f.id_factura '
            . 'WHERE f.id_factura = ? '
            . 'GROUP BY f.id_factura, f.nombre_cliente, f.fecha_factura, f.estado_factura';

        return $this->consultarUno($sql, 'i', [$idFactura]);
    }

    public function buscarParaBloqueo(int $idFactura): ?array
    {
        $sql = 'SELECT id_factura, nombre_cliente, estado_factura, fecha_factura '
            . 'FROM facturas WHERE id_factura = ? FOR UPDATE';

        return $this->consultarUno($sql, 'i', [$idFactura]);
    }

    public function buscarPaginado(Paginador $paginador, string $termino, string $fecha, int $pagina): array
    {
        $condiciones = [];
        $tipos = '';
        $parametros = [];

        $terminoLimpio = trim($termino);
        $fechaLimpia = trim($fecha);
        $idBusqueda = self::extraerIdValido($terminoLimpio);

        if ($terminoLimpio !== '') {
            if ($idBusqueda !== null) {
                $condiciones[] = '(f.id_factura = ? OR f.id_cliente = ? OR f.nombre_cliente LIKE ?)';
                $tipos .= 'iis';
                $parametros[] = $idBusqueda;
                $parametros[] = $idBusqueda;
                $parametros[] = '%' . $terminoLimpio . '%';
            } else {
                $condiciones[] = 'f.nombre_cliente LIKE ?';
                $tipos .= 's';
                $parametros[] = '%' . $terminoLimpio . '%';
            }
        }

        if ($fechaLimpia !== '') {
            $condiciones[] = 'f.fecha_factura >= ? AND f.fecha_factura < DATE_ADD(?, INTERVAL 1 DAY)';
            $tipos .= 'ss';
            $inicioFecha = $fechaLimpia . ' 00:00:00';
            $parametros[] = $inicioFecha;
            $parametros[] = $inicioFecha;
        }

        $sql = 'SELECT f.id_factura, f.id_cliente, f.nombre_cliente AS cliente, f.estado_factura, f.fecha_factura, '
            . 'COUNT(d.id_detalle_factura) AS cantidad_lineas, '
            . 'COALESCE(SUM(d.cantidad * d.precio_unitario), 0.00) AS total_factura '
            . 'FROM facturas f '
            . 'LEFT JOIN detalle_facturas d ON d.id_factura = f.id_factura';

        if (count($condiciones) > 0) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }

        $sql .= ' GROUP BY f.id_factura, f.id_cliente, f.nombre_cliente, f.estado_factura, f.fecha_factura '
            . 'ORDER BY f.fecha_factura DESC, f.id_factura DESC';

        return $paginador->consultarPagina($sql, $tipos, $parametros, $pagina);
    }

    public function insertarFactura(int $idCliente, string $nombreCliente): int
    {
        return $this->ejecutarInsercion(
            "INSERT INTO facturas (id_cliente, nombre_cliente, estado_factura) VALUES (?, ?, 'Pagado')",
            'is',
            [$idCliente, $nombreCliente]
        );
    }

    public function insertarDetalle(
        int $idFactura,
        int $idProducto,
        string $nombre,
        string $unidad,
        string $precio,
        int $cantidad
    ): void {
        $sql = 'INSERT INTO detalle_facturas (id_factura, id_producto, nombre_producto, unidad_medida, precio_unitario, cantidad) '
            . 'VALUES (?, ?, ?, ?, ?, ?)';

        $this->ejecutarEscritura(
            $sql,
            'iisssi',
            [$idFactura, $idProducto, $nombre, $unidad, $precio, $cantidad]
        );
    }

    public function obtenerDetalles(int $idFactura): array
    {
        $sql = 'SELECT id_detalle_factura, id_factura, id_producto, nombre_producto, unidad_medida, precio_unitario, cantidad '
            . 'FROM detalle_facturas WHERE id_factura = ? ORDER BY id_detalle_factura';

        $filas = $this->consultarTodos($sql, 'i', [$idFactura]);
        $detalles = [];

        foreach ($filas as $fila) {
            $detalles[] = DetalleFactura::desdeFila($fila);
        }

        return $detalles;
    }

    public function calcularTotalEnBD(int $idFactura): ?string
    {
        $fila = $this->consultarUno(
            'SELECT SUM(cantidad * precio_unitario) AS total_factura FROM detalle_facturas WHERE id_factura = ?',
            'i',
            [$idFactura]
        );

        if ($fila === null || $fila['total_factura'] === null) {
            return null;
        }

        return (string)$fila['total_factura'];
    }

    public function marcarComoCancelada(int $idFactura): bool
    {
        $filas = $this->ejecutarEscritura(
            "UPDATE facturas SET estado_factura = 'Cancelado' WHERE id_factura = ? AND estado_factura = 'Pagado'",
            'i',
            [$idFactura]
        );

        return $filas === 1;
    }
}
