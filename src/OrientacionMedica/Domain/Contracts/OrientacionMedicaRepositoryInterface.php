<?php

namespace Src\OrientacionMedica\Domain\Contracts;

use Src\OrientacionMedica\Domain\Entities\EvaluacionSintomas;
use Src\OrientacionMedica\Domain\Entities\LlamadaProveedorIa;

interface OrientacionMedicaRepositoryInterface
{
    public function guardar(EvaluacionSintomas $evaluacion): void;

    public function actualizar(EvaluacionSintomas $evaluacion): void;

    public function buscarPorId(string $id): ?EvaluacionSintomas;

    public function registrarLlamada(LlamadaProveedorIa $llamada): void;
}
