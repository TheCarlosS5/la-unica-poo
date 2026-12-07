<?php
declare(strict_types=1);

namespace LaUnica\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Escape seguro de HTML, formato monetario COP y utilidades de fecha de negocio.
 */
final class Formateador
{
    /**
     * Codifica cualquier valor como texto HTML seguro en UTF-8.
     */
    public static function escapar(mixed $valor): string
    {
        return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Formatea un importe numérico con separadores colombianos y sufijo COP.
     */
    public static function monedaCop(mixed $valor): string
    {
        return '$' . number_format((float)$valor, 2, ',', '.') . ' COP';
    }

    /**
     * Comprueba si una fecha/hora (YYYY-MM-DD...) corresponde al día actual en America/Bogota.
     */
    public static function esFechaDeHoy(string $fechaHora): bool
    {
        $hoy = (new DateTimeImmutable('now', new DateTimeZone(Entorno::ZONA_HORARIA)))->format('Y-m-d');

        return substr($fechaHora, 0, 10) === $hoy;
    }
}
