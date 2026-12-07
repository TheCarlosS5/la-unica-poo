<?php
declare(strict_types=1);

namespace LaUnica\Excepciones;

use DomainException;

/**
 * Excepción base para reglas de negocio incumplidas en la capa de servicios.
 * Su mensaje está pensado para mostrarse de forma controlada al operador.
 */
class ExcepcionDominio extends DomainException
{
}
