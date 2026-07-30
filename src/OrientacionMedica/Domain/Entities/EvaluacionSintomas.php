<?php

namespace Src\OrientacionMedica\Domain\Entities;

use DateTimeImmutable;
use Src\OrientacionMedica\Domain\Enums\EspecialidadMedica;
use Src\OrientacionMedica\Domain\Enums\EstadoEvaluacion;
use Src\OrientacionMedica\Domain\Enums\EstadoTecnicoEvaluacion;
use Src\OrientacionMedica\Domain\Enums\ModoEjecucion;
use Src\OrientacionMedica\Domain\Enums\PrioridadOrientacion;
use Src\OrientacionMedica\Domain\ValueObjects\EntradaSintomas;
use Src\OrientacionMedica\Domain\ValueObjects\OrientacionMedica;

final class EvaluacionSintomas
{
    private function __construct(
        private string $id,
        private ?string $usuarioSolicitanteId,
        private EntradaSintomas $entrada,
        private EstadoEvaluacion $estado,
        private EstadoTecnicoEvaluacion $estadoTecnico,
        private ?ModoEjecucion $modoEjecucion,
        private ?EspecialidadMedica $especialidad,
        private ?PrioridadOrientacion $prioridad,
        private ?string $motivoBreve,
        private string $advertencia,
        private array $codigosAlerta,
        private string $versionReglasSeguridad,
        private ?string $codigoFallo,
        private DateTimeImmutable $iniciadaEn,
        private ?DateTimeImmutable $finalizadaEn,
        private ?DateTimeImmutable $creadaEn,
        private ?DateTimeImmutable $actualizadaEn,
    ) {}

    public static function iniciar(
        string $id,
        ?string $usuarioSolicitanteId,
        EntradaSintomas $entrada,
        string $versionReglasSeguridad,
        DateTimeImmutable $ahora,
    ): self {
        return new self(
            id: $id,
            usuarioSolicitanteId: $usuarioSolicitanteId,
            entrada: $entrada,
            estado: EstadoEvaluacion::Procesando,
            estadoTecnico: EstadoTecnicoEvaluacion::Iniciada,
            modoEjecucion: null,
            especialidad: null,
            prioridad: null,
            motivoBreve: null,
            advertencia: OrientacionMedica::ADVERTENCIA,
            codigosAlerta: [],
            versionReglasSeguridad: $versionReglasSeguridad,
            codigoFallo: null,
            iniciadaEn: $ahora,
            finalizadaEn: null,
            creadaEn: null,
            actualizadaEn: null,
        );
    }

    public static function reconstituir(
        string $id,
        ?string $usuarioSolicitanteId,
        EntradaSintomas $entrada,
        EstadoEvaluacion $estado,
        EstadoTecnicoEvaluacion $estadoTecnico,
        ?ModoEjecucion $modoEjecucion,
        ?EspecialidadMedica $especialidad,
        ?PrioridadOrientacion $prioridad,
        ?string $motivoBreve,
        string $advertencia,
        array $codigosAlerta,
        string $versionReglasSeguridad,
        ?string $codigoFallo,
        DateTimeImmutable $iniciadaEn,
        ?DateTimeImmutable $finalizadaEn,
        ?DateTimeImmutable $creadaEn,
        ?DateTimeImmutable $actualizadaEn,
    ): self {
        return new self(...func_get_args());
    }

    public function completar(
        OrientacionMedica $orientacion,
        ModoEjecucion $modo,
        EstadoTecnicoEvaluacion $estadoTecnico,
        DateTimeImmutable $ahora,
        ?string $codigoFallo = null,
    ): void {
        $this->estado = EstadoEvaluacion::Completada;
        $this->estadoTecnico = $estadoTecnico;
        $this->modoEjecucion = $modo;
        $this->especialidad = $orientacion->especialidad();
        $this->prioridad = $orientacion->prioridad();
        $this->motivoBreve = $orientacion->motivoBreve();
        $this->advertencia = $orientacion->advertencia();
        $this->codigosAlerta = $orientacion->codigosAlerta();
        $this->codigoFallo = $codigoFallo;
        $this->finalizadaEn = $ahora;
    }

    public function registrarFalloTecnico(string $codigo): void
    {
        $this->codigoFallo = $codigo;
    }

    public function fallar(?ModoEjecucion $modo, string $codigo, DateTimeImmutable $ahora): void
    {
        $this->estado = EstadoEvaluacion::Fallida;
        $this->estadoTecnico = EstadoTecnicoEvaluacion::Fallida;
        $this->modoEjecucion = $modo;
        $this->codigoFallo = $codigo;
        $this->finalizadaEn = $ahora;
    }

    public function id(): string { return $this->id; }
    public function usuarioSolicitanteId(): ?string { return $this->usuarioSolicitanteId; }
    public function entrada(): EntradaSintomas { return $this->entrada; }
    public function estado(): EstadoEvaluacion { return $this->estado; }
    public function estadoTecnico(): EstadoTecnicoEvaluacion { return $this->estadoTecnico; }
    public function modoEjecucion(): ?ModoEjecucion { return $this->modoEjecucion; }
    public function especialidad(): ?EspecialidadMedica { return $this->especialidad; }
    public function prioridad(): ?PrioridadOrientacion { return $this->prioridad; }
    public function motivoBreve(): ?string { return $this->motivoBreve; }
    public function advertencia(): string { return $this->advertencia; }
    public function codigosAlerta(): array { return $this->codigosAlerta; }
    public function versionReglasSeguridad(): string { return $this->versionReglasSeguridad; }
    public function codigoFallo(): ?string { return $this->codigoFallo; }
    public function iniciadaEn(): DateTimeImmutable { return $this->iniciadaEn; }
    public function finalizadaEn(): ?DateTimeImmutable { return $this->finalizadaEn; }
    public function creadaEn(): ?DateTimeImmutable { return $this->creadaEn; }
    public function actualizadaEn(): ?DateTimeImmutable { return $this->actualizadaEn; }
}
