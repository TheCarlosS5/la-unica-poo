<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;

/**
 * Persistencia SQL preparada para facturas y detalles históricos.
 */
final class FacturaRepositorio extends RepositorioBase implements FacturaRepositorioInterface
{
    public function buscarPorId(int $id): ?Factura
    {
        $fila = $this->consultarUno(
            'SELECT id_factura, id_cliente, nombre_cliente, estado_factura, fecha_factura '
            . 'FROM facturas WHERE id_factura = ?',
            'i',
            [$id]
        );

        if ($fila === null) {
            return null;
        }

        return Factura::desdeFila($fila, $this->obtenerDetalles($id));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarResumenCancelacion(int $idFactura): ?array
    {
        return $this->consultarUno(
            'SELECT f.nombre_cliente, f.fecha_factura, f.estado_factura, '
            . 'COUNT(d.id_detalle_factura) AS lineas, '
            . 'COALESCE(SUM(d.cantidad), 0) AS unidades, '
            . 'COALESCE(SUM(d.cantidad * d.precio_unitario), 0) AS total '
            . 'FROM facturas f '
            . 'LEFT JOIN detalle_facturas d ON d.id_factura = f.id_factura '
            . 'WHERE f.id_factura = ? '
            . 'GROUP BY f.id_factura, f.nombre_cliente, f.fecha_factura, f.estado_factura',
            'i',
            [$idFactura]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaBloqueo(int $idFactura): ?array
    {
        return $this->consultarUno(
            'SELECT id_factura, nombre_cliente, estado_factura, fecha_factura '
            . 'FROM facturas WHERE id_factura = ? FOR UPDATE',
            'i',
            [$idFactura]
        );
    }

    /**
     * @return array{filas: array<int, array<string, mixed>>, total: int, pagina: int, paginas: int}
     */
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

        if ($condiciones !== []) {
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
        $this->ejecutarEscritura(
            'INSERT INTO detalle_facturas (id_factura, id_producto, nombre_producto, unidad_medida, precio_unitario, cantidad) '
            . 'VALUES (?, ?, ?, ?, ?, ?)',
            'iisssi',
            [$idFactura, $idProducto, $nombre, $unidad, $precio, $cantidad]
        );
    }

    /**
     * @return DetalleFactura[]
     */
    public function obtenerDetalles(int $idFactura): array
    {
        $filas = $this->consultarTodos(
            'SELECT id_detalle_factura, id_factura, id_producto, nombre_producto, unidad_medida, precio_unitario, cantidad '
            . 'FROM detalle_facturas WHERE id_factura = ? ORDER BY id_detalle_factura',
            'i',
            [$idFactura]
        );

        return array_map(
            static fn (array $fila): DetalleFactura => DetalleFactura::desdeFila($fila),
            $filas
        );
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
        return $this->ejecutarEscritura(
            "UPDATE facturas SET estado_factura = 'Cancelado' WHERE id_factura = ? AND estado_factura = 'Pagado'",
            'i',
            [$idFactura]
        ) === 1;
    }
}
