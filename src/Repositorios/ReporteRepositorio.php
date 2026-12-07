<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use InvalidArgumentException;

/**
 * Persistencia SQL de solo lectura para procedimientos almacenados y reportes auxiliares.
 */
final class ReporteRepositorio extends RepositorioBase implements ReporteRepositorioInterface
{
    /** @var array<string, string> */
    private const CONSULTAS_CATALOGO = [
        'clientes' => 'SELECT c.id_cliente, c.nombre, COUNT(f.id_factura) AS total_facturas '
            . 'FROM clientes c LEFT JOIN facturas f ON f.id_cliente = c.id_cliente '
            . 'GROUP BY c.id_cliente, c.nombre ORDER BY c.id_cliente',
        'total_facturas' => 'SELECT f.id_factura, f.nombre_cliente AS cliente, f.estado_factura, '
            . 'SUM(d.cantidad * d.precio_unitario) AS total_factura '
            . 'FROM facturas f JOIN detalle_facturas d ON d.id_factura = f.id_factura '
            . "WHERE f.estado_factura = 'Pagado' "
            . 'GROUP BY f.id_factura, f.nombre_cliente, f.estado_factura ORDER BY f.id_factura DESC',
        'unidades_productos' => 'SELECT p.id_producto, p.nombre AS producto, '
            . 'SUM(d.cantidad) AS unidades_facturadas '
            . 'FROM productos p JOIN detalle_facturas d ON d.id_producto = p.id_producto '
            . "JOIN facturas f ON f.id_factura = d.id_factura WHERE f.estado_factura = 'Pagado' "
            . 'GROUP BY p.id_producto, p.nombre ORDER BY unidades_facturadas DESC, p.id_producto',
        'detalle_facturas' => 'SELECT f.id_factura, f.nombre_cliente AS cliente, f.estado_factura, '
            . 'f.fecha_factura, d.nombre_producto AS producto, d.cantidad, d.precio_unitario, '
            . 'd.cantidad * d.precio_unitario AS subtotal '
            . 'FROM facturas f JOIN detalle_facturas d ON d.id_factura = f.id_factura '
            . 'ORDER BY f.id_factura DESC, d.id_detalle_factura',
        'stock_productos' => 'SELECT id_producto, nombre, stock, precio_unitario '
            . 'FROM productos ORDER BY stock, id_producto',
        'por_estado' => 'SELECT estado_factura, COUNT(*) AS total_facturas '
            . 'FROM facturas GROUP BY estado_factura ORDER BY estado_factura',
        'pendientes' => 'SELECT id_factura, nombre_cliente AS cliente, fecha_factura, estado_factura '
            . "FROM facturas WHERE estado_factura = 'Pendiente' ORDER BY fecha_factura, id_factura",
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ventasPorFecha(?string $desde, ?string $hasta): array
    {
        return $this->bd->llamarProcedimiento('CALL reporte_ventas_por_fecha(?, ?)', 'ss', [$desde, $hasta]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ventasPorPeriodo(string $desde, string $hasta, string $agrupacion): array
    {
        return $this->bd->llamarProcedimiento(
            'CALL reporte_ventas_por_periodo(?, ?, ?)',
            'sss',
            [$desde, $hasta, $agrupacion]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function unidadesVendidas(?string $desde, ?string $hasta): array
    {
        return $this->bd->llamarProcedimiento('CALL reporte_unidades_vendidas(?, ?)', 'ss', [$desde, $hasta]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function existencias(): array
    {
        return $this->bd->llamarProcedimiento('CALL reporte_existencias()');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function consultarReporteCatalogo(string $clave): array
    {
        if (!isset(self::CONSULTAS_CATALOGO[$clave])) {
            throw new InvalidArgumentException('El reporte solicitado no está disponible.');
        }

        return $this->consultarTodos(self::CONSULTAS_CATALOGO[$clave]);
    }
}
