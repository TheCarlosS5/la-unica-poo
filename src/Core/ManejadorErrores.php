<?php
// Registra errores técnicos en logs/errores.log y muestra una página de error segura.

declare(strict_types=1);

namespace LaUnica\Core;

use ErrorException;
use Throwable;

final class ManejadorErrores
{
    public static function registrarHandlersGlobales(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        set_exception_handler(function (Throwable $error): void {
            self::registrar('error_no_controlado', $error);
            self::mostrarPaginaError(
                'Ocurrió un error inesperado',
                'La operación no se pudo completar. Consulta al responsable del proyecto.'
            );
        });

        set_error_handler(function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
            if ((error_reporting() & $nivel) === 0) {
                return false;
            }

            $excepcion = new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
            self::registrar('aviso_php', $excepcion);

            return true;
        });

        register_shutdown_function(function (): void {
            $error = error_get_last();
            $tiposFatales = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];

            if ($error !== null && in_array($error['type'], $tiposFatales, true)) {
                $excepcion = new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
                self::registrar('error_fatal', $excepcion);
                self::mostrarPaginaError(
                    'Ocurrió un error inesperado',
                    'La operación no se pudo completar. Consulta al responsable del proyecto.'
                );
            }
        });
    }

    public static function registrar(string $operacion, Throwable $error, ?string $rutaLog = null): void
    {
        Entorno::inicializar();

        $registro = [
            'fecha' => date('Y-m-d H:i:s'),
            'operacion' => $operacion,
            'tipo' => get_class($error),
            'codigo' => $error->getCode(),
            'mensaje' => $error->getMessage(),
            'ubicacion' => basename($error->getFile()) . ':' . $error->getLine(),
            'pagina' => (string)($_SERVER['SCRIPT_NAME'] ?? ''),
        ];

        $linea = json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        $destino = $rutaLog ?? Entorno::RUTA_LOG_ERRORES;
        $carpeta = dirname($destino);

        if (!is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }

        $guardado = @file_put_contents($destino, $linea, FILE_APPEND | LOCK_EX);
        if ($guardado === false) {
            error_log('[' . $operacion . '] ' . $error->getMessage());
        }
    }

    public static function mostrarPaginaError(string $titulo, string $mensaje): void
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
            . '.caja-error h1{color:#c0392b;margin-top:0}</style></head><body>'
            . $caja . '</body></html>';
        exit;
    }
}
