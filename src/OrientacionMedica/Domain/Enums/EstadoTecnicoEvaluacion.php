<?php

namespace Src\OrientacionMedica\Domain\Enums;

enum EstadoTecnicoEvaluacion: string
{
    case Iniciada = 'iniciada';
    case ReglaSeguridad = 'regla_seguridad'; // Historical read compatibility only.
    case GroqExitosa = 'groq_exitosa';
    case FallbackSimulado = 'fallback_simulado'; // Historical read compatibility only.
    case SimulacionConfigurada = 'simulacion_configurada'; // Historical read compatibility only.
    case Fallida = 'fallida';
}
