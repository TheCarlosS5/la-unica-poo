<?php
// Excepción de validación asociada opcionalmente a un campo del formulario.

declare(strict_types=1);

namespace LaUnica\Excepciones;

use Throwable;

final class ExcepcionValidacion extends ExcepcionDominio
{
    private string $campo;

    public function __construct(
        string $mensaje,
        string $campo = '',
        int $codigo = 0,
        ?Throwable $previa = null
    ) {
        parent::__construct($mensaje, $codigo, $previa);
        $this->campo = $campo;
    }

    public function campo(): string
    {
        return $this->campo;
    }
}
