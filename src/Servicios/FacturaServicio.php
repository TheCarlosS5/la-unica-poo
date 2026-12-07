<?php
declare(strict_types=1);

namespace LaUnica\Servicios;

use DateTimeImmutable;
use DateTimeZone;
use LaUnica\Core\ConexionBD;
use LaUnica\Core\Entorno;
use LaUnica\Core\Formateador;
use LaUnica\Core\ManejadorErrores;
use LaUnica\Core\Paginador;
use LaUnica\Core\Validador;
use LaUnica\Entidades\Cliente;
use LaUnica\Entidades\DetalleFactura;
use LaUnica\Entidades\Factura;
use LaUnica\Entidades\Producto;
use LaUnica\Excepciones\ExcepcionDominio;
use LaUnica\Excepciones\ExcepcionValidacion;
use LaUnica\Repositorios\AuditoriaRepositorioInterface;
use LaUnica\Repositorios\ClienteRepositorioInterface;
use LaUnica\Repositorios\FacturaRepositorioInterface;
use LaUnica\Repositorios\ProductoRepositorioInterface;
use RuntimeException;
use Throwable;

/**
 * Orquesta ventas atómicas, cancelaciones del mismo día y consultas de facturas (DIP).
 */
final class FacturaServicio
{
    private const ENTERO_MAXIMO_DEFECTO = 2147483647;
    private const LONGITUD_MAXIMA_BUSQUEDA = 100;
    private const LONGITUD_MAXIMA_MOTIVO = 160;
    private const ZONA_HORARIA_DEFECTO = 'America/Bogota';

    public function __construct(
        private readonly ?ConexionBD $bd,
        private readonly FacturaRepositorioInterface $facturas,
        private readonly ClienteRepositorioInterface $clientes,
        private readonly ProductoRepositorioInterface $productos,
        private readonly AuditoriaRepositorioInterface $auditoria,
        private readonly ?Paginador $paginador = null
    ) {
    }

    /**
     * @return array{filas: array<int, array<string, mixed>>, total: int, pagina: int, paginas: int}
     */
    public function listarPaginado(string $buscar = '', string $fecha = '', int $pagina = 1): array
    {
        $termino = trim($buscar);
        $fechaLimpia = trim($fecha);

        if (self::longitud($termino) > self::LONGITUD_MAXIMA_BUSQUEDA) {
            throw new ExcepcionValidacion('La búsqueda admite hasta 100 caracteres.', 'buscar');
        }
        if ($fechaLimpia !== '' && !self::esFechaValida($fechaLimpia)) {
            throw new ExcepcionValidacion(
                'Ingresa una fecha válida en formato año-mes-día.',
                'fecha'
            );
        }
        if ($this->paginador === null) {
            throw new RuntimeException('El paginador es requerido para consultar facturas paginadas.');
        }

        return $this->facturas->buscarPaginado($this->paginador, $termino, $fechaLimpia, max(1, $pagina));
    }

    /**
     * @return array{clientes: Cliente[], productos: Producto[], productos_disponibles: int}
     */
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

    /**
     * @return array<string, mixed>
     */
    public function obtenerResumenCancelacion(int $idFactura): array
    {
        if ($idFactura < 1) {
            throw new ExcepcionDominio('El identificador de factura no es válido.');
        }

        $factura = $this->facturas->buscarResumenCancelacion($idFactura);
        if ($factura === null) {
            throw new ExcepcionDominio('No se pudo cargar la factura.');
        }
        if ((string)($factura['estado_factura'] ?? '') !== Factura::ESTADO_PAGADO) {
            throw new ExcepcionDominio('Esta factura ya está cancelada.');
        }
        if (!self::esFechaDeHoy((string)($factura['fecha_factura'] ?? ''))) {
            throw new ExcepcionDominio('Solo se pueden cancelar facturas el mismo día de la venta.');
        }

        return $factura;
    }

