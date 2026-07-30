<?php

namespace Src\OrientacionMedica\Domain\Entities;

use Src\OrientacionMedica\Domain\ValueObjects\ResultadoProveedor;

final readonly class LlamadaProveedorIa
{
    public function __construct(
        private string $id,
        private string $evaluacionSintomasId,
        private int $numeroIntento,
        private ResultadoProveedor $resultado,
    ) {}

    public function id(): string { return $this->id; }
    public function evaluacionSintomasId(): string { return $this->evaluacionSintomasId; }
    public function numeroIntento(): int { return $this->numeroIntento; }
    public function resultado(): ResultadoProveedor { return $this->resultado; }
}
