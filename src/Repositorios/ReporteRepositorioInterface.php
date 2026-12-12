<?php
// Contrato de consultas y procedimientos almacenados para reportes.

declare(strict_types=1);

namespace LaUnica\Repositorios;

interface ReporteRepositorioInterface
{
    public function ventasPorFecha(?string $desde, ?string $hasta): array;

    public function ventasPorPeriodo(string $desde, string $hasta, string $agrupacion): array;

    public function unidadesVendidas(?string $desde, ?string $hasta): array;

    public function existencias(): array;

    public function consultarReporteCatalogo(string $clave): array;
}
