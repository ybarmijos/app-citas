<?php

namespace Src\OrientacionMedica\Domain\Contracts;

use Src\OrientacionMedica\Domain\ValueObjects\EntradaSintomas;
use Src\OrientacionMedica\Domain\ValueObjects\ResultadoProveedor;

interface ProveedorOrientacionInterface
{
    public function disponible(): bool;

    public function solicitar(EntradaSintomas $entrada): ResultadoProveedor;

    public function maximoReintentos(): int;
}
