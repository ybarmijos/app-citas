<?php

namespace Src\OrientacionMedica\Domain\ValueObjects;

use InvalidArgumentException;
use Src\OrientacionMedica\Domain\Enums\PrioridadOrientacion;

final readonly class EntradaSintomas
{
    private const GENEROS = ['femenino', 'masculino', 'otro', 'no_especificado'];
    private const UNIDADES_DURACION = ['horas', 'dias', 'semanas', 'meses'];

    private function __construct(
        private int $edad,
        private ?string $genero,
        private array $sintomasPrincipales,
        private int $duracionCantidad,
        private string $duracionUnidad,
        private int $nivelDolor,
        private bool $tieneFiebre,
        private bool $dificultadRespiratoria,
        private bool $dolorToracico,
        private ?string $antecedentesRelevantes,
        private PrioridadOrientacion $urgenciaPercibida,
        private ?string $observaciones,
    ) {}

    public static function desdeArray(array $datos): self
    {
        $edad = $datos['edad'] ?? null;
        $genero = $datos['genero'] ?? null;
        $sintomas = $datos['sintomas_principales'] ?? null;
        $duracionCantidad = $datos['duracion_cantidad'] ?? null;
        $duracionUnidad = $datos['duracion_unidad'] ?? null;
        $nivelDolor = $datos['nivel_dolor'] ?? null;
        $urgencia = PrioridadOrientacion::tryFrom($datos['urgencia_percibida'] ?? '');

        if (!is_int($edad) || $edad < 0 || $edad > 120) {
            throw new InvalidArgumentException('La edad debe estar entre 0 y 120.');
        }
        if ($genero !== null && !in_array($genero, self::GENEROS, true)) {
            throw new InvalidArgumentException('El género indicado no es válido.');
        }
        if (!is_array($sintomas) || $sintomas === [] || count($sintomas) > 10) {
            throw new InvalidArgumentException('Debe indicar entre uno y diez síntomas principales.');
        }
        foreach ($sintomas as $sintoma) {
            if (!is_string($sintoma) || trim($sintoma) === '' || mb_strlen($sintoma) > 120) {
                throw new InvalidArgumentException('Cada síntoma debe ser un texto breve.');
            }
        }
        if (!is_int($duracionCantidad) || $duracionCantidad < 1 || $duracionCantidad > 365) {
            throw new InvalidArgumentException('La duración debe estar entre 1 y 365 unidades.');
        }
        if (!is_string($duracionUnidad) || !in_array($duracionUnidad, self::UNIDADES_DURACION, true)) {
            throw new InvalidArgumentException('La unidad de duración no es válida.');
        }
        if (!is_int($nivelDolor) || $nivelDolor < 0 || $nivelDolor > 10) {
            throw new InvalidArgumentException('El nivel de dolor debe estar entre 0 y 10.');
        }
        foreach (['tiene_fiebre', 'dificultad_respiratoria', 'dolor_toracico'] as $campoBooleano) {
            if (!array_key_exists($campoBooleano, $datos) || !is_bool($datos[$campoBooleano])) {
                throw new InvalidArgumentException("{$campoBooleano} debe ser booleano.");
            }
        }
        if ($urgencia === null) {
            throw new InvalidArgumentException('La urgencia percibida no es válida.');
        }

        $antecedentes = self::textoOpcional($datos['antecedentes_relevantes'] ?? null, 500);
        $observaciones = self::textoOpcional($datos['observaciones'] ?? null, 500);

        return new self(
            edad: $edad,
            genero: $genero,
            sintomasPrincipales: array_values(array_map('trim', $sintomas)),
            duracionCantidad: $duracionCantidad,
            duracionUnidad: $duracionUnidad,
            nivelDolor: $nivelDolor,
            tieneFiebre: $datos['tiene_fiebre'],
            dificultadRespiratoria: $datos['dificultad_respiratoria'],
            dolorToracico: $datos['dolor_toracico'],
            antecedentesRelevantes: $antecedentes,
            urgenciaPercibida: $urgencia,
            observaciones: $observaciones,
        );
    }

    public function edad(): int
    {
        return $this->edad;
    }

    public function genero(): ?string
    {
        return $this->genero;
    }

    public function sintomasPrincipales(): array
    {
        return $this->sintomasPrincipales;
    }

    public function duracionCantidad(): int
    {
        return $this->duracionCantidad;
    }

    public function duracionUnidad(): string
    {
        return $this->duracionUnidad;
    }

    public function nivelDolor(): int
    {
        return $this->nivelDolor;
    }

    public function tieneFiebre(): bool
    {
        return $this->tieneFiebre;
    }

    public function dificultadRespiratoria(): bool
    {
        return $this->dificultadRespiratoria;
    }

    public function dolorToracico(): bool
    {
        return $this->dolorToracico;
    }

    public function antecedentesRelevantes(): ?string
    {
        return $this->antecedentesRelevantes;
    }

    public function urgenciaPercibida(): PrioridadOrientacion
    {
        return $this->urgenciaPercibida;
    }

    public function observaciones(): ?string
    {
        return $this->observaciones;
    }

    public function paraProveedor(): array
    {
        return [
            'edad' => $this->edad,
            'genero' => $this->genero,
            'sintomas_principales' => array_map(self::redactar(...), $this->sintomasPrincipales),
            'duracion' => [
                'cantidad' => $this->duracionCantidad,
                'unidad' => $this->duracionUnidad,
            ],
            'nivel_dolor' => $this->nivelDolor,
            'tiene_fiebre' => $this->tieneFiebre,
            'dificultad_respiratoria' => $this->dificultadRespiratoria,
            'dolor_toracico' => $this->dolorToracico,
            'antecedentes_relevantes' => self::redactar($this->antecedentesRelevantes),
            'urgencia_percibida' => $this->urgenciaPercibida->value,
            'observaciones' => self::redactar($this->observaciones),
        ];
    }

    private static function redactar(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }
        return preg_replace([
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu',
            '/(?<![\pL\d])\+?\d[\d\s().-]{6,}\d(?![\pL\d])/u',
            '/\b[A-Z]{1,3}[- ]?\d{6,15}\b/iu',
            '/\b\d{8,20}\b/u',
            '/\b(?:me\s+llamo|mi\s+nombre\s+es)\s+[\p{L}\p{M}\x{27}-]+(?:\s+[\p{L}\p{M}\x{27}-]+){1,3}/iu',
            '/\b[\p{L}\p{M}\x{27}-]+(?:\s+[\p{L}\p{M}\x{27}-]+){1,3}\s+vive\s+en\s+[^,.;\r\n]{3,100}/iu',
            '/\b(?:mi\s+direcci[oó]n(?:\s+es)?|vivo\s+en)\s+[^,.;\r\n]{3,100}/iu',
            '/\b(?:calle|avenida|av\.?|jir[oó]n|jr\.?|pasaje|carretera)\s+[\p{L}\p{M}\d .#°-]{2,80}\d/iu',
        ], '[dato_redactado]', $texto) ?? '';
    }

    private static function textoOpcional(mixed $valor, int $maximo): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (!is_string($valor) || mb_strlen($valor) > $maximo) {
            throw new InvalidArgumentException('El texto opcional excede la longitud permitida.');
        }

        return trim($valor);
    }
}
