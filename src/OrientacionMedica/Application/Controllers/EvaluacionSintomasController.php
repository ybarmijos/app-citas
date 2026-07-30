<?php

namespace Src\OrientacionMedica\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\OrientacionMedica\Application\Actions\GenerarOrientacionMedicaAction;
use Src\OrientacionMedica\Domain\Contracts\OrientacionMedicaRepositoryInterface;
use Src\OrientacionMedica\Domain\Enums\EstadoEvaluacion;
use Src\OrientacionMedica\Infrastructure\Requests\StoreEvaluacionSintomasRequest;
use Src\OrientacionMedica\Infrastructure\Resources\EvaluacionSintomasResource;
use Throwable;

class EvaluacionSintomasController extends Controller
{
    public function __construct(
        private readonly GenerarOrientacionMedicaAction $generarOrientacion,
        private readonly OrientacionMedicaRepositoryInterface $repositorio,
    ) {}

    public function store(StoreEvaluacionSintomasRequest $request): JsonResponse
    {
        try {
            $evaluacion = $this->generarOrientacion->ejecutar(
                datos: $request->validated(),
                usuarioSolicitanteId: $request->user()?->getAuthIdentifier(),
            );
        } catch (Throwable) {
            return response()->json([
                'message' => 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.',
            ], 503);
        }

        if ($evaluacion->estado() === EstadoEvaluacion::Fallida) {
            return response()->json([
                'message' => 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.',
            ], 503);
        }

        return (new EvaluacionSintomasResource($evaluacion))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, string $id): EvaluacionSintomasResource|JsonResponse
    {
        try {
            $evaluacion = $this->repositorio->buscarPorId($id);
        } catch (Throwable) {
            return response()->json([
                'message' => 'No fue posible consultar la evaluación en este momento.',
            ], 503);
        }

        if ($evaluacion === null) {
            return response()->json(['message' => 'Evaluación de síntomas no encontrada.'], 404);
        }

        $usuario = $request->user();
        $puedeVerTodas = $usuario?->can('symptom_evaluations.view') === true;
        $puedeVerPropia = $usuario?->can('symptom_evaluations.view_own') === true
            && is_string($evaluacion->usuarioSolicitanteId())
            && hash_equals((string) $evaluacion->usuarioSolicitanteId(), (string) $usuario->getAuthIdentifier());

        if (!$puedeVerTodas && !$puedeVerPropia) {
            abort(403, 'No tiene autorización para consultar esta evaluación.');
        }

        return new EvaluacionSintomasResource($evaluacion);
    }
}
