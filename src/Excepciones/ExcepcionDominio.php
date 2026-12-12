<?php
// Excepción para reglas de negocio incumplidas en los servicios.

declare(strict_types=1);

namespace LaUnica\Excepciones;

use DomainException;

class ExcepcionDominio extends DomainException
{
}
