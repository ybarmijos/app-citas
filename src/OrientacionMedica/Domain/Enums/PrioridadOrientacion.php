<?php

namespace Src\OrientacionMedica\Domain\Enums;

enum PrioridadOrientacion: string
{
    case Baja = 'baja';
    case Media = 'media';
    case Alta = 'alta';
    case Emergencia = 'emergencia';
}
