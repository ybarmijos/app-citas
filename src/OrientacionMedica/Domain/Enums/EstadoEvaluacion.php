<?php

namespace Src\OrientacionMedica\Domain\Enums;

enum EstadoEvaluacion: string
{
    case Procesando = 'procesando';
    case Completada = 'completada';
    case Fallida = 'fallida';
}
