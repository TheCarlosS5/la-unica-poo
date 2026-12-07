<?php
declare(strict_types=1);

namespace LaUnica\Servicios;

use LaUnica\Core\Formateador;
use LaUnica\Core\Paginador;
use LaUnica\Core\Validador;
use LaUnica\Entidades\Producto;
use LaUnica\Excepciones\ExcepcionDominio;
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use LaUnica\Repositorios\ProductoRepositorioInterface;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Orquesta las reglas de negocio, validaciones y auditoría del catálogo de productos (DIP).
 */
final class ProductoServicio
{
    private const LONGITUD_MAXIMA_NOMBRE = 100;
    private const LONGITUD_MAXIMA_UNIDAD = 20;
    private const CODIGO_FK_MYSQL = 1451;

    public function __construct(
        private readonly ProductoRepositorioInterface $productos,
        private readonly AuditoriaRepositorioInterface $auditoria,
        private readonly ?Paginador $paginador = null
    ) {
    }

    /**
     * @return array{filas: Producto[], total: int, pagina: int, paginas: int}
     */
    public function listarPaginado(string $buscar = '', int $pagina = 1): array
    {
        $termino = trim($buscar);
        if (Validador::longitud($termino) > self::LONGITUD_MAXIMA_NOMBRE) {
            throw new ExcepcionValidacion('La búsqueda admite hasta 100 caracteres.', 'buscar');
        }
        if ($this->paginador === null) {
            throw new RuntimeException('El paginador es requerido para consultar productos paginados.');
        }

        return $this->productos->buscarPaginado($this->paginador, $termino, max(1, $pagina));
    }

    public function obtener(int $id): ?Producto
    {
        if ($id < 1) {
            return null;
        }

        return $this->productos->buscarPorId($id);
    }

    public function crear(
        string $nombre,
        string $unidad,
        string $stockTexto,
        string $precioTexto
    ): int {
        $datos = self::validarDatosProducto($nombre, $unidad, $stockTexto, $precioTexto);

        $idProducto = $this->productos->insertar(
            $datos['nombre'],
            $datos['unidad'],
            $datos['stock'],
            $datos['precio']
        );

        $this->auditoria->registrar(
            'Productos',
            'Crear',
            'Producto #' . $idProducto . ' «' . $datos['nombre'] . '» creado: '
            . $datos['stock'] . ' ' . $datos['unidad'] . ' a '
            . Formateador::monedaCop($datos['precio']) . '.'
        );

        return $idProducto;
    }

    public function actualizar(
        int $id,
        string $nombre,
        string $unidad,
        string $stockTexto,
        string $precioTexto
    ): Producto {
        if ($id < 1) {
            throw new ExcepcionDominio('ID de producto no válido.', 400);
        }

        $datos = self::validarDatosProducto($nombre, $unidad, $stockTexto, $precioTexto);

        $actual = $this->productos->buscarPorId($id);
        if ($actual === null) {
            throw new ExcepcionDominio('No se encontró el producto.', 404);
        }

        if (!$this->productos->actualizar(
            $id,
            $datos['nombre'],
            $datos['unidad'],
            $datos['stock'],
            $datos['precio']
        )) {
            throw new ExcepcionDominio('No se pudo actualizar el producto.');
        }

        $cambios = self::construirDetalleCambios($actual, $datos);
        $this->auditoria->registrar(
            'Productos',
            'Editar',
            'Producto #' . $id . ': '
            . ($cambios === [] ? 'guardado sin cambios' : implode('; ', $cambios)) . '.'
        );

        return new Producto(
            $id,
            $datos['nombre'],
            $datos['unidad'],
            $datos['stock'],
            $datos['precio'],
            $actual->totalDetalles()
        );
    }

    public function eliminar(int $id): string
    {
        if ($id < 1) {
            throw new ExcepcionDominio('ID de producto no válido.', 400);
        }

        $producto = $this->productos->buscarPorId($id);
        if ($producto === null) {
            throw new ExcepcionDominio('No se encontró el producto.', 404);
        }

        if ($this->productos->contarDetalles($id) > 0) {
            throw new ExcepcionDominio(
                'No se puede eliminar: el producto aparece en detalles de factura.',
                409
            );
        }

        try {
            $eliminado = $this->productos->eliminar($id);
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === self::CODIGO_FK_MYSQL) {
                throw new ExcepcionDominio(
                    'No se puede eliminar: el producto aparece en detalles de factura.',
                    409,
                    $e
                );
            }
            throw $e;
        }

        if (!$eliminado) {
            throw new ExcepcionDominio('No se encontró el producto o no se pudo eliminar.', 404);
        }

        $this->auditoria->registrar(
            'Productos',
            'Eliminar',
            'Producto #' . $id . ' «' . $producto->nombre() . '» eliminado.'
        );

        return $producto->nombre();
    }

    /**
     * @return array{nombre: string, unidad: string, stock: int, precio: string}
     */
    private static function validarDatosProducto(
        string $nombre,
        string $unidad,
        string $stockTexto,
        string $precioTexto
    ): array {
        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '' || Validador::longitud($nombreLimpio) > self::LONGITUD_MAXIMA_NOMBRE) {
            throw new ExcepcionValidacion(
                'El nombre es obligatorio y admite hasta 100 caracteres.',
                'nombre'
            );
        }

        $unidadLimpia = trim($unidad);
        if ($unidadLimpia === '' || Validador::longitud($unidadLimpia) > self::LONGITUD_MAXIMA_UNIDAD) {
            throw new ExcepcionValidacion(
                'La unidad es obligatoria y admite hasta 20 caracteres.',
                'unidad_medida'
            );
        }

        $stockValido = Validador::entero(trim($stockTexto), 0);
        if ($stockValido === null) {
            throw new ExcepcionValidacion(
                'Las existencias deben ser un entero no negativo.',
                'stock'
            );
        }

        $precioLimpio = trim($precioTexto);
        if (!Validador::precioDecimal($precioLimpio)) {
            throw new ExcepcionValidacion(
                'El precio debe ser no negativo y tener máximo dos decimales.',
                'precio_unitario'
            );
        }

        return [
            'nombre' => $nombreLimpio,
            'unidad' => $unidadLimpia,
            'stock' => $stockValido,
            'precio' => $precioLimpio,
        ];
    }

    /**
     * @param array{nombre: string, unidad: string, stock: int, precio: string} $datos
     * @return string[]
     */
    private static function construirDetalleCambios(Producto $actual, array $datos): array
    {
        $cambios = [];
        if ($datos['nombre'] !== $actual->nombre()) {
            $cambios[] = 'nombre «' . $actual->nombre() . '» → «' . $datos['nombre'] . '»';
        }
        if ($datos['unidad'] !== $actual->unidadMedida()) {
            $cambios[] = 'unidad ' . $actual->unidadMedida() . ' → ' . $datos['unidad'];
        }
        if ($datos['stock'] !== $actual->stock()) {
            $cambios[] = 'stock ' . $actual->stock() . ' → ' . $datos['stock'];
        }
        if ((float)$datos['precio'] !== (float)$actual->precioUnitario()) {
            $cambios[] = 'precio ' . Formateador::monedaCop($actual->precioUnitario())
                . ' → ' . Formateador::monedaCop($datos['precio']);
        }

        return $cambios;
    }
}
