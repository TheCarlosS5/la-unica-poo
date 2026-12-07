<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

use LaUnica\Core\Paginador;
use LaUnica\Entidades\Cliente;

/**
 * Persistencia SQL preparada para clientes.
 */
final class ClienteRepositorio extends RepositorioBase implements ClienteRepositorioInterface
{
    public function buscarPorId(int $id): ?Cliente
    {
        $fila = $this->consultarUno(
            'SELECT c.id_cliente, c.nombre, c.fecha_registro, COUNT(f.id_factura) AS total_facturas '
            . 'FROM clientes c '
            . 'LEFT JOIN facturas f ON f.id_cliente = c.id_cliente '
            . 'WHERE c.id_cliente = ? '
            . 'GROUP BY c.id_cliente, c.nombre, c.fecha_registro',
            'i',
            [$id]
        );

        return $fila !== null ? Cliente::desdeFila($fila) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarParaBloqueo(int $id): ?array
    {
        return $this->consultarUno(
            'SELECT nombre FROM clientes WHERE id_cliente = ? FOR UPDATE',
            'i',
            [$id]
        );
    }

    /**
     * @return Cliente[]
     */
    public function listarTodosParaSelector(): array
    {
        $filas = $this->consultarTodos(
            'SELECT id_cliente, nombre FROM clientes ORDER BY nombre, id_cliente'
        );

        return array_map(
            static fn (array $fila): Cliente => Cliente::desdeFila($fila),
            $filas
        );
    }

    /**
     * @return array{filas: Cliente[], total: int, pagina: int, paginas: int}
     */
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
        $resultado['filas'] = array_map(
            static fn (array $fila): Cliente => Cliente::desdeFila($fila),
            $resultado['filas']
        );

        return $resultado;
    }

    public function insertar(int $idCliente, string $nombre): void
    {
        // fecha_registro se omite para que MySQL asigne la fecha actual por defecto.
        $this->ejecutarEscritura(
            'INSERT INTO clientes (id_cliente, nombre) VALUES (?, ?)',
            'is',
            [$idCliente, $nombre]
        );
    }

    public function actualizarNombre(int $idCliente, string $nombre): bool
    {
        return $this->ejecutarEscritura(
            'UPDATE clientes SET nombre = ? WHERE id_cliente = ?',
            'si',
            [$nombre, $idCliente]
        ) >= 0;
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
        return $this->ejecutarEscritura(
            'DELETE FROM clientes WHERE id_cliente = ?',
            'i',
            [$idCliente]
        ) === 1;
    }
}
