<?php
declare(strict_types=1);

namespace LaUnica\Excepciones;

use Throwable;

/**
 * Excepción de validación de entrada asociada opcionalmente a un campo puntual de formulario.
 */
final class ExcepcionValidacion extends ExcepcionDominio
{
    public function __construct(
        string $mensaje,
        private readonly string $campo = '',
        int $codigo = 0,
        ?Throwable $previa = null
    ) {
        parent::__construct($mensaje, $codigo, $previa);
    }

    public function campo(): string
    {
        return $this->campo;
    }
}
