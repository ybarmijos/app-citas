<?php

namespace Src\OrientacionMedica\Infrastructure\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Src\OrientacionMedica\Domain\Enums\EspecialidadMedica;
use Src\OrientacionMedica\Domain\Enums\EstadoEvaluacion;
use Src\OrientacionMedica\Domain\Enums\EstadoTecnicoEvaluacion;
use Src\OrientacionMedica\Domain\Enums\ModoEjecucion;
use Src\OrientacionMedica\Domain\Enums\PrioridadOrientacion;

class EvaluacionSintomasEloquentModel extends Model
{
    use HasUuid;

    protected $table = 'evaluaciones_sintomas';

    protected $fillable = [
        'id',
        'usuario_solicitante_id',
        'edad',
        'genero',
        'sintomas_principales',
        'duracion_cantidad',
        'duracion_unidad',
        'nivel_dolor',
        'tiene_fiebre',
        'dificultad_respiratoria',
        'dolor_toracico',
        'antecedentes_relevantes',
        'urgencia_percibida',
        'observaciones',
        'estado',
        'estado_tecnico',
        'modo_ejecucion',
        'codigo_especialidad',
        'prioridad',
        'motivo_breve',
        'advertencia',
        'codigos_alerta',
        'version_reglas_seguridad',
        'codigo_fallo',
        'iniciada_en',
        'finalizada_en',
    ];

    protected function casts(): array
    {
        return [
            'sintomas_principales' => 'array',
            'tiene_fiebre' => 'boolean',
            'dificultad_respiratoria' => 'boolean',
            'dolor_toracico' => 'boolean',
            'estado' => EstadoEvaluacion::class,
            'estado_tecnico' => EstadoTecnicoEvaluacion::class,
            'modo_ejecucion' => ModoEjecucion::class,
            'codigo_especialidad' => EspecialidadMedica::class,
            'prioridad' => PrioridadOrientacion::class,
            'codigos_alerta' => 'array',
            'iniciada_en' => 'immutable_datetime',
            'finalizada_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function llamadasProveedor(): HasMany
    {
        return $this->hasMany(LlamadaProveedorIaEloquentModel::class, 'evaluacion_sintomas_id');
    }
}
