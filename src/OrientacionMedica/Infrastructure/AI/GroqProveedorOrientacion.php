<?php

namespace Src\OrientacionMedica\Infrastructure\AI;

use DateTimeImmutable;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use JsonException;
use Src\OrientacionMedica\Domain\Contracts\ProveedorOrientacionInterface;
use Src\OrientacionMedica\Domain\Enums\EstadoLlamadaProveedor;
use Src\OrientacionMedica\Domain\Enums\ProveedorIa;
use Src\OrientacionMedica\Domain\ValueObjects\EntradaSintomas;
use Src\OrientacionMedica\Domain\ValueObjects\OrientacionMedica;
use Src\OrientacionMedica\Domain\ValueObjects\ResultadoProveedor;

final class GroqProveedorOrientacion implements ProveedorOrientacionInterface
{
    public const VERSION_PROMPT = 'orientacion-v1';
    public const VERSION_ESQUEMA = 'orientacion-schema-v1';

    public function __construct(private readonly array $configuracion) {}

    public function disponible(): bool
    {
        return trim((string) ($this->configuracion['key'] ?? '')) !== ''
            && trim((string) ($this->configuracion['base_url'] ?? '')) !== ''
            && trim((string) ($this->configuracion['model'] ?? '')) !== '';
    }

    public function maximoReintentos(): int
    {
        return min(1, max(0, (int) ($this->configuracion['max_retries'] ?? 0)));
    }

    public function solicitar(EntradaSintomas $entrada): ResultadoProveedor
    {
        $iniciadaEn = new DateTimeImmutable();
        $inicio = hrtime(true);
        $payload = $this->crearPayload($entrada);
        $hashSolicitud = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        try {
            $respuesta = Http::baseUrl(rtrim((string) $this->configuracion['base_url'], '/'))
                ->withToken((string) $this->configuracion['key'])
                ->acceptJson()
                ->asJson()
                ->timeout(max(1, (int) ($this->configuracion['timeout'] ?? 8)))
                ->connectTimeout(max(1, (int) ($this->configuracion['timeout'] ?? 8)))
                ->post('/chat/completions', $payload);
        } catch (ConnectionException) {
            return $this->resultadoFallido(
                iniciadaEn: $iniciadaEn,
                inicio: $inicio,
                codigoError: 'conexion_proveedor',
                hashSolicitud: $hashSolicitud,
                reintentable: true,
            );
        }

        $hashRespuesta = hash('sha256', $respuesta->body());
        $metadatos = $this->metadatosRespuesta($respuesta);

        if (!$respuesta->successful()) {
            $codigo = match (true) {
                $respuesta->status() === 429 => 'limite_tasa',
                $respuesta->serverError() => 'proveedor_no_disponible',
                default => 'solicitud_rechazada',
            };

            return $this->resultadoFallido(
                iniciadaEn: $iniciadaEn,
                inicio: $inicio,
                codigoError: $codigo,
                hashSolicitud: $hashSolicitud,
                hashRespuesta: $hashRespuesta,
                respuesta: $respuesta,
                metadatos: $metadatos,
                reintentable: $respuesta->serverError(),
            );
        }

        $contenido = data_get($respuesta->json(), 'choices.0.message.content');
        if (!is_string($contenido) || trim($contenido) === '') {
            return $this->resultadoFallido(
                iniciadaEn: $iniciadaEn,
                inicio: $inicio,
                codigoError: 'salida_vacia',
                hashSolicitud: $hashSolicitud,
                hashRespuesta: $hashRespuesta,
                respuesta: $respuesta,
                metadatos: $metadatos,
            );
        }

        try {
            $salida = json_decode($contenido, true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($salida)) {
                throw new DomainException('La salida estructurada debe ser un objeto.');
            }
            $orientacion = OrientacionMedica::desdeSalidaProveedor($salida);
        } catch (JsonException) {
            return $this->resultadoFallido(
                iniciadaEn: $iniciadaEn,
                inicio: $inicio,
                codigoError: 'salida_json_invalida',
                hashSolicitud: $hashSolicitud,
                hashRespuesta: $hashRespuesta,
                respuesta: $respuesta,
                metadatos: $metadatos,
            );
        } catch (DomainException) {
            return $this->resultadoFallido(
                iniciadaEn: $iniciadaEn,
                inicio: $inicio,
                codigoError: 'salida_no_segura',
                hashSolicitud: $hashSolicitud,
                hashRespuesta: $hashRespuesta,
                respuesta: $respuesta,
                metadatos: $metadatos,
            );
        }

        return ResultadoProveedor::crear(
            proveedor: ProveedorIa::Groq,
            modelo: (string) $this->configuracion['model'],
            estado: EstadoLlamadaProveedor::Exitosa,
            orientacion: $orientacion,
            httpStatus: $respuesta->status(),
            proveedorRequestId: $metadatos['request_id'],
            latenciaMs: $this->latencia($inicio),
            tokensEntrada: $this->entero(data_get($respuesta->json(), 'usage.prompt_tokens')),
            tokensSalida: $this->entero(data_get($respuesta->json(), 'usage.completion_tokens')),
            tokensTotales: $this->entero(data_get($respuesta->json(), 'usage.total_tokens')),
            retryAfterSegundos: $metadatos['retry_after'],
            solicitudesRestantes: $metadatos['solicitudes_restantes'],
            tokensRestantes: $metadatos['tokens_restantes'],
            versionPrompt: self::VERSION_PROMPT,
            versionEsquema: self::VERSION_ESQUEMA,
            hashSolicitud: $hashSolicitud,
            hashRespuesta: $hashRespuesta,
            codigoError: null,
            iniciadaEn: $iniciadaEn,
            finalizadaEn: new DateTimeImmutable(),
        );
    }

