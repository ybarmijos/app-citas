<?php

namespace Src\OrientacionMedica\Application\Actions;

use DateTimeImmutable;
use Illuminate\Support\Str;
use Src\OrientacionMedica\Domain\Contracts\OrientacionMedicaRepositoryInterface;
use Src\OrientacionMedica\Domain\Contracts\ProveedorOrientacionInterface;
use Src\OrientacionMedica\Domain\Entities\EvaluacionSintomas;
use Src\OrientacionMedica\Domain\Entities\LlamadaProveedorIa;
use Src\OrientacionMedica\Domain\Enums\EstadoTecnicoEvaluacion;
use Src\OrientacionMedica\Domain\Enums\ModoEjecucion;
use Src\OrientacionMedica\Domain\ValueObjects\EntradaSintomas;
use Src\OrientacionMedica\Domain\ValueObjects\ResultadoProveedor;
use Throwable;

final class GenerarOrientacionMedicaAction
{
    public function __construct(
        private readonly OrientacionMedicaRepositoryInterface $repositorio,
        private readonly ProveedorOrientacionInterface $proveedor,
    ) {}

    public function ejecutar(array $datos, ?string $usuarioSolicitanteId): EvaluacionSintomas
    {
        $entrada = EntradaSintomas::desdeArray($datos);
        $evaluacion = EvaluacionSintomas::iniciar(
            id: (string) Str::uuid(),
            usuarioSolicitanteId: $usuarioSolicitanteId,
            entrada: $entrada,
            versionReglasSeguridad: 'sin-reglas-locales-v1',
            ahora: new DateTimeImmutable(),
        );

        // La evaluación debe existir antes de cualquier I/O con Groq.
        $this->repositorio->guardar($evaluacion);

        $numeroIntento = 1;
        $codigoFallo = null;

        if (!$this->proveedor->disponible()) {
            return $this->fallar($evaluacion, null, 'proveedor_no_configurado');
        }

        $maximoIntentos = 1 + $this->proveedor->maximoReintentos();
        while ($numeroIntento <= $maximoIntentos) {
            try {
                $resultado = $this->proveedor->solicitar($entrada);
            } catch (Throwable $error) {
                report($error);

                return $this->fallar($evaluacion, ModoEjecucion::Groq, 'fallo_proveedor');
            }
            $intentoActual = $numeroIntento++;

            if ($resultado->esExitosa() && $resultado->orientacion() !== null) {
                $evaluacion->completar(
                    orientacion: $resultado->orientacion(),
                    modo: ModoEjecucion::Groq,
                    estadoTecnico: EstadoTecnicoEvaluacion::GroqExitosa,
                    ahora: new DateTimeImmutable(),
                );
                $this->repositorio->actualizar($evaluacion);
                if (!$this->registrarLlamada($evaluacion, $intentoActual, $resultado)) {
                    $this->normalizarFalloAuditoria($evaluacion);
                }

                return $evaluacion;
            }

            $this->registrarLlamada($evaluacion, $intentoActual, $resultado);
            $codigoFallo = $resultado->codigoError() ?? 'fallo_proveedor';
            if (!$resultado->esReintentable()) {
                break;
            }
        }

        return $this->fallar($evaluacion, ModoEjecucion::Groq, $codigoFallo ?? 'fallo_proveedor');
    }

    private function fallar(EvaluacionSintomas $evaluacion, ?ModoEjecucion $modo, string $codigo): EvaluacionSintomas
    {
        $evaluacion->fallar($modo, $codigo, new DateTimeImmutable());
        $this->repositorio->actualizar($evaluacion);

        return $evaluacion;
    }

    private function registrarLlamada(
        EvaluacionSintomas $evaluacion,
        int $numeroIntento,
        ResultadoProveedor $resultado,
    ): bool {
        try {
            $this->repositorio->registrarLlamada(new LlamadaProveedorIa(
                id: (string) Str::uuid(),
                evaluacionSintomasId: $evaluacion->id(),
                numeroIntento: $numeroIntento,
                resultado: $resultado,
            ));
        } catch (Throwable $error) {
            report($error);
            return false;
        }
        return true;
    }

    private function normalizarFalloAuditoria(EvaluacionSintomas $evaluacion): void
    {
        $evaluacion->registrarFalloTecnico('auditoria_no_disponible');
        try {
            $this->repositorio->actualizar($evaluacion);
        } catch (Throwable $error) {
            report($error);
        }
    }

}
