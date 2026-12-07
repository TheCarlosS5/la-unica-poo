<?php
declare(strict_types=1);

namespace LaUnica\Core;

use ErrorException;
use Throwable;

/**
 * Registro de diagnóstico técnico en JSON y página de error segura sin exposición interna.
 */
final class ManejadorErrores
{
    /**
     * Activa manejadores globales de excepciones, avisos y errores fatales ocultando detalles al cliente.
     */
    public static function registrarHandlersGlobales(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        set_exception_handler(static function (Throwable $error): void {
            self::registrar('error_no_controlado', $error);
            self::mostrarPaginaError(
                'Ocurrió un error inesperado',
                'La operación no se pudo completar. Consulta al responsable del proyecto.'
            );
        });

        set_error_handler(static function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
            if (!(error_reporting() & $nivel)) {
                return false;
            }

            self::registrar('aviso_php', new ErrorException($mensaje, 0, $nivel, $archivo, $linea));

            return true;
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::registrar(
                    'error_fatal',
                    new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line'])
                );
                self::mostrarPaginaError(
                    'Ocurrió un error inesperado',
                    'La operación no se pudo completar. Consulta al responsable del proyecto.'
                );
            }
        });
    }

    /**
     * Guarda el detalle técnico de una excepción en formato JSON (una línea por registro).
     */
    public static function registrar(string $operacion, Throwable $error, ?string $rutaLog = null): void
    {
        Entorno::inicializar();

        $registro = [
            'fecha' => date('Y-m-d H:i:s'),
            'operacion' => $operacion,
            'tipo' => $error::class,
            'codigo' => $error->getCode(),
            'mensaje' => $error->getMessage(),
            'ubicacion' => basename($error->getFile()) . ':' . $error->getLine(),
            'pagina' => (string)($_SERVER['SCRIPT_NAME'] ?? ''),
        ];

        $linea = json_encode(
            $registro,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        ) . PHP_EOL;

        $destino = $rutaLog ?? Entorno::RUTA_LOG_ERRORES;
        $carpeta = dirname($destino);
        if (!is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }

        if (@file_put_contents($destino, $linea, FILE_APPEND | LOCK_EX) === false) {
            error_log('[' . $operacion . '] ' . $error->getMessage());
        }
    }

    /**
     * Renderiza una respuesta HTTP 500 amigable y finaliza la ejecución.
     */
    public static function mostrarPaginaError(string $titulo, string $mensaje): never
    {
        $tituloSeguro = Formateador::escapar($titulo);
        $mensajeSeguro = Formateador::escapar($mensaje);
        $caja = '<div class="caja-error"><h1>' . $tituloSeguro . '</h1><p>' . $mensajeSeguro . '</p></div>';

        if (headers_sent()) {
            echo $caja;
            exit;
        }

        http_response_code(500);
        echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>' . $tituloSeguro . ' · La Única</title>'
            . '<style>body{font-family:sans-serif;background:#fbf7ec;color:#222;padding:2rem}'
            . '.caja-error{max-width:640px;margin:auto;background:#fff;border:2px solid #c0392b;border-radius:8px;padding:1.5rem}'
            . '.caja-error h1{color:#c0392b;margin-top:0}code{background:#f3f3f3;padding:2px 6px;border-radius:4px}'
            . 'dl{display:grid;grid-template-columns:max-content 1fr;gap:.3rem 1rem}dt{font-weight:bold}</style></head><body>'
            . $caja . '</body></html>';
        exit;
    }
}
