<?php

namespace Src\OrientacionMedica\Infrastructure\Repositories;

use Src\OrientacionMedica\Domain\Contracts\OrientacionMedicaRepositoryInterface;
use Src\OrientacionMedica\Domain\Entities\EvaluacionSintomas;
use Src\OrientacionMedica\Domain\Entities\LlamadaProveedorIa;
use Src\OrientacionMedica\Infrastructure\Mappers\EvaluacionSintomasMapper;
use Src\OrientacionMedica\Infrastructure\Models\EvaluacionSintomasEloquentModel;
use Src\OrientacionMedica\Infrastructure\Models\LlamadaProveedorIaEloquentModel;

final class EloquentOrientacionMedicaRepository implements OrientacionMedicaRepositoryInterface
{
    public function guardar(EvaluacionSintomas $evaluacion): void
    {
        EvaluacionSintomasEloquentModel::create(EvaluacionSintomasMapper::aPersistencia($evaluacion));
    }

    public function actualizar(EvaluacionSintomas $evaluacion): void
    {
        EvaluacionSintomasEloquentModel::query()
            ->whereKey($evaluacion->id())
            ->update(EvaluacionSintomasMapper::aPersistencia($evaluacion));
    }

    public function buscarPorId(string $id): ?EvaluacionSintomas
    {
        $modelo = EvaluacionSintomasEloquentModel::query()->find($id);

        return $modelo ? EvaluacionSintomasMapper::aDominio($modelo) : null;
    }

    public function registrarLlamada(LlamadaProveedorIa $llamada): void
    {
        $resultado = $llamada->resultado();

        LlamadaProveedorIaEloquentModel::create([
            'id' => $llamada->id(),
            'evaluacion_sintomas_id' => $llamada->evaluacionSintomasId(),
            'numero_intento' => $llamada->numeroIntento(),
            'proveedor' => $resultado->proveedor()->value,
            'modelo' => $resultado->modelo(),
            'estado' => $resultado->estado()->value,
            'http_status' => $resultado->httpStatus(),
            'proveedor_request_id' => $resultado->proveedorRequestId(),
            'latencia_ms' => $resultado->latenciaMs(),
            'tokens_entrada' => $resultado->tokensEntrada(),
            'tokens_salida' => $resultado->tokensSalida(),
            'tokens_totales' => $resultado->tokensTotales(),
            'retry_after_segundos' => $resultado->retryAfterSegundos(),
            'solicitudes_restantes' => $resultado->solicitudesRestantes(),
            'tokens_restantes' => $resultado->tokensRestantes(),
            'version_prompt' => $resultado->versionPrompt(),
            'version_esquema' => $resultado->versionEsquema(),
            'hash_solicitud' => $resultado->hashSolicitud(),
            'hash_respuesta' => $resultado->hashRespuesta(),
            'codigo_error' => $resultado->codigoError(),
            'iniciada_en' => $resultado->iniciadaEn(),
            'finalizada_en' => $resultado->finalizadaEn(),
        ]);
    }
}
