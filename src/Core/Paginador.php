<?php
// Paginación de consultas SQL en bloques de 25 registros y navegación HTML.

declare(strict_types=1);

namespace LaUnica\Core;

final class Paginador
{
    public const FILAS_POR_PAGINA = 25;

    private ConexionBD $bd;

    public function __construct(ConexionBD $bd)
    {
        $this->bd = $bd;
    }

    public function consultarPagina(
        string $sql,
        string $tipos = '',
        array $parametros = [],
        int $paginaSolicitada = 1
    ): array {
        $total = $this->contarRegistros($sql, $tipos, $parametros);
        $paginas = (int)ceil($total / self::FILAS_POR_PAGINA);
        if ($paginas < 1) {
            $paginas = 1;
        }

        $pagina = $paginaSolicitada;
        if ($pagina < 1) {
            $pagina = 1;
        }
        if ($pagina > $paginas) {
            $pagina = $paginas;
        }

        $offset = ($pagina - 1) * self::FILAS_POR_PAGINA;
        $sqlPaginado = $sql . ' LIMIT ' . self::FILAS_POR_PAGINA . ' OFFSET ' . $offset;
        $consulta = $this->bd->preparar($sqlPaginado);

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

    public static function renderizar(?array $datos, array $filtrosGet = []): string
    {
        if ($datos === null) {
            return '';
        }

        $total = (int)$datos['total'];
        $pagina = (int)$datos['pagina'];
        $paginas = (int)$datos['paginas'];

        $filtros = [];
        $buscar = Validador::leerTexto($filtrosGet, 'buscar');
        if ($buscar !== '') {
            $filtros['buscar'] = $buscar;
        }
        $fecha = Validador::leerTexto($filtrosGet, 'fecha');
        if ($fecha !== '') {
            $filtros['fecha'] = $fecha;
        }

        $html = '<nav class="paginacion" aria-label="Páginas del listado">';
        $html .= '<span>' . $total . ' registros · Página ' . $pagina . ' de ' . $paginas . '</span>';

        if ($pagina > 1) {
            $parametrosAnterior = $filtros;
            $parametrosAnterior['pagina'] = $pagina - 1;
            $urlAnterior = http_build_query($parametrosAnterior);
            $html .= '<a class="boton secundario" href="?' . Formateador::escapar($urlAnterior) . '">Anterior</a>';
        }

        if ($pagina < $paginas) {
            $parametrosSiguiente = $filtros;
            $parametrosSiguiente['pagina'] = $pagina + 1;
            $urlSiguiente = http_build_query($parametrosSiguiente);
            $html .= '<a class="boton secundario" href="?' . Formateador::escapar($urlSiguiente) . '">Siguiente</a>';
        }

        $html .= '</nav>';

        return $html;
    }

    private function contarRegistros(string $sql, string $tipos, array $parametros): int
    {
        $sqlConteo = 'SELECT COUNT(*) AS total FROM (' . $sql . ') AS listado';
        $conteo = $this->bd->preparar($sqlConteo);

        try {
            if ($tipos !== '') {
                $conteo->bind_param($tipos, ...$parametros);
            }
            $conteo->execute();
            $fila = $conteo->get_result()->fetch_assoc();

            return (int)($fila['total'] ?? 0);
        } finally {
            $conteo->close();
        }
    }
}
