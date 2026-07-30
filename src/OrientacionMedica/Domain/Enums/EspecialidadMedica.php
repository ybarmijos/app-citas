<?php

namespace Src\OrientacionMedica\Domain\Enums;

enum EspecialidadMedica: string
{
    case MedicinaGeneral = 'medicina_general';
    case Pediatria = 'pediatria';
    case Ginecologia = 'ginecologia';
    case Cardiologia = 'cardiologia';
    case Dermatologia = 'dermatologia';
    case Traumatologia = 'traumatologia';
    case Odontologia = 'odontologia';
    case Psicologia = 'psicologia';
    case Emergencia = 'emergencia';
}
