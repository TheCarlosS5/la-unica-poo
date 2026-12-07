<?php
declare(strict_types=1);

namespace LaUnica\Core;

/**
 * Pagina consultas SQL en bloques de 25 filas y renderiza controles conservando filtros.
 */
final class Paginador
{
    public const FILAS_POR_PAGINA = 25;

    public function __construct(private ConexionBD $bd)
    {
    }

    /**
     * Ejecuta una consulta paginada y devuelve filas, total, página actual y total de páginas.
     *
     * @param array<int, mixed> $parametros
     * @return array{filas: array<int, array<string, mixed>>, total: int, pagina: int, paginas: int}
     */
    public function consultarPagina(
        string $sql,
        string $tipos = '',
        array $parametros = [],
        int $paginaSolicitada = 1
    ): array {
        $conteo = $this->bd->preparar('SELECT COUNT(*) AS total FROM (' . $sql . ') AS listado');
        try {
            if ($tipos !== '') {
                $conteo->bind_param($tipos, ...$parametros);
            }
            $conteo->execute();
            $filaConteo = $conteo->get_result()->fetch_assoc();
            $total = (int)($filaConteo['total'] ?? 0);
        } finally {
            $conteo->close();
        }

        $paginas = max(1, (int)ceil($total / self::FILAS_POR_PAGINA));
        $pagina = min(max(1, $paginaSolicitada), $paginas);
        $offset = ($pagina - 1) * self::FILAS_POR_PAGINA;

        $consulta = $this->bd->preparar($sql . ' LIMIT ' . self::FILAS_POR_PAGINA . ' OFFSET ' . $offset);
        try {
            if ($tipos !== '') {
                $consulta->bind_param($tipos, ...$parametros);
            }
            $consulta->execute();
            $filas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $consulta->close();
        }

        return [
            'filas' => $filas,
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
        ];
    }

    /**
     * Genera el bloque HTML de navegación entre páginas preservando los filtros buscar y fecha.
     *
     * @param array{total: int, pagina: int, paginas: int}|null $datos
     * @param array<string, mixed> $filtrosGet
     */
    public static function renderizar(?array $datos, array $filtrosGet = []): string
    {
        if (!$datos) {
            return '';
        }

        $filtros = [];
        foreach (['buscar', 'fecha'] as $campo) {
            if (isset($filtrosGet[$campo]) && is_string($filtrosGet[$campo])) {
                $valor = trim($filtrosGet[$campo]);
                if ($valor !== '') {
                    $filtros[$campo] = $valor;
                }
            }
        }

        $html = '<nav class="paginacion" aria-label="Páginas del listado"><span>'
            . (int)$datos['total']
            . ' registros · Página '
            . (int)$datos['pagina']
            . ' de '
            . (int)$datos['paginas']
            . '</span>';

        foreach ([-1 => 'Anterior', 1 => 'Siguiente'] as $salto => $etiqueta) {
            $destino = (int)$datos['pagina'] + $salto;
            if ($destino >= 1 && $destino <= (int)$datos['paginas']) {
                $query = http_build_query($filtros + ['pagina' => $destino]);
                $html .= '<a class="boton secundario" href="?' . self::escapar($query) . '">' . $etiqueta . '</a>';
            }
        }

        return $html . '</nav>';
    }

    private static function escapar(string $valor): string
    {
        if (class_exists(Formateador::class)) {
            return Formateador::escapar($valor);
        }

        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
