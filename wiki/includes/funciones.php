<?php
// Utilidades de la wiki para cargar páginas, armar el índice y buscar texto.

if (!function_exists('h')) {
    function h($valor)
    {
        return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function buscarPaginaWiki(array $catalogo, $clave)
{
    foreach ($catalogo as $seccion => $paginas) {
        if (isset($paginas[$clave])) {
            $datos = $paginas[$clave];
            $datos['clave'] = $clave;
            $datos['seccion'] = $seccion;
            return $datos;
        }
    }

    return null;
}

function listaPaginasWiki(array $catalogo)
{
    $lista = [];
    foreach ($catalogo as $seccion => $paginas) {
        foreach ($paginas as $clave => $pagina) {
            $pagina['clave'] = $clave;
            $pagina['seccion'] = $seccion;
            $lista[] = $pagina;
        }
    }

    return $lista;
}

function paginasVecinasWiki(array $catalogo, $clave)
{
    $lista = listaPaginasWiki($catalogo);
    $posicion = -1;

    foreach ($lista as $indice => $pagina) {
        if ($pagina['clave'] === $clave) {
            $posicion = $indice;
            break;
        }
    }

    $anterior = null;
    $siguiente = null;

    if ($posicion > 0) {
        $anterior = $lista[$posicion - 1];
    }
    if ($posicion >= 0 && $posicion < count($lista) - 1) {
        $siguiente = $lista[$posicion + 1];
    }

    return [
        'anterior' => $anterior,
        'siguiente' => $siguiente,
    ];
}

function cargarPaginaWiki($clave)
{
    $ruta = __DIR__ . '/../paginas/' . $clave . '.php';
    if (!is_file($ruta)) {
        return '';
    }

    ob_start();
    include $ruta;
    return (string)ob_get_clean();
}

function indicePaginaWiki($html)
{
    $indice = [];
    if (preg_match_all('#<h([23]) id="([^"]+)">(.*?)</h\1>#s', $html, $coincidencias, PREG_SET_ORDER)) {
        foreach ($coincidencias as $titulo) {
            $indice[] = [
                'nivel' => (int)$titulo[1],
                'id' => html_entity_decode($titulo[2], ENT_QUOTES, 'UTF-8'),
                'texto' => trim(html_entity_decode(strip_tags($titulo[3]), ENT_QUOTES, 'UTF-8')),
            ];
        }
    }

    return $indice;
}

function normalizarTextoWiki($texto)
{
    $texto = mb_strtolower((string)$texto, 'UTF-8');
    $reemplazos = [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ü' => 'u',
        'ñ' => 'n',
    ];

    return strtr($texto, $reemplazos);
}

function buscarEnWiki(array $catalogo, $termino)
{
    $buscado = normalizarTextoWiki(trim($termino));
    if ($buscado === '') {
        return [];
    }

    $resultados = [];
    foreach (listaPaginasWiki($catalogo) as $pagina) {
        $html = cargarPaginaWiki($pagina['clave']);
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        $normalizado = normalizarTextoWiki($texto);

        $apariciones = substr_count($normalizado, $buscado);
        $cabecera = normalizarTextoWiki($pagina['titulo'] . ' ' . $pagina['descripcion']);
        $enTitulo = strpos($cabecera, $buscado) !== false;

        if ($apariciones === 0 && !$enTitulo) {
            continue;
        }

        $fragmento = $pagina['descripcion'];
        $posicion = mb_strpos($normalizado, $buscado, 0, 'UTF-8');
        if ($posicion !== false) {
            $inicio = $posicion - 70;
            if ($inicio < 0) {
                $inicio = 0;
            }
            $prefijo = $inicio > 0 ? '…' : '';
            $fragmento = $prefijo . mb_substr($texto, $inicio, 160, 'UTF-8') . '…';
        }

        $puntaje = $apariciones;
        if ($enTitulo) {
            $puntaje += 10;
        }

        $pagina['fragmento'] = $fragmento;
        $pagina['puntaje'] = $puntaje;
        $resultados[] = $pagina;
    }

    usort($resultados, function (array $a, array $b): int {
        return $b['puntaje'] - $a['puntaje'];
    });

    return $resultados;
}

function resaltarTerminoWiki($fragmento, $termino)
{
    $buscado = normalizarTextoWiki(trim($termino));
    $normalizado = normalizarTextoWiki($fragmento);
    $largo = mb_strlen($buscado, 'UTF-8');

    if ($largo === 0) {
        return h($fragmento);
    }

    $salida = '';
    $desde = 0;

    while (($posicion = mb_strpos($normalizado, $buscado, $desde, 'UTF-8')) !== false) {
        $antes = mb_substr($fragmento, $desde, $posicion - $desde, 'UTF-8');
        $coincidencia = mb_substr($fragmento, $posicion, $largo, 'UTF-8');
        $salida .= h($antes) . '<mark>' . h($coincidencia) . '</mark>';
        $desde = $posicion + $largo;
    }

    return $salida . h(mb_substr($fragmento, $desde, null, 'UTF-8'));
}
