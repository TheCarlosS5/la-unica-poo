<?php
declare(strict_types=1);

namespace LaUnica\Repositorios;

/**
 * Contrato segregado (ISP) para las consultas y procedimientos almacenados de reportes.
 */
interface ReporteRepositorioInterface
{
    /**
     * Ejecuta el procedimiento reporte_ventas_por_fecha en un rango opcional.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ventasPorFecha(?string $desde, ?string $hasta): array;

    /**
     * Ejecuta el procedimiento reporte_ventas_por_periodo agrupado por día, semana, mes o año.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ventasPorPeriodo(string $desde, string $hasta, string $agrupacion): array;

    /**
     * Ejecuta el procedimiento reporte_unidades_vendidas en un rango opcional.
     *
     * @return array<int, array<string, mixed>>
     */
    public function unidadesVendidas(?string $desde, ?string $hasta): array;

    /**
     * Ejecuta el procedimiento reporte_existencias ordenado por stock ascendente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function existencias(): array;

    /**
     * Ejecuta una consulta auxiliar del catálogo de reportes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function consultarReporteCatalogo(string $clave): array;
}
