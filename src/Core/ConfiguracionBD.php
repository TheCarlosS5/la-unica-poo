<?php
// Carga y valida los datos de conexión a MySQL/MariaDB.

declare(strict_types=1);

namespace LaUnica\Core;

use RuntimeException;

final class ConfiguracionBD
{
    private const RUTA_LOCAL_DEFECTO = __DIR__ . '/../../php/config/conexion.local.php';

    private string $host;
    private int $puerto;
    private string $baseDatos;
    private string $usuario;
    private string $contrasena;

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

        if (trim($host) === '' || trim($baseDatos) === '' || trim($usuario) === '') {
            throw new RuntimeException('Valor de configuración no válido.');
        }

        $this->host = $host;
        $this->puerto = $puerto;
        $this->baseDatos = $baseDatos;
        $this->usuario = $usuario;
        $this->contrasena = $contrasena;
    }

    public static function cargar(?string $rutaLocal = null): self
    {
        $ruta = $rutaLocal ?? self::RUTA_LOCAL_DEFECTO;
        $local = [];

        if (is_file($ruta)) {
            $local = require $ruta;
            if (!is_array($local)) {
                throw new RuntimeException('La configuración local debe devolver un arreglo.');
            }
        }

        $host = self::leerValor('DB_HOST', $local, 'host', '127.0.0.1');
        $puertoCrudo = self::leerValor('DB_PORT', $local, 'puerto', 3306);
        $baseDatos = self::leerValor('DB_DATABASE', $local, 'base_datos', 'la_unica');
        $usuario = self::leerValor('DB_USERNAME', $local, 'usuario', 'root');
        $contrasena = self::leerValor('DB_PASSWORD', $local, 'contrasena', '');

        $puerto = filter_var(
            $puertoCrudo,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]
        );

        if ($puerto === false) {
            throw new RuntimeException('Puerto de base de datos no válido.');
        }

        if (!is_string($host) || !is_string($baseDatos) || !is_string($usuario) || !is_string($contrasena)) {
            throw new RuntimeException('Valor de configuración no válido.');
        }

        return new self($host, (int)$puerto, $baseDatos, $usuario, $contrasena);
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

    private static function leerValor(string $variableEntorno, array $local, string $clave, mixed $defecto): mixed
    {
        $valorEntorno = getenv($variableEntorno);
        if ($valorEntorno !== false) {
            return $valorEntorno;
        }

        if (array_key_exists($clave, $local)) {
            return $local[$clave];
        }

        return $defecto;
    }
}
