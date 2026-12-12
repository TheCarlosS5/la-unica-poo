<?php
// Reglas de negocio de ventas, cancelaciones del mismo día y consulta de facturas.

declare(strict_types=1);

namespace LaUnica\Servicios;

use LaUnica\Core\ConexionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Paginador;
use LaUnica\Core\Validador;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;
use LaUnica\Excepciones\ExcepcionDominio;
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use LaUnica\Repositorios\ClienteRepositorioInterface;
use LaUnica\Repositorios\FacturaRepositorioInterface;
use LaUnica\Repositorios\ProductoRepositorioInterface;
use RuntimeException;
use Throwable;

final class FacturaServicio
{
    private const LONGITUD_MAXIMA_BUSQUEDA = 100;
    private const LONGITUD_MAXIMA_MOTIVO = 160;

    private ?ConexionBD $bd;
    private FacturaRepositorioInterface $facturas;
    private ClienteRepositorioInterface $clientes;
    private ProductoRepositorioInterface $productos;
    private AuditoriaRepositorioInterface $auditoria;
    private ?Paginador $paginador;

    public function __construct(
        ?ConexionBD $bd,
        FacturaRepositorioInterface $facturas,
        ClienteRepositorioInterface $clientes,
        ProductoRepositorioInterface $productos,
        AuditoriaRepositorioInterface $auditoria,
        ?Paginador $paginador = null
    ) {
        $this->bd = $bd;
        $this->facturas = $facturas;
        $this->clientes = $clientes;
        $this->productos = $productos;
        $this->auditoria = $auditoria;
        $this->paginador = $paginador;
    }

    public function listarPaginado(string $buscar = '', string $fecha = '', int $pagina = 1): array
    {
        $termino = trim($buscar);
        $fechaLimpia = trim($fecha);

        if (Validador::longitud($termino) > self::LONGITUD_MAXIMA_BUSQUEDA) {
            throw new ExcepcionValidacion('La búsqueda admite hasta 100 caracteres.', 'buscar');
        }

        if ($fechaLimpia !== '' && !Validador::fecha($fechaLimpia)) {
            throw new ExcepcionValidacion('Ingresa una fecha válida en formato año-mes-día.', 'fecha');
        }

        if ($this->paginador === null) {
            throw new RuntimeException('El paginador es requerido para consultar facturas paginadas.');
        }

        $paginaValida = $pagina < 1 ? 1 : $pagina;

        return $this->facturas->buscarPaginado($this->paginador, $termino, $fechaLimpia, $paginaValida);
    }

    public function obtenerDatosFormularioVenta(): array
    {
        $clientes = $this->clientes->listarTodosParaSelector();
        $productos = $this->productos->listarDisponiblesParaVenta();
        $productosDisponibles = 0;

        foreach ($productos as $producto) {
            if (!$producto->estaAgotado()) {
                $productosDisponibles++;
            }
        }

        return [
            'clientes' => $clientes,
            'productos' => $productos,
            'productos_disponibles' => $productosDisponibles,
        ];
    }

    public function obtenerComprobante(int $idFactura): ?Factura
    {
        if ($idFactura < 1) {
            return null;
        }

        return $this->facturas->buscarPorId($idFactura);
    }

    public function obtenerResumenCancelacion(int $idFactura): array
    {
        if ($idFactura < 1) {
            throw new ExcepcionDominio('El identificador de factura no es válido.');
        }

        $factura = $this->facturas->buscarResumenCancelacion($idFactura);
        if ($factura === null) {
            throw new ExcepcionDominio('No se pudo cargar la factura.');
        }

        $estado = (string)($factura['estado_factura'] ?? '');
        if ($estado !== Factura::ESTADO_PAGADO) {
            throw new ExcepcionDominio('Esta factura ya está cancelada.');
        }

        $fecha = (string)($factura['fecha_factura'] ?? '');
        if (!Formateador::esFechaDeHoy($fecha)) {
            throw new ExcepcionDominio('Solo se pueden cancelar facturas el mismo día de la venta.');
        }

        return $factura;
    }

    public function registrarVenta(string $idClienteTexto, array $lineas): array
    {
        $idCliente = Validador::id(trim($idClienteTexto));
        if ($idCliente === null) {
            throw new ExcepcionValidacion('Selecciona un cliente válido.', 'id_cliente');
        }

        $cantidadesPorProducto = $this->agruparLineasVenta($lineas);
        $transaccionIniciada = false;

        try {
            $transaccionIniciada = $this->iniciarTransaccion();
            $resultado = $this->guardarVenta($idCliente, $cantidadesPorProducto);
            $this->confirmarTransaccion($transaccionIniciada);
            $transaccionIniciada = false;

            return $resultado;
        } catch (Throwable $e) {
            $this->revertirTransaccion($transaccionIniciada, 'crear_factura_rollback');
            throw $e;
        }
    }