    /**
     * Registra una venta como Pagado dentro de una transacción atómica con bloqueo ordenado.
     *
     * @param array<int, mixed> $lineas
     * @return array{id: int, total: string, productos: int}
     */
    public function registrarVenta(string $idClienteTexto, array $lineas): array
    {
        $idClienteValido = self::validarId(trim($idClienteTexto));
        if ($idClienteValido === null) {
            throw new ExcepcionValidacion('Selecciona un cliente válido.', 'id_cliente');
        }

        $cantidadesPorProducto = self::agruparLineasVenta($lineas);
        $transaccionIniciada = false;

        try {
            $transaccionIniciada = $this->iniciarTransaccionSiDisponible();
            $resultado = $this->persistirVentaEnTransaccion($idClienteValido, $cantidadesPorProducto);
            $this->confirmarTransaccionSiIniciada($transaccionIniciada);
            $transaccionIniciada = false;

            return $resultado;
        } catch (Throwable $e) {
            $this->revertirTransaccionSegura($transaccionIniciada, 'crear_factura_rollback');
            throw $e;
        }
    }

    /**
     * Cancela una factura Pagado del mismo día y repone existencias una sola vez.
     */
    public function cancelarFactura(int $idFactura, string $motivo): void
    {
        if ($idFactura < 1) {
            throw new ExcepcionValidacion('El identificador de factura no es válido.', 'id_factura');
        }

        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '' || self::longitud($motivoLimpio) > self::LONGITUD_MAXIMA_MOTIVO) {
            throw new ExcepcionValidacion(
                'El motivo es obligatorio y admite hasta 160 caracteres.',
                'motivo'
            );
        }

        $transaccionIniciada = false;

