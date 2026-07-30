<?php

namespace Src\OrientacionMedica\Domain\ValueObjects;

use DomainException;
use Src\OrientacionMedica\Domain\Enums\EspecialidadMedica;
use Src\OrientacionMedica\Domain\Enums\PrioridadOrientacion;

final readonly class OrientacionMedica
{
    public const ADVERTENCIA = 'Esta orientación no constituye un diagnóstico médico. Si los síntomas empeoran o existe una emergencia, busque atención presencial inmediata.';

    private const CAMPOS_PROVEEDOR = ['especialidad', 'motivo_breve', 'prioridad'];
    private function __construct(
        private EspecialidadMedica $especialidad,
        private PrioridadOrientacion $prioridad,
        private string $motivoBreve,
        private array $codigosAlerta,
    ) {}

    public static function desdeSalidaProveedor(array $salida): self
    {
        $campos = array_keys($salida);
        sort($campos);
        if ($campos !== self::CAMPOS_PROVEEDOR) {
            throw new DomainException('La salida del proveedor no cumple el esquema permitido.');
        }

        $especialidad = is_string($salida['especialidad'])
            ? EspecialidadMedica::tryFrom($salida['especialidad'])
            : null;
        $prioridad = is_string($salida['prioridad'])
            ? PrioridadOrientacion::tryFrom($salida['prioridad'])
            : null;

        if ($especialidad === null || $prioridad === null || !is_string($salida['motivo_breve'])) {
            throw new DomainException('La salida del proveedor contiene códigos no permitidos.');
        }
        if (($especialidad === EspecialidadMedica::Emergencia) !== ($prioridad === PrioridadOrientacion::Emergencia)) {
            throw new DomainException('La salida del proveedor contiene una emergencia contradictoria.');
        }

        self::validarMotivo($salida['motivo_breve']);

        return new self(
            especialidad: $especialidad,
            prioridad: $prioridad,
            motivoBreve: trim($salida['motivo_breve']),
            codigosAlerta: [],
        );
    }

    public function especialidad(): EspecialidadMedica
    {
        return $this->especialidad;
    }

    public function prioridad(): PrioridadOrientacion
    {
        return $this->prioridad;
    }

    public function motivoBreve(): string
    {
        return $this->motivoBreve;
    }

    public function advertencia(): string
    {
        return self::ADVERTENCIA;
    }

    public function codigosAlerta(): array
    {
        return $this->codigosAlerta;
    }

    private static function validarMotivo(string $motivo): void
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10 || mb_strlen($motivo) > 300) {
            throw new DomainException('El motivo de orientación debe ser breve y no estar vacío.');
        }

        if (preg_match('/\b(diagn[oó]stic|tratamient|medicaci[oó]n|medicamento|prescripci[oó]n|receta|dosis|compatibles?\s+con|tome|debe\s+(tomar|usar|aplicar)|probablemente\s+(tiene|presenta|padece)|parece\s+\w+)\w*/iu', $motivo) === 1) {
            throw new DomainException('La salida contiene indicaciones clínicas no permitidas.');
        }
    }

}
