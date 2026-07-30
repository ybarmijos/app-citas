<?php

namespace Src\OrientacionMedica\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\OrientacionMedica\Domain\Entities\EvaluacionSintomas;

class EvaluacionSintomasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var EvaluacionSintomas $evaluacion */
        $evaluacion = $this->resource;
        $entrada = $evaluacion->entrada();

        return [
            'id' => $evaluacion->id(),
            'estado' => $evaluacion->estado()->value,
            'modoEjecucion' => $evaluacion->modoEjecucion()?->value,
            'entrada' => [
                'edad' => $entrada->edad(),
                'genero' => $entrada->genero(),
                'sintomasPrincipales' => $entrada->sintomasPrincipales(),
                'duracion' => [
                    'cantidad' => $entrada->duracionCantidad(),
                    'unidad' => $entrada->duracionUnidad(),
                ],
                'nivelDolor' => $entrada->nivelDolor(),
                'tieneFiebre' => $entrada->tieneFiebre(),
                'dificultadRespiratoria' => $entrada->dificultadRespiratoria(),
                'dolorToracico' => $entrada->dolorToracico(),
                'antecedentesRelevantes' => $entrada->antecedentesRelevantes(),
                'urgenciaPercibida' => $entrada->urgenciaPercibida()->value,
                'observaciones' => $entrada->observaciones(),
            ],
            'especialidad' => $evaluacion->especialidad()?->value,
            'prioridad' => $evaluacion->prioridad()?->value,
            'motivoBreve' => $evaluacion->motivoBreve(),
            'advertencia' => $evaluacion->advertencia(),
            'codigosAlerta' => $evaluacion->codigosAlerta(),
            'versionReglasSeguridad' => $evaluacion->versionReglasSeguridad(),
            'iniciadaEn' => $evaluacion->iniciadaEn()->format(DATE_ATOM),
            'finalizadaEn' => $evaluacion->finalizadaEn()?->format(DATE_ATOM),
            'creadaEn' => $evaluacion->creadaEn()?->format(DATE_ATOM),
        ];
    }
}
