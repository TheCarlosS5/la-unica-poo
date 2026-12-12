<?php
// Reglas de negocio, validaciones y auditoría del módulo de clientes.

declare(strict_types=1);

namespace LaUnica\Servicios;

use LaUnica\Core\Paginador;
use LaUnica\Core\Validador;
use LaUnica\Entidades\Cliente;
use LaUnica\Excepciones\ExcepcionDominio;
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use LaUnica\Repositorios\ClienteRepositorioInterface;
use mysqli_sql_exception;
use RuntimeException;

final class ClienteServicio
{
    private const LONGITUD_MAXIMA_NOMBRE = 100;
    private const CODIGO_DUPLICADO_MYSQL = 1062;
    private const CODIGO_FK_MYSQL = 1451;

    private ClienteRepositorioInterface $clientes;
    private AuditoriaRepositorioInterface $auditoria;
    private ?Paginador $paginador;

    public function __construct(
        ClienteRepositorioInterface $clientes,
        AuditoriaRepositorioInterface $auditoria,
        ?Paginador $paginador = null
    ) {
        $this->clientes = $clientes;
        $this->auditoria = $auditoria;
        $this->paginador = $paginador;
    }

    public function listarPaginado(string $buscar = '', int $pagina = 1): array
    {
        $termino = trim($buscar);
        if (Validador::longitud($termino) > self::LONGITUD_MAXIMA_NOMBRE) {
            throw new ExcepcionValidacion('La búsqueda admite hasta 100 caracteres.', 'buscar');
        }

        if ($this->paginador === null) {
            throw new RuntimeException('El paginador es requerido para consultar clientes paginados.');
        }

        $paginaValida = $pagina < 1 ? 1 : $pagina;

        return $this->clientes->buscarPaginado($this->paginador, $termino, $paginaValida);
    }

    public function obtener(int $id): ?Cliente
    {
        if ($id < 1) {
            return null;
        }

        return $this->clientes->buscarPorId($id);
    }

    public function crear(string $documento, string $nombre): int
    {
        $idValido = Validador::id(trim($documento));
        if ($idValido === null) {
            throw new ExcepcionValidacion(
                'El documento debe ser un número entero entre 1 y 2.147.483.647.',
                'id_cliente'
            );
        }

        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '') {
            throw new ExcepcionValidacion(
                'El nombre es obligatorio y no puede contener solo espacios.',
                'nombre'
            );
        }

        if (Validador::longitud($nombreLimpio) > self::LONGITUD_MAXIMA_NOMBRE) {
            throw new ExcepcionValidacion('El nombre admite hasta 100 caracteres.', 'nombre');
        }

        try {
            $this->clientes->insertar($idValido, $nombreLimpio);
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === self::CODIGO_DUPLICADO_MYSQL) {
                throw new ExcepcionValidacion(
                    'Ya existe un cliente con ese documento.',
                    'id_cliente',
                    self::CODIGO_DUPLICADO_MYSQL,
                    $e
                );
            }
            throw $e;
        }

        $this->auditoria->registrar(
            'Clientes',
            'Crear',
            'Cliente ' . $idValido . ' «' . $nombreLimpio . '» registrado.'
        );

        return $idValido;
    }

    public function actualizarNombre(int $id, string $nuevoNombre): Cliente
    {
        if ($id < 1) {
            throw new ExcepcionDominio('Documento de cliente no válido.', 400);
        }

        $nombreLimpio = trim($nuevoNombre);
        if ($nombreLimpio === '' || Validador::longitud($nombreLimpio) > self::LONGITUD_MAXIMA_NOMBRE) {
            throw new ExcepcionValidacion(
                'El nombre es obligatorio y admite hasta 100 caracteres.',
                'nombre'
            );
        }

        $actual = $this->clientes->buscarPorId($id);
        if ($actual === null) {
            throw new ExcepcionDominio('No se encontró el cliente.', 404);
        }

        if (!$this->clientes->actualizarNombre($id, $nombreLimpio)) {
            throw new ExcepcionDominio('No se pudo actualizar el cliente.');
        }

        $this->auditoria->registrar(
            'Clientes',
            'Editar',
            'Cliente ' . $id . ': nombre «' . $actual->nombre() . '» → «' . $nombreLimpio . '».'
        );

        return new Cliente(
            $actual->id(),
            $nombreLimpio,
            $actual->fechaRegistro(),
            $actual->totalFacturas()
        );
    }

    public function eliminar(int $id): string
    {
        if ($id < 1) {
            throw new ExcepcionDominio('Documento de cliente no válido.', 400);
        }

        $cliente = $this->clientes->buscarPorId($id);
        if ($cliente === null) {
            throw new ExcepcionDominio('No se encontró el cliente.', 404);
        }

        if ($this->clientes->contarFacturas($id) > 0) {
            throw new ExcepcionDominio('No se puede eliminar: el cliente tiene facturas asociadas.', 409);
        }

        try {
            $eliminado = $this->clientes->eliminar($id);
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === self::CODIGO_FK_MYSQL) {
                throw new ExcepcionDominio(
                    'No se puede eliminar: el cliente tiene facturas asociadas.',
                    409,
                    $e
                );
            }
            throw $e;
        }

        if (!$eliminado) {
            throw new ExcepcionDominio('No se encontró el cliente o no se pudo eliminar.', 404);
        }

        $this->auditoria->registrar(
            'Clientes',
            'Eliminar',
            'Cliente ' . $id . ' «' . $cliente->nombre() . '» eliminado.'
        );

        return $cliente->nombre();
    }
}
