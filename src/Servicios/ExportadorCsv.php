<?php
declare(strict_types=1);

namespace LaUnica\Servicios;

/**
 * Exporta tablas de reportes a CSV en UTF-8 (con BOM) usando punto y coma y protección contra fórmulas.
 */
final class ExportadorCsv
{
    private const BOM_UTF8 = "\xEF\xBB\xBF";
    private const SEPARADOR = ';';
    private const FIN_LINEA = "\r\n";

    /**
     * Si la petición solicita ?formato=csv, envía la descarga y finaliza la ejecución.
     *
     * @param array<int, array<string, string>> $columnas
     * @param array<int, array<string, mixed>> $filas
     */
    public static function exportarSiSolicitado(
        string $nombreArchivo,
        array $columnas,
        array $filas,
        bool $disponible
    ): void {
        if (($_GET['formato'] ?? null) !== 'csv') {
            return;
        }

        if (!$disponible) {
            http_response_code(422);
            exit('El reporte no está disponible con estos filtros.');
        }

        $nombreSeguro = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $nombreArchivo) ?: 'reporte';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombreSeguro . '.csv"');

        $salida = fopen('php://output', 'wb');
        if ($salida === false) {
            http_response_code(500);
            exit('No se pudo generar la descarga CSV.');
        }

        try {
            self::escribirEnFlujo($salida, $columnas, $filas);
        } finally {
            fclose($salida);
        }

        exit;
    }

    /**
     * Genera el contenido CSV completo en memoria (útil para pruebas automatizadas).
     *
     * @param array<int, array<string, string>> $columnas
     * @param array<int, array<string, mixed>> $filas
     */
    public static function construirContenido(array $columnas, array $filas): string
    {
        $flujo = fopen('php://temp', 'w+b');
        if ($flujo === false) {
            return '';
        }

        try {
            self::escribirEnFlujo($flujo, $columnas, $filas);
            rewind($flujo);
            $contenido = stream_get_contents($flujo);

            return $contenido === false ? '' : $contenido;
        } finally {
            fclose($flujo);
        }
    }

    /**
     * Escribe encabezados y filas en un recurso de flujo abierto.
     *
     * @param resource $flujo
     * @param array<int, array<string, string>> $columnas
     * @param array<int, array<string, mixed>> $filas
     */
    public static function escribirEnFlujo($flujo, array $columnas, array $filas): void
    {
        fwrite($flujo, self::BOM_UTF8);
        fputcsv($flujo, array_column($columnas, 'titulo'), self::SEPARADOR, '"', '', self::FIN_LINEA);

        foreach ($filas as $fila) {
            $valores = [];
            foreach ($columnas as $columna) {
                $campo = $columna['campo'] ?? '';
                $tipo = $columna['tipo'] ?? '';
                $valores[] = self::sanitizarCelda((string)($fila[$campo] ?? ''), $tipo);
            }
            fputcsv($flujo, $valores, self::SEPARADOR, '"', '', self::FIN_LINEA);
        }
    }

    /**
     * Normaliza moneda (coma decimal) y protege cadenas que inicien con caracteres de fórmula.
     */
    public static function sanitizarCelda(string $valor, string $tipo = ''): string
    {
        if ($tipo === 'moneda') {
            return str_replace('.', ',', $valor);
        }

        if (preg_match('/^[\p{Z}\s]*[=+\-@\t\r\n]/u', $valor) === 1) {
            // Las hojas de cálculo deben abrir el texto literal sin evaluarlo como fórmula.
            return "'" . $valor;
        }

        return $valor;
    }
}
