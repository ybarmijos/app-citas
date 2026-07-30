<?php

namespace Src\OrientacionMedica\Domain\Enums;

enum EstadoLlamadaProveedor: string
{
    case Exitosa = 'exitosa';
    case Fallida = 'fallida';
}
