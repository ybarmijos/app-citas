<?php

namespace Src\OrientacionMedica\Infrastructure\Mappers;

use DateTimeImmutable;
use Src\OrientacionMedica\Domain\Entities\EvaluacionSintomas;
use Src\OrientacionMedica\Domain\ValueObjects\EntradaSintomas;
use Src\OrientacionMedica\Infrastructure\Models\EvaluacionSintomasEloquentModel;

final class EvaluacionSintomasMapper
{
    public static function aPersistencia(EvaluacionSintomas $evaluacion): array
    {
        $entrada = $evaluacion->entrada();

        return [
            'id' => $evaluacion->id(),
            'usuario_solicitante_id' => $evaluacion->usuarioSolicitanteId(),
            'edad' => $entrada->edad(),
            'genero' => $entrada->genero(),
            'sintomas_principales' => $entrada->sintomasPrincipales(),
            'duracion_cantidad' => $entrada->duracionCantidad(),
            'duracion_unidad' => $entrada->duracionUnidad(),
            'nivel_dolor' => $entrada->nivelDolor(),
            'tiene_fiebre' => $entrada->tieneFiebre(),
            'dificultad_respiratoria' => $entrada->dificultadRespiratoria(),
            'dolor_toracico' => $entrada->dolorToracico(),
            'antecedentes_relevantes' => $entrada->antecedentesRelevantes(),
            'urgencia_percibida' => $entrada->urgenciaPercibida()->value,
            'observaciones' => $entrada->observaciones(),
            'estado' => $evaluacion->estado()->value,
            'estado_tecnico' => $evaluacion->estadoTecnico()->value,
            'modo_ejecucion' => $evaluacion->modoEjecucion()?->value,
            'codigo_especialidad' => $evaluacion->especialidad()?->value,
            'prioridad' => $evaluacion->prioridad()?->value,
            'motivo_breve' => $evaluacion->motivoBreve(),
            'advertencia' => $evaluacion->advertencia(),
            'codigos_alerta' => $evaluacion->codigosAlerta(),
            'version_reglas_seguridad' => $evaluacion->versionReglasSeguridad(),
            'codigo_fallo' => $evaluacion->codigoFallo(),
            'iniciada_en' => $evaluacion->iniciadaEn(),
            'finalizada_en' => $evaluacion->finalizadaEn(),
        ];
    }

    public static function aDominio(EvaluacionSintomasEloquentModel $modelo): EvaluacionSintomas
    {
        return EvaluacionSintomas::reconstituir(
            id: $modelo->id,
            usuarioSolicitanteId: $modelo->usuario_solicitante_id,
            entrada: EntradaSintomas::desdeArray([
                'edad' => $modelo->edad,
                'genero' => $modelo->genero,
                'sintomas_principales' => $modelo->sintomas_principales,
                'duracion_cantidad' => $modelo->duracion_cantidad,
                'duracion_unidad' => $modelo->duracion_unidad,
                'nivel_dolor' => $modelo->nivel_dolor,
                'tiene_fiebre' => $modelo->tiene_fiebre,
                'dificultad_respiratoria' => $modelo->dificultad_respiratoria,
                'dolor_toracico' => $modelo->dolor_toracico,
                'antecedentes_relevantes' => $modelo->antecedentes_relevantes,
                'urgencia_percibida' => $modelo->urgencia_percibida,
                'observaciones' => $modelo->observaciones,
            ]),
            estado: $modelo->estado,
            estadoTecnico: $modelo->estado_tecnico,
            modoEjecucion: $modelo->modo_ejecucion,
            especialidad: $modelo->codigo_especialidad,
            prioridad: $modelo->prioridad,
            motivoBreve: $modelo->motivo_breve,
            advertencia: $modelo->advertencia,
            codigosAlerta: $modelo->codigos_alerta,
            versionReglasSeguridad: $modelo->version_reglas_seguridad,
            codigoFallo: $modelo->codigo_fallo,
            iniciadaEn: DateTimeImmutable::createFromInterface($modelo->iniciada_en),
            finalizadaEn: $modelo->finalizada_en
                ? DateTimeImmutable::createFromInterface($modelo->finalizada_en)
                : null,
            creadaEn: $modelo->created_at ? DateTimeImmutable::createFromInterface($modelo->created_at) : null,
            actualizadaEn: $modelo->updated_at ? DateTimeImmutable::createFromInterface($modelo->updated_at) : null,
        );
    }
}