        try {
            $transaccionIniciada = $this->iniciarTransaccionSiDisponible();
            $this->bloquearYValidarFacturaCancelable($idFactura);
            $cantidadesPorProducto = $this->agruparCantidadesDetalles($idFactura);
            $this->bloquearYReponerStock($cantidadesPorProducto);

            if (!$this->facturas->marcarComoCancelada($idFactura)) {
                throw new ExcepcionDominio(
                    'La factura cambió de estado durante la cancelación; no se aplicaron cambios.'
                );
            }

            $this->auditoria->registrar(
                'Facturas',
                'Cancelar',
                'Motivo: ' . $motivoLimpio . '. Factura #' . $idFactura . ' cancelada; se repuso el inventario.',
                true
            );

            $this->confirmarTransaccionSiIniciada($transaccionIniciada);
            $transaccionIniciada = false;
        } catch (Throwable $e) {
            $this->revertirTransaccionSegura($transaccionIniciada, 'cancelar_factura_rollback');
            throw $e;
        }
    }

    /**
     * @param array<int, int> $cantidadesPorProducto
     * @return array{id: int, total: string, productos: int}
     */
    private function persistirVentaEnTransaccion(int $idClienteValido, array $cantidadesPorProducto): array
    {
        $clienteEncontrado = $this->clientes->buscarParaBloqueo($idClienteValido);
        if ($clienteEncontrado === null) {
            throw new ExcepcionDominio(
                'El cliente seleccionado ya no existe. Actualiza la página y vuelve a seleccionarlo.'
            );
        }

        $datosProductos = $this->bloquearYValidarStock($cantidadesPorProducto);
        $nombreCliente = (string)$clienteEncontrado['nombre'];
        $idFactura = $this->facturas->insertarFactura($idClienteValido, $nombreCliente);

        $this->registrarDetallesYDescontarStock($idFactura, $cantidadesPorProducto, $datosProductos);

        $totalFactura = $this->facturas->calcularTotalEnBD($idFactura);
        if ($totalFactura === null) {
            throw new RuntimeException('La factura no produjo un total calculable.');
        }

        $this->auditoria->registrar(
            'Facturas',
            'Crear',
            'Factura #' . $idFactura . ' para «' . $nombreCliente . '» por '
            . self::formatearMonedaCop($totalFactura) . ' (' . count($cantidadesPorProducto) . ' productos).',
            true
        );

        return [
            'id' => $idFactura,
            'total' => $totalFactura,
            'productos' => count($cantidadesPorProducto),
        ];
    }

    /**
     * @param array<int, mixed> $lineas
     * @return array<int, int>
     */
    private static function agruparLineasVenta(array $lineas): array
    {
        if ($lineas === []) {
            throw new ExcepcionValidacion('Agrega al menos un producto.', 'lineas');
        }

        $maximo = self::enteroMaximo();
        $cantidadesPorProducto = [];

        foreach ($lineas as $linea) {
            if (!is_array($linea)) {
                throw new ExcepcionValidacion(
                    'Cada línea debe tener un producto válido y una cantidad entera mayor que cero.',
                    'lineas'
                );
            }

            $productoTexto = isset($linea['id_producto']) && is_scalar($linea['id_producto'])
                ? trim((string)$linea['id_producto'])
                : '';
            $cantidadTexto = isset($linea['cantidad']) && is_scalar($linea['cantidad'])
                ? trim((string)$linea['cantidad'])
                : '';

            $idProducto = self::validarId($productoTexto);
            $cantidad = self::validarEntero($cantidadTexto, 1);

            if ($idProducto === null || $cantidad === null) {
                throw new ExcepcionValidacion(
                    'Cada línea debe tener un producto válido y una cantidad entera mayor que cero.',
                    'lineas'
                );
            }

            $acumulada = ($cantidadesPorProducto[$idProducto] ?? 0) + $cantidad;
            if ($acumulada > $maximo) {
                throw new ExcepcionValidacion(
                    'La cantidad solicitada supera el límite permitido.',
                    'lineas'
                );
            }
            $cantidadesPorProducto[$idProducto] = $acumulada;
        }

        return $cantidadesPorProducto;
    }

    /**
     * Bloquea productos por ID ascendente para reducir interbloqueos concurrentes.
     *
     * @param array<int, int> $cantidadesPorProducto
     * @return array<int, array<string, mixed>>
     */
    private function bloquearYValidarStock(array $cantidadesPorProducto): array
    {
        $idsOrdenados = array_keys($cantidadesPorProducto);
        sort($idsOrdenados, SORT_NUMERIC);

        $datosProductos = [];
        foreach ($idsOrdenados as $idProducto) {
            $productoEncontrado = $this->productos->buscarParaBloqueo($idProducto);
            if ($productoEncontrado === null) {
                throw new ExcepcionDominio(
                    'Uno de los productos seleccionados ya no existe. Actualiza la página.'
                );
            }
            if ((int)$productoEncontrado['stock'] < $cantidadesPorProducto[$idProducto]) {
                throw new ExcepcionDominio(
                    'Las existencias cambiaron y no alcanzan para completar la venta. Revisa las cantidades e inténtalo de nuevo.'
                );
            }
            $datosProductos[$idProducto] = $productoEncontrado;
        }

        return $datosProductos;
    }

    /**
     * @param array<int, int> $cantidadesPorProducto
     * @param array<int, array<string, mixed>> $datosProductos
     */
    private function registrarDetallesYDescontarStock(
        int $idFactura,
        array $cantidadesPorProducto,
        array $datosProductos
    ): void {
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
    }

    private function bloquearYValidarFacturaCancelable(int $idFactura): void
    {
        $filaFactura = $this->facturas->buscarParaBloqueo($idFactura);
        if ($filaFactura === null) {
            throw new ExcepcionDominio('No existe esa factura; no se modificó el inventario.');
        }

        $estadoFactura = (string)($filaFactura['estado_factura'] ?? '');
        if ($estadoFactura !== Factura::ESTADO_PAGADO) {
            $mensajeEstado = $estadoFactura === Factura::ESTADO_CANCELADO
                ? 'Esta factura ya está cancelada; no se repuso el inventario otra vez.'
                : 'Solo se pueden cancelar facturas con estado Pagado.';
            throw new ExcepcionDominio($mensajeEstado);
        }

        if (!self::esFechaDeHoy((string)($filaFactura['fecha_factura'] ?? ''))) {
            throw new ExcepcionDominio(
                'Solo se pueden cancelar facturas el mismo día de la venta; no se modificó el inventario.'
            );
        }
    }

    /**
     * @return array<int, int>
     */
    private function agruparCantidadesDetalles(int $idFactura): array
    {
        $detalles = $this->facturas->obtenerDetalles($idFactura);
        $cantidadesPorProducto = [];

        foreach ($detalles as $detalle) {
            if ($detalle instanceof DetalleFactura) {
                $idProducto = $detalle->idProducto();
                $cantidadesPorProducto[$idProducto] = ($cantidadesPorProducto[$idProducto] ?? 0)
                    + $detalle->cantidad();
            }
        }

        if ($cantidadesPorProducto === []) {
            throw new ExcepcionDominio(
                'La factura no tiene detalles; no se puede reponer el inventario.'
            );
        }

        return $cantidadesPorProducto;
    }

    /**
     * @param array<int, int> $cantidadesPorProducto
     */
    private function bloquearYReponerStock(array $cantidadesPorProducto): void
    {
        $idsOrdenados = array_keys($cantidadesPorProducto);
        sort($idsOrdenados, SORT_NUMERIC);

        foreach ($idsOrdenados as $idProducto) {
            if ($this->productos->buscarParaBloqueo($idProducto) === null) {
                throw new ExcepcionDominio(
                    'No se encontró un producto de la factura; no se aplicaron cambios.'
                );
            }
        }

        foreach ($idsOrdenados as $idProducto) {
            if (!$this->productos->reponerStock($idProducto, $cantidadesPorProducto[$idProducto])) {
                throw new ExcepcionDominio(
                    'No se encontró un producto de la factura; no se aplicaron cambios.'
                );
            }
        }
    }

    private function iniciarTransaccionSiDisponible(): bool
    {
        if ($this->bd === null) {
            return false;
        }

        $this->bd->iniciarTransaccion();

        return true;
    }

    private function confirmarTransaccionSiIniciada(bool $transaccionIniciada): void
    {
        if ($transaccionIniciada && $this->bd !== null) {
            $this->bd->confirmar();
        }
    }

    private function revertirTransaccionSegura(bool $transaccionIniciada, string $operacion): void
    {
        if (!$transaccionIniciada || $this->bd === null) {
            return;
        }

        try {
            $this->bd->revertir();
        } catch (Throwable $errorRollback) {
            self::registrarError($operacion, $errorRollback);
        }
    }

    private static function enteroMaximo(): int
    {
        return class_exists(Entorno::class) ? Entorno::ENTERO_MAXIMO : self::ENTERO_MAXIMO_DEFECTO;
    }

    private static function validarId(string $valor): ?int
    {
        if (method_exists(Validador::class, 'id')) {
            return Validador::id($valor);
        }

        return self::validarEntero($valor, 1);
    }

    private static function validarEntero(string $valor, int $minimo): ?int
    {
        if (method_exists(Validador::class, 'entero')) {
            return Validador::entero($valor, $minimo);
        }

        $numero = filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimo, 'max_range' => self::enteroMaximo()],
        ]);

        return $numero === false ? null : (int)$numero;
    }

    private static function longitud(string $valor): int
    {
        if (method_exists(Validador::class, 'longitud')) {
            return Validador::longitud($valor);
        }

        return mb_strlen($valor, 'UTF-8');
    }

    private static function esFechaValida(string $valor): bool
    {
        if (method_exists(Validador::class, 'fecha')) {
            return Validador::fecha($valor);
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }

    private static function esFechaDeHoy(string $fechaHora): bool
    {
        if (method_exists(Formateador::class, 'esFechaDeHoy')) {
            return Formateador::esFechaDeHoy($fechaHora);
        }

        $zona = class_exists(Entorno::class) ? Entorno::ZONA_HORARIA : self::ZONA_HORARIA_DEFECTO;
        $hoy = (new DateTimeImmutable('now', new DateTimeZone($zona)))->format('Y-m-d');

        return substr($fechaHora, 0, 10) === $hoy;
    }

    private static function formatearMonedaCop(string|float|int $valor): string
    {
        if (method_exists(Formateador::class, 'monedaCop')) {
            return Formateador::monedaCop($valor);
        }

        return '$' . number_format((float)$valor, 2, ',', '.') . ' COP';
    }

    private static function registrarError(string $operacion, Throwable $error): void
    {
        if (method_exists(ManejadorErrores::class, 'registrar')) {
            ManejadorErrores::registrar($operacion, $error);
            return;
        }

        if (function_exists('registrarErrorServidor')) {
            registrarErrorServidor($operacion, $error);
            return;
        }

        error_log($operacion . ': ' . $error->getMessage());
    }
}
