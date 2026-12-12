<?php
// Repositorio SQL para operaciones CRUD y control de stock de productos.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Producto;

final class ProductoRepositorio extends RepositorioBase implements ProductoRepositorioInterface
{
    public function buscarPorId(int $id): ?Producto
    {
        $sql = 'SELECT p.id_producto, p.nombre, p.unidad_medida, p.stock, p.precio_unitario, COUNT(d.id_producto) AS total_detalles '
            . 'FROM productos p '
            . 'LEFT JOIN detalle_facturas d ON d.id_producto = p.id_producto '
            . 'WHERE p.id_producto = ? '
            . 'GROUP BY p.id_producto, p.nombre, p.unidad_medida, p.stock, p.precio_unitario';

        $fila = $this->consultarUno($sql, 'i', [$id]);
        if ($fila === null) {
            return null;
        }

        return Producto::desdeFila($fila);
    }

    public function buscarParaBloqueo(int $id): ?array
    {
        return $this->consultarUno(
            'SELECT nombre, unidad_medida, stock, precio_unitario FROM productos WHERE id_producto = ? FOR UPDATE',
            'i',
            [$id]
        );
    }

    public function listarDisponiblesParaVenta(): array
    {
        $filas = $this->consultarTodos(
            'SELECT id_producto, nombre, unidad_medida, stock, precio_unitario '
            . 'FROM productos ORDER BY nombre, id_producto'
        );

        $productos = [];
        foreach ($filas as $fila) {
            $productos[] = Producto::desdeFila($fila);
        }

        return $productos;
    }

    public function buscarPaginado(Paginador $paginador, string $termino, int $pagina): array
    {
        $sqlBase = 'SELECT p.id_producto, p.nombre, p.unidad_medida, p.stock, p.precio_unitario, COUNT(d.id_producto) AS total_detalles '
            . 'FROM productos p LEFT JOIN detalle_facturas d ON d.id_producto = p.id_producto';
        $sqlAgrupar = ' GROUP BY p.id_producto, p.nombre, p.unidad_medida, p.stock, p.precio_unitario ORDER BY p.id_producto';

        $terminoLimpio = trim($termino);
        $idBuscado = self::extraerIdValido($terminoLimpio);

        $condicion = '';
        $tipos = '';
        $parametros = [];

        if ($idBuscado !== null) {
            $condicion = ' WHERE p.id_producto = ? OR p.nombre LIKE ?';
            $tipos = 'is';
            $parametros = [$idBuscado, '%' . $terminoLimpio . '%'];
        } elseif ($terminoLimpio !== '') {
            $condicion = ' WHERE p.nombre LIKE ?';
            $tipos = 's';
            $parametros = ['%' . $terminoLimpio . '%'];
        }

        $resultado = $paginador->consultarPagina($sqlBase . $condicion . $sqlAgrupar, $tipos, $parametros, $pagina);

        $productos = [];
        foreach ($resultado['filas'] as $fila) {
            $productos[] = Producto::desdeFila($fila);
        }
        $resultado['filas'] = $productos;

        return $resultado;
    }

    public function insertar(string $nombre, string $unidad, int $stock, string $precio): int
    {
        return $this->ejecutarInsercion(
            'INSERT INTO productos (nombre, unidad_medida, stock, precio_unitario) VALUES (?, ?, ?, ?)',
            'ssis',
            [$nombre, $unidad, $stock, $precio]
        );
    }

    public function actualizar(int $id, string $nombre, string $unidad, int $stock, string $precio): bool
    {
        $filas = $this->ejecutarEscritura(
            'UPDATE productos SET nombre = ?, unidad_medida = ?, stock = ?, precio_unitario = ? WHERE id_producto = ?',
            'ssisi',
            [$nombre, $unidad, $stock, $precio, $id]
        );

        return $filas >= 0;
    }

    public function descontarStock(int $idProducto, int $cantidad): bool
    {
        $filas = $this->ejecutarEscritura(
            'UPDATE productos SET stock = stock - ? WHERE id_producto = ? AND stock >= ?',
            'iii',
            [$cantidad, $idProducto, $cantidad]
        );

        return $filas === 1;
    }

    public function reponerStock(int $idProducto, int $cantidad): bool
    {
        $filas = $this->ejecutarEscritura(
            'UPDATE productos SET stock = stock + ? WHERE id_producto = ?',
            'ii',
            [$cantidad, $idProducto]
        );

        return $filas === 1;
    }

    public function contarDetalles(int $idProducto): int
    {
        $fila = $this->consultarUno(
            'SELECT COUNT(*) AS total FROM detalle_facturas WHERE id_producto = ?',
            'i',
            [$idProducto]
        );

        return (int)($fila['total'] ?? 0);
    }

    public function eliminar(int $idProducto): bool
    {
        $filas = $this->ejecutarEscritura(
            'DELETE FROM productos WHERE id_producto = ?',
            'i',
            [$idProducto]
        );

        return $filas === 1;
    }
}
