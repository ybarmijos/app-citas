<?php

namespace Src\OrientacionMedica\Domain\Enums;

enum ModoEjecucion: string
{
    case Groq = 'groq';
    case Simulado = 'simulado'; // Historical read compatibility only.
    case Deterministico = 'deterministico'; // Historical read compatibility only.
}
