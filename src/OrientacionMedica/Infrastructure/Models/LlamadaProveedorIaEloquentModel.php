<?php

namespace Src\OrientacionMedica\Infrastructure\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Src\OrientacionMedica\Domain\Enums\EstadoLlamadaProveedor;
use Src\OrientacionMedica\Domain\Enums\ProveedorIa;

class LlamadaProveedorIaEloquentModel extends Model
{
    use HasUuid;

    protected $table = 'llamadas_proveedor_ia';

    protected $fillable = [
        'id',
        'evaluacion_sintomas_id',
        'numero_intento',
        'proveedor',
        'modelo',
        'estado',
        'http_status',
        'proveedor_request_id',
        'latencia_ms',
        'tokens_entrada',
        'tokens_salida',
        'tokens_totales',
        'retry_after_segundos',
        'solicitudes_restantes',
        'tokens_restantes',
        'version_prompt',
        'version_esquema',
        'hash_solicitud',
        'hash_respuesta',
        'codigo_error',
        'iniciada_en',
        'finalizada_en',
    ];

    protected function casts(): array
    {
        return [
            'proveedor' => ProveedorIa::class,
            'estado' => EstadoLlamadaProveedor::class,
            'iniciada_en' => 'immutable_datetime',
            'finalizada_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionSintomasEloquentModel::class, 'evaluacion_sintomas_id');
    }
}
