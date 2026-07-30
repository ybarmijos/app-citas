<?php

namespace Src\OrientacionMedica\Domain\ValueObjects;

use DateTimeImmutable;
use Src\OrientacionMedica\Domain\Enums\EstadoLlamadaProveedor;
use Src\OrientacionMedica\Domain\Enums\ProveedorIa;

final readonly class ResultadoProveedor
{
    private function __construct(
        private ProveedorIa $proveedor,
        private ?string $modelo,
        private EstadoLlamadaProveedor $estado,
        private ?OrientacionMedica $orientacion,
        private ?int $httpStatus,
        private ?string $proveedorRequestId,
        private int $latenciaMs,
        private ?int $tokensEntrada,
        private ?int $tokensSalida,
        private ?int $tokensTotales,
        private ?int $retryAfterSegundos,
        private ?int $solicitudesRestantes,
        private ?int $tokensRestantes,
        private string $versionPrompt,
        private string $versionEsquema,
        private ?string $hashSolicitud,
        private ?string $hashRespuesta,
        private ?string $codigoError,
        private DateTimeImmutable $iniciadaEn,
        private DateTimeImmutable $finalizadaEn,
        private bool $reintentable,
    ) {}

    public static function crear(
        ProveedorIa $proveedor,
        ?string $modelo,
        EstadoLlamadaProveedor $estado,
        ?OrientacionMedica $orientacion,
        ?int $httpStatus,
        ?string $proveedorRequestId,
        int $latenciaMs,
        ?int $tokensEntrada,
        ?int $tokensSalida,
        ?int $tokensTotales,
        ?int $retryAfterSegundos,
        ?int $solicitudesRestantes,
        ?int $tokensRestantes,
        string $versionPrompt,
        string $versionEsquema,
        ?string $hashSolicitud,
        ?string $hashRespuesta,
        ?string $codigoError,
        DateTimeImmutable $iniciadaEn,
        DateTimeImmutable $finalizadaEn,
        bool $reintentable = false,
    ): self {
        return new self(
            $proveedor,
            $modelo,
            $estado,
            $orientacion,
            $httpStatus,
            $proveedorRequestId,
            $latenciaMs,
            $tokensEntrada,
            $tokensSalida,
            $tokensTotales,
            $retryAfterSegundos,
            $solicitudesRestantes,
            $tokensRestantes,
            $versionPrompt,
            $versionEsquema,
            $hashSolicitud,
            $hashRespuesta,
            $codigoError,
            $iniciadaEn,
            $finalizadaEn,
            $reintentable,
        );
    }

    public function proveedor(): ProveedorIa { return $this->proveedor; }
    public function modelo(): ?string { return $this->modelo; }
    public function estado(): EstadoLlamadaProveedor { return $this->estado; }
    public function orientacion(): ?OrientacionMedica { return $this->orientacion; }
    public function httpStatus(): ?int { return $this->httpStatus; }
    public function proveedorRequestId(): ?string { return $this->proveedorRequestId; }
    public function latenciaMs(): int { return $this->latenciaMs; }
    public function tokensEntrada(): ?int { return $this->tokensEntrada; }
    public function tokensSalida(): ?int { return $this->tokensSalida; }
    public function tokensTotales(): ?int { return $this->tokensTotales; }
    public function retryAfterSegundos(): ?int { return $this->retryAfterSegundos; }
    public function solicitudesRestantes(): ?int { return $this->solicitudesRestantes; }
    public function tokensRestantes(): ?int { return $this->tokensRestantes; }
    public function versionPrompt(): string { return $this->versionPrompt; }
    public function versionEsquema(): string { return $this->versionEsquema; }
    public function hashSolicitud(): ?string { return $this->hashSolicitud; }
    public function hashRespuesta(): ?string { return $this->hashRespuesta; }
    public function codigoError(): ?string { return $this->codigoError; }
    public function iniciadaEn(): DateTimeImmutable { return $this->iniciadaEn; }
    public function finalizadaEn(): DateTimeImmutable { return $this->finalizadaEn; }
    public function esExitosa(): bool { return $this->estado === EstadoLlamadaProveedor::Exitosa; }
    public function esReintentable(): bool { return $this->reintentable && $this->retryAfterSegundos === null; }
}