    private function crearPayload(EntradaSintomas $entrada): array
    {
        return [
            'model' => (string) $this->configuracion['model'],
            'temperature' => 0,
            'max_completion_tokens' => 220,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Orienta únicamente hacia una especialidad permitida. No diagnostiques enfermedades, no prescribas medicamentos y no recomiendes tratamientos. Devuelve solo el objeto JSON solicitado con un motivo breve y no clínico.',
                ],
                [
                    'role' => 'user',
                    'content' => json_encode($entrada->paraProveedor(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ],
            ],
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'orientacion_especialidad',
                    'strict' => true,
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'especialidad' => [
                                'type' => 'string',
                                'enum' => [
                                    'medicina_general', 'pediatria', 'ginecologia', 'cardiologia',
                                    'dermatologia', 'traumatologia', 'odontologia', 'psicologia', 'emergencia',
                                ],
                            ],
                            'prioridad' => [
                                'type' => 'string',
                                'enum' => ['baja', 'media', 'alta', 'emergencia'],
                            ],
                            'motivo_breve' => [
                                'type' => 'string',
                            ],
                        ],
                        'required' => ['especialidad', 'prioridad', 'motivo_breve'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ];
    }

    private function resultadoFallido(
        DateTimeImmutable $iniciadaEn,
        int $inicio,
        string $codigoError,
        string $hashSolicitud,
        ?string $hashRespuesta = null,
        ?Response $respuesta = null,
        array $metadatos = [],
        bool $reintentable = false,
    ): ResultadoProveedor {
        return ResultadoProveedor::crear(
            proveedor: ProveedorIa::Groq,
            modelo: (string) ($this->configuracion['model'] ?? ''),
            estado: EstadoLlamadaProveedor::Fallida,
            orientacion: null,
            httpStatus: $respuesta?->status(),
            proveedorRequestId: $metadatos['request_id'] ?? null,
            latenciaMs: $this->latencia($inicio),
            tokensEntrada: $respuesta ? $this->entero(data_get($respuesta->json(), 'usage.prompt_tokens')) : null,
            tokensSalida: $respuesta ? $this->entero(data_get($respuesta->json(), 'usage.completion_tokens')) : null,
            tokensTotales: $respuesta ? $this->entero(data_get($respuesta->json(), 'usage.total_tokens')) : null,
            retryAfterSegundos: $metadatos['retry_after'] ?? null,
            solicitudesRestantes: $metadatos['solicitudes_restantes'] ?? null,
            tokensRestantes: $metadatos['tokens_restantes'] ?? null,
            versionPrompt: self::VERSION_PROMPT,
            versionEsquema: self::VERSION_ESQUEMA,
            hashSolicitud: $hashSolicitud,
            hashRespuesta: $hashRespuesta,
            codigoError: $codigoError,
            iniciadaEn: $iniciadaEn,
            finalizadaEn: new DateTimeImmutable(),
            reintentable: $reintentable,
        );
    }

    private function metadatosRespuesta(Response $respuesta): array
    {
        $requestId = $respuesta->header('x-groq-request-id')
            ?: $respuesta->header('x-request-id')
            ?: data_get($respuesta->json(), 'id');

        return [
            'request_id' => is_string($requestId) && trim($requestId) !== ''
                ? mb_substr(trim($requestId), 0, 255)
                : null,
            'retry_after' => $this->enteroRedondeado($respuesta->header('retry-after')),
            'solicitudes_restantes' => $this->entero($respuesta->header('x-ratelimit-remaining-requests')),
            'tokens_restantes' => $this->entero($respuesta->header('x-ratelimit-remaining-tokens')),
        ];
    }

    private function entero(mixed $valor): ?int
    {
        return is_numeric($valor) ? max(0, (int) $valor) : null;
    }

    private function enteroRedondeado(mixed $valor): ?int
    {
        return is_numeric($valor) ? max(0, (int) ceil((float) $valor)) : null;
    }

    private function latencia(int $inicio): int
    {
        return max(0, (int) round((hrtime(true) - $inicio) / 1_000_000));
    }
}
