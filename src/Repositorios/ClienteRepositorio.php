<?php
// Repositorio SQL para operaciones CRUD y consultas de clientes.

declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Cliente;

final class ClienteRepositorio extends RepositorioBase implements ClienteRepositorioInterface
{
    public function buscarPorId(int $id): ?Cliente
    {
        $sql = 'SELECT c.id_cliente, c.nombre, c.fecha_registro, COUNT(f.id_factura) AS total_facturas '
            . 'FROM clientes c '
            . 'LEFT JOIN facturas f ON f.id_cliente = c.id_cliente '
            . 'WHERE c.id_cliente = ? '
            . 'GROUP BY c.id_cliente, c.nombre, c.fecha_registro';

        $fila = $this->consultarUno($sql, 'i', [$id]);
        if ($fila === null) {
            return null;
        }

        return Cliente::desdeFila($fila);
    }

    public function buscarParaBloqueo(int $id): ?array
    {
        return $this->consultarUno(
            'SELECT nombre FROM clientes WHERE id_cliente = ? FOR UPDATE',
            'i',
            [$id]
        );
    }

    public function listarTodosParaSelector(): array
    {
        $filas = $this->consultarTodos(
            'SELECT id_cliente, nombre FROM clientes ORDER BY nombre, id_cliente'
        );

        $clientes = [];
        foreach ($filas as $fila) {
            $clientes[] = Cliente::desdeFila($fila);
        }

        return $clientes;
    }

    public function buscarPaginado(Paginador $paginador, string $termino, int $pagina): array
    {
        $sqlBase = 'SELECT c.id_cliente, c.nombre, c.fecha_registro, COUNT(f.id_factura) AS total_facturas '
            . 'FROM clientes c LEFT JOIN facturas f ON f.id_cliente = c.id_cliente';
        $sqlAgrupar = ' GROUP BY c.id_cliente, c.nombre, c.fecha_registro ORDER BY c.id_cliente';

        $terminoLimpio = trim($termino);
        $documentoBuscado = self::extraerIdValido($terminoLimpio);

        $condicion = '';
        $tipos = '';
        $parametros = [];

        if ($documentoBuscado !== null) {
            $condicion = ' WHERE c.id_cliente = ? OR c.nombre LIKE ?';
            $tipos = 'is';
            $parametros = [$documentoBuscado, '%' . $terminoLimpio . '%'];
        } elseif ($terminoLimpio !== '') {
            $condicion = ' WHERE c.nombre LIKE ?';
            $tipos = 's';
            $parametros = ['%' . $terminoLimpio . '%'];
        }

        $resultado = $paginador->consultarPagina($sqlBase . $condicion . $sqlAgrupar, $tipos, $parametros, $pagina);

        $clientes = [];
        foreach ($resultado['filas'] as $fila) {
            $clientes[] = Cliente::desdeFila($fila);
        }
        $resultado['filas'] = $clientes;

        return $resultado;
    }

    public function insertar(int $idCliente, string $nombre): void
    {
        $this->ejecutarEscritura(
            'INSERT INTO clientes (id_cliente, nombre) VALUES (?, ?)',
            'is',
            [$idCliente, $nombre]
        );
    }

    public function actualizarNombre(int $idCliente, string $nombre): bool
    {
        $filas = $this->ejecutarEscritura(
            'UPDATE clientes SET nombre = ? WHERE id_cliente = ?',
            'si',
            [$nombre, $idCliente]
        );

        return $filas >= 0;
    }

    public function contarFacturas(int $idCliente): int
    {
        $fila = $this->consultarUno(
            'SELECT COUNT(*) AS total FROM facturas WHERE id_cliente = ?',
            'i',
            [$idCliente]
        );

        return (int)($fila['total'] ?? 0);
    }

    public function eliminar(int $idCliente): bool
    {
        $filas = $this->ejecutarEscritura(
            'DELETE FROM clientes WHERE id_cliente = ?',
            'i',
            [$idCliente]
        );

        return $filas === 1;
    }
}
