<?php
declare(strict_types=1);

namespace LaUnica\Core;

use RuntimeException;

/**
 * Carga y valida los parámetros de conexión a MySQL/MariaDB.
 * Prioriza las variables de entorno DB_* sobre el archivo privado conexion.local.php.
 */
final class ConfiguracionBD
{
    private const RUTA_LOCAL_DEFECTO = __DIR__ . '/../../php/config/conexion.local.php';

    private readonly string $host;
    private readonly int $puerto;
    private readonly string $baseDatos;
    private readonly string $usuario;
    private readonly string $contrasena;

    public function __construct(
        string $host,
        int $puerto,
        string $baseDatos,
        string $usuario,
        string $contrasena
    ) {
        if ($puerto < 1 || $puerto > 65535) {
            throw new RuntimeException('Puerto de base de datos no válido.');
        }

        foreach ([$host, $baseDatos, $usuario] as $valorObligatorio) {
            if (trim($valorObligatorio) === '') {
                throw new RuntimeException('Valor de configuración no válido.');
            }
        }

        $this->host = $host;
        $this->puerto = $puerto;
        $this->baseDatos = $baseDatos;
        $this->usuario = $usuario;
        $this->contrasena = $contrasena;
    }

    /**
     * Construye la configuración leyendo primero variables DB_* y luego conexion.local.php.
     */
    public static function cargar(?string $rutaLocal = null): self
    {
        $ruta = $rutaLocal ?? self::RUTA_LOCAL_DEFECTO;
        $local = is_file($ruta) ? require $ruta : [];

        if (!is_array($local)) {
            throw new RuntimeException('La configuración local debe devolver un arreglo.');
        }

        $mapa = [
            'host' => ['DB_HOST', '127.0.0.1'],
            'puerto' => ['DB_PORT', 3306],
            'base_datos' => ['DB_DATABASE', 'la_unica'],
            'usuario' => ['DB_USERNAME', 'root'],
            'contrasena' => ['DB_PASSWORD', ''],
        ];

        $config = [];
        foreach ($mapa as $clave => [$variable, $predeterminado]) {
            $valorEntorno = getenv($variable);
            $config[$clave] = $valorEntorno !== false ? $valorEntorno : ($local[$clave] ?? $predeterminado);
        }

        $puerto = filter_var(
            $config['puerto'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]
        );

        if ($puerto === false) {
            throw new RuntimeException('Puerto de base de datos no válido.');
        }

        foreach (['host', 'base_datos', 'usuario', 'contrasena'] as $clave) {
            if (!is_string($config[$clave])) {
                throw new RuntimeException('Valor de configuración no válido.');
            }
        }

        return new self(
            $config['host'],
            $puerto,
            $config['base_datos'],
            $config['usuario'],
            $config['contrasena']
        );
    }

    public function host(): string
    {
        return $this->host;
    }

    public function puerto(): int
    {
        return $this->puerto;
    }

    public function baseDatos(): string
    {
        return $this->baseDatos;
    }

    public function usuario(): string
    {
        return $this->usuario;
    }

    public function contrasena(): string
    {
        return $this->contrasena;
    }
}