    public function cancelarFactura(int $idFactura, string $motivo): void
    {
        if ($idFactura < 1) {
            throw new ExcepcionValidacion('El identificador de factura no es válido.', 'id_factura');
        }

        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '' || Validador::longitud($motivoLimpio) > self::LONGITUD_MAXIMA_MOTIVO) {
            throw new ExcepcionValidacion('El motivo es obligatorio y admite hasta 160 caracteres.', 'motivo');
        }

        $transaccionIniciada = false;

        try {
            $transaccionIniciada = $this->iniciarTransaccion();
            $this->validarFacturaParaCancelar($idFactura);
            $cantidadesPorProducto = $this->agruparCantidadesDetalles($idFactura);
            $this->reponerStockDeFactura($cantidadesPorProducto);

            if (!$this->facturas->marcarComoCancelada($idFactura)) {
                throw new ExcepcionDominio(
                    'La factura cambió de estado durante la cancelación; no se aplicaron cambios.'
                );
            }

            $descripcion = 'Motivo: ' . $motivoLimpio . '. Factura #' . $idFactura
                . ' cancelada; se repuso el inventario.';
            $this->auditoria->registrar('Facturas', 'Cancelar', $descripcion, true);

            $this->confirmarTransaccion($transaccionIniciada);
            $transaccionIniciada = false;
        } catch (Throwable $e) {
            $this->revertirTransaccion($transaccionIniciada, 'cancelar_factura_rollback');
            throw $e;
        }
    }

    private function guardarVenta(int $idCliente, array $cantidadesPorProducto): array
    {
        $clienteEncontrado = $this->clientes->buscarParaBloqueo($idCliente);
        if ($clienteEncontrado === null) {
            throw new ExcepcionDominio(
                'El cliente seleccionado ya no existe. Actualiza la página y vuelve a seleccionarlo.'
            );
        }

        $datosProductos = $this->bloquearYValidarStock($cantidadesPorProducto);
        $nombreCliente = (string)$clienteEncontrado['nombre'];
        $idFactura = $this->facturas->insertarFactura($idCliente, $nombreCliente);

        foreach ($cantidadesPorProducto as $idProducto => $cantidad) {
            $producto = $datosProductos[$idProducto];

            $this->facturas->insertarDetalle(
                $idFactura,
                $idProducto,
                (string)$producto['nombre'],
                (string)$producto['unidad_medida'],
                (string)$producto['precio_unitario'],
                $cantidad
            );

            if (!$this->productos->descontarStock($idProducto, $cantidad)) {
                throw new ExcepcionDominio(
                    'Las existencias cambiaron durante la venta. No se guardó la factura; inténtalo de nuevo.'
                );
            }
        }

        $totalFactura = $this->facturas->calcularTotalEnBD($idFactura);
        if ($totalFactura === null) {
            throw new RuntimeException('La factura no produjo un total calculable.');
        }

        $descripcion = 'Factura #' . $idFactura . ' para «' . $nombreCliente . '» por '
            . Formateador::monedaCop($totalFactura) . ' (' . count($cantidadesPorProducto) . ' productos).';
        $this->auditoria->registrar('Facturas', 'Crear', $descripcion, true);

        return [
            'id' => $idFactura,
            'total' => $totalFactura,
            'productos' => count($cantidadesPorProducto),
        ];
    }

    private function agruparLineasVenta(array $lineas): array
    {
        if (count($lineas) === 0) {
            throw new ExcepcionValidacion('Agrega al menos un producto.', 'lineas');
        }

        $cantidadesPorProducto = [];

        foreach ($lineas as $linea) {
            if (!is_array($linea)) {
                throw new ExcepcionValidacion(
                    'Cada línea debe tener un producto válido y una cantidad entera mayor que cero.',
                    'lineas'
                );
            }

            $productoTexto = '';
            if (isset($linea['id_producto']) && is_scalar($linea['id_producto'])) {
                $productoTexto = trim((string)$linea['id_producto']);
            }

            $cantidadTexto = '';
            if (isset($linea['cantidad']) && is_scalar($linea['cantidad'])) {
                $cantidadTexto = trim((string)$linea['cantidad']);
            }

            $idProducto = Validador::id($productoTexto);
            $cantidad = Validador::entero($cantidadTexto, 1);

            if ($idProducto === null || $cantidad === null) {
                throw new ExcepcionValidacion(
                    'Cada línea debe tener un producto válido y una cantidad entera mayor que cero.',
                    'lineas'
                );
            }

            $acumulada = ($cantidadesPorProducto[$idProducto] ?? 0) + $cantidad;
            if ($acumulada > Entorno::ENTERO_MAXIMO) {
                throw new ExcepcionValidacion('La cantidad solicitada supera el límite permitido.', 'lineas');
            }

            $cantidadesPorProducto[$idProducto] = $acumulada;
        }

        return $cantidadesPorProducto;
    }

    private function bloquearYValidarStock(array $cantidadesPorProducto): array
    {
        $idsOrdenados = array_keys($cantidadesPorProducto);
        sort($idsOrdenados, SORT_NUMERIC);

        $datosProductos = [];
        foreach ($idsOrdenados as $idProducto) {
            $producto = $this->productos->buscarParaBloqueo($idProducto);
            if ($producto === null) {
                throw new ExcepcionDominio(
                    'Uno de los productos seleccionados ya no existe. Actualiza la página.'
                );
            }

            if ((int)$producto['stock'] < $cantidadesPorProducto[$idProducto]) {
                throw new ExcepcionDominio(
                    'Las existencias cambiaron y no alcanzan para completar la venta. Revisa las cantidades e inténtalo de nuevo.'
                );
            }

            $datosProductos[$idProducto] = $producto;
        }

        return $datosProductos;
    }

    private function validarFacturaParaCancelar(int $idFactura): void
    {
        $filaFactura = $this->facturas->buscarParaBloqueo($idFactura);
        if ($filaFactura === null) {
            throw new ExcepcionDominio('No existe esa factura; no se modificó el inventario.');
        }

        $estado = (string)($filaFactura['estado_factura'] ?? '');
        if ($estado === Factura::ESTADO_CANCELADO) {
            throw new ExcepcionDominio('Esta factura ya está cancelada; no se repuso el inventario otra vez.');
        }
        if ($estado !== Factura::ESTADO_PAGADO) {
            throw new ExcepcionDominio('Solo se pueden cancelar facturas con estado Pagado.');
        }

        $fecha = (string)($filaFactura['fecha_factura'] ?? '');
        if (!Formateador::esFechaDeHoy($fecha)) {
            throw new ExcepcionDominio(
                'Solo se pueden cancelar facturas el mismo día de la venta; no se modificó el inventario.'
            );
        }
    }

    private function agruparCantidadesDetalles(int $idFactura): array
    {
        $detalles = $this->facturas->obtenerDetalles($idFactura);
        $cantidadesPorProducto = [];

        foreach ($detalles as $detalle) {
            if ($detalle instanceof DetalleFactura) {
                $idProducto = $detalle->idProducto();
                $actual = $cantidadesPorProducto[$idProducto] ?? 0;
                $cantidadesPorProducto[$idProducto] = $actual + $detalle->cantidad();
            }
        }

        if (count($cantidadesPorProducto) === 0) {
            throw new ExcepcionDominio('La factura no tiene detalles; no se puede reponer el inventario.');
        }

        return $cantidadesPorProducto;
    }

    private function reponerStockDeFactura(array $cantidadesPorProducto): void
    {
        $idsOrdenados = array_keys($cantidadesPorProducto);
        sort($idsOrdenados, SORT_NUMERIC);

        foreach ($idsOrdenados as $idProducto) {
            if ($this->productos->buscarParaBloqueo($idProducto) === null) {
                throw new ExcepcionDominio('No se encontró un producto de la factura; no se aplicaron cambios.');
            }
        }

        foreach ($idsOrdenados as $idProducto) {
            if (!$this->productos->reponerStock($idProducto, $cantidadesPorProducto[$idProducto])) {
                throw new ExcepcionDominio('No se encontró un producto de la factura; no se aplicaron cambios.');
            }
        }
    }

    private function iniciarTransaccion(): bool
    {
        if ($this->bd === null) {
            return false;
        }

        $this->bd->iniciarTransaccion();

        return true;
    }

    private function confirmarTransaccion(bool $iniciada): void
    {
        if ($iniciada && $this->bd !== null) {
            $this->bd->confirmar();
        }
    }

    private function revertirTransaccion(bool $iniciada, string $operacion): void
    {
        if (!$iniciada || $this->bd === null) {
            return;
        }

        try {
            $this->bd->revertir();
        } catch (Throwable $errorRollback) {
            ManejadorErrores::registrar($operacion, $errorRollback);
        }
    }
}
