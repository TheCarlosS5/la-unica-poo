<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Producto;

/**
 * Persistencia SQL preparada para productos e inventario.
 */
final class ProductoRepositorio extends RepositorioBase implements ProductoRepositorioInterface
{
    public function buscarPorId(int $id): ?Producto
    {
        $fila = $this->consultarUno(
            'SELECT p.id_producto, p.nombre, p.unidad_medida, p.stock, p.precio_unitario, COUNT(d.id_producto) AS total_detalles '
            . 'FROM productos p '
            . 'LEFT JOIN detalle_facturas d ON d.id_producto = p.id_producto '
            . 'WHERE p.id_producto = ? '
            . 'GROUP BY p.id_producto, p.nombre, p.unidad_medida, p.stock, p.precio_unitario',
            'i',
            [$id]
        );

        return $fila !== null ? Producto::desdeFila($fila) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaBloqueo(int $id): ?array
    {
        return $this->consultarUno(
            'SELECT nombre, unidad_medida, stock, precio_unitario FROM productos WHERE id_producto = ? FOR UPDATE',
            'i',
            [$id]
        );
    }

    /**
     * @return Producto[]
     */
    public function listarDisponiblesParaVenta(): array
    {
        $filas = $this->consultarTodos(
            'SELECT id_producto, nombre, unidad_medida, stock, precio_unitario '
            . 'FROM productos ORDER BY nombre, id_producto'
        );

        return array_map(
            static fn (array $fila): Producto => Producto::desdeFila($fila),
            $filas
        );
    }

    /**
     * @return array{filas: Producto[], total: int, pagina: int, paginas: int}
     */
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
        $resultado['filas'] = array_map(
            static fn (array $fila): Producto => Producto::desdeFila($fila),
            $resultado['filas']
        );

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
        return $this->ejecutarEscritura(
            'UPDATE productos SET nombre = ?, unidad_medida = ?, stock = ?, precio_unitario = ? WHERE id_producto = ?',
            'ssisi',
            [$nombre, $unidad, $stock, $precio, $id]
        ) >= 0;
    }

    public function descontarStock(int $idProducto, int $cantidad): bool
    {
        return $this->ejecutarEscritura(
            'UPDATE productos SET stock = stock - ? WHERE id_producto = ? AND stock >= ?',
            'iii',
            [$cantidad, $idProducto, $cantidad]
        ) === 1;
    }

    public function reponerStock(int $idProducto, int $cantidad): bool
    {
        return $this->ejecutarEscritura(
            'UPDATE productos SET stock = stock + ? WHERE id_producto = ?',
            'ii',
            [$cantidad, $idProducto]
        ) === 1;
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
        return $this->ejecutarEscritura(
            'DELETE FROM productos WHERE id_producto = ?',
            'i',
            [$idProducto]
        ) === 1;
    }
}
