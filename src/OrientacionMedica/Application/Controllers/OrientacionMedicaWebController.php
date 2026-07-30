<?php

namespace Src\OrientacionMedica\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Src\OrientacionMedica\Application\Actions\GenerarOrientacionMedicaAction;
use Src\OrientacionMedica\Domain\Enums\EstadoEvaluacion;
use Src\OrientacionMedica\Infrastructure\Requests\StoreEvaluacionSintomasRequest;
use Src\OrientacionMedica\Infrastructure\Resources\EvaluacionSintomasResource;
use Throwable;

final class OrientacionMedicaWebController extends Controller
{
    public function __construct(
        private readonly GenerarOrientacionMedicaAction $generarOrientacion,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('OrientacionMedica/Index', [
            'resultado' => $request->session()->get('orientacionResultado'),
        ]);
    }

    public function store(StoreEvaluacionSintomasRequest $request): RedirectResponse
    {
        try {
            $evaluacion = $this->generarOrientacion->ejecutar(
                datos: $request->validated(),
                usuarioSolicitanteId: $request->user()?->getAuthIdentifier(),
            );
            if ($evaluacion->estado() === EstadoEvaluacion::Fallida) {
                $request->session()->forget('orientacionResultado');

                return back()
                    ->withInput()
                    ->with('error', 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.');
            }
            $resultado = (new EvaluacionSintomasResource($evaluacion))->resolve($request);
        } catch (Throwable $error) {
            report($error);
            $request->session()->forget('orientacionResultado');

            return back()
                ->withInput()
                ->with('error', 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.');
        }

        return redirect()
            ->route('orientacion-medica.index')
            ->with('orientacionResultado', $resultado)
            ->with('success', 'La orientación médica fue generada correctamente.');
    }
}
