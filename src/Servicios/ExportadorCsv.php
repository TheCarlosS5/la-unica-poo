<?php
// Exporta tablas de reportes a archivos CSV seguros para hojas de cálculo.

declare(strict_types=1);

namespace LaUnica\Servicios;

final class ExportadorCsv
{
    private const BOM_UTF8 = "\xEF\xBB\xBF";
    private const SEPARADOR = ';';
    private const FIN_LINEA = "\r\n";

    public static function exportarSiSolicitado(
        string $nombreArchivo,
        array $columnas,
        array $filas,
        bool $disponible
    ): void {
        if (($_GET['formato'] ?? '') !== 'csv') {
            return;
        }

        if (!$disponible) {
            http_response_code(422);
            exit('El reporte no está disponible con estos filtros.');
        }

        $nombreSeguro = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $nombreArchivo);
        if ($nombreSeguro === null || $nombreSeguro === '') {
            $nombreSeguro = 'reporte';
        }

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

    public static function escribirEnFlujo($flujo, array $columnas, array $filas): void
    {
        fwrite($flujo, self::BOM_UTF8);

        $encabezados = [];
        foreach ($columnas as $columna) {
            $encabezados[] = $columna['titulo'];
        }
        fputcsv($flujo, $encabezados, self::SEPARADOR, '"', '', self::FIN_LINEA);

        foreach ($filas as $fila) {
            $valores = [];
            foreach ($columnas as $columna) {
                $campo = $columna['campo'] ?? '';
                $tipo = $columna['tipo'] ?? '';
                $valorTexto = (string)($fila[$campo] ?? '');
                $valores[] = self::sanitizarCelda($valorTexto, $tipo);
            }
            fputcsv($flujo, $valores, self::SEPARADOR, '"', '', self::FIN_LINEA);
        }
    }

    public static function sanitizarCelda(string $valor, string $tipo = ''): string
    {
        if ($tipo === 'moneda') {
            return str_replace('.', ',', $valor);
        }

        if ($valor === '') {
            return '';
        }

        $primerCaracter = $valor[0];
        if (in_array($primerCaracter, ["\t", "\r", "\n"], true)) {
            return "'" . $valor;
        }

        $sinEspacios = ltrim($valor);
        if ($sinEspacios !== '' && in_array($sinEspacios[0], ['=', '+', '-', '@'], true)) {
            return "'" . $valor;
        }

        return $valor;
    }
}
