<?php

namespace Src\OrientacionMedica\Infrastructure\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEvaluacionSintomasRequest extends FormRequest
{
    private array $camposRecibidos = [];

    private const CAMPOS_PERMITIDOS = [
        'edad',
        'genero',
        'sintomasPrincipales',
        'duracionCantidad',
        'duracionUnidad',
        'nivelDolor',
        'tieneFiebre',
        'dificultadRespiratoria',
        'dolorToracico',
        'antecedentesRelevantes',
        'urgenciaPercibida',
        'observaciones',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('symptom_evaluations.create') === true;
    }

    protected function prepareForValidation(): void
    {
        $this->camposRecibidos = array_keys($this->all());

        $this->merge([
            'sintomas_principales' => $this->input('sintomasPrincipales'),
            'duracion_cantidad' => $this->input('duracionCantidad'),
            'duracion_unidad' => $this->input('duracionUnidad'),
            'nivel_dolor' => $this->input('nivelDolor'),
            'tiene_fiebre' => $this->input('tieneFiebre'),
            'dificultad_respiratoria' => $this->input('dificultadRespiratoria'),
            'dolor_toracico' => $this->input('dolorToracico'),
            'antecedentes_relevantes' => $this->input('antecedentesRelevantes'),
            'urgencia_percibida' => $this->input('urgenciaPercibida'),
        ]);
    }

    public function rules(): array
    {
        $booleanoEstricto = static function (string $atributo, mixed $valor, Closure $fallar): void {
            if (!is_bool($valor)) {
                $fallar("El campo {$atributo} debe ser verdadero o falso.");
            }
        };

        return [
            'edad' => ['required', 'integer', 'between:0,120'],
            'genero' => ['nullable', 'string', 'in:femenino,masculino,otro,no_especificado'],
            'sintomas_principales' => ['required', 'array', 'min:1', 'max:10'],
            'sintomas_principales.*' => ['required', 'string', 'min:2', 'max:120', 'distinct'],
            'duracion_cantidad' => ['required', 'integer', 'between:1,365'],
            'duracion_unidad' => ['required', 'string', 'in:horas,dias,semanas,meses'],
            'nivel_dolor' => ['required', 'integer', 'between:0,10'],
            'tiene_fiebre' => ['required', $booleanoEstricto],
            'dificultad_respiratoria' => ['required', $booleanoEstricto],
            'dolor_toracico' => ['required', $booleanoEstricto],
            'antecedentes_relevantes' => ['nullable', 'string', 'max:500'],
            'urgencia_percibida' => ['required', 'string', 'in:baja,media,alta,emergencia'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $noPermitidos = array_diff($this->camposRecibidos, self::CAMPOS_PERMITIDOS);
            if ($noPermitidos !== []) {
                $validator->errors()->add(
                    'entrada',
                    'La solicitud contiene campos no permitidos o identificadores personales.',
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'edad.required' => 'La edad es obligatoria.',
            'edad.between' => 'La edad debe estar entre 0 y 120.',
            'sintomas_principales.required' => 'Debe indicar al menos un síntoma principal.',
            'sintomas_principales.max' => 'Puede indicar como máximo diez síntomas principales.',
            'duracion_cantidad.between' => 'La duración debe estar entre 1 y 365 unidades.',
            'duracion_unidad.in' => 'La unidad de duración no es válida.',
            'nivel_dolor.between' => 'El nivel de dolor debe estar entre 0 y 10.',
            'urgencia_percibida.in' => 'La urgencia percibida no es válida.',
        ];
    }
}
