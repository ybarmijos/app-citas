<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluaciones_sintomas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('usuario_solicitante_id')->nullable()->index();
            $table->unsignedTinyInteger('edad');
            $table->string('genero', 24)->nullable();
            $table->json('sintomas_principales');
            $table->unsignedSmallInteger('duracion_cantidad');
            $table->string('duracion_unidad', 16);
            $table->unsignedTinyInteger('nivel_dolor');
            $table->boolean('tiene_fiebre');
            $table->boolean('dificultad_respiratoria');
            $table->boolean('dolor_toracico');
            $table->text('antecedentes_relevantes')->nullable();
            $table->string('urgencia_percibida', 20);
            $table->text('observaciones')->nullable();
            $table->string('estado', 24)->index();
            $table->string('estado_tecnico', 40);
            $table->string('modo_ejecucion', 24)->nullable()->index();
            $table->string('codigo_especialidad', 40)->nullable()->index();
            $table->string('prioridad', 20)->nullable()->index();
            $table->string('motivo_breve', 300)->nullable();
            $table->string('advertencia', 500);
            $table->json('codigos_alerta');
            $table->string('version_reglas_seguridad', 40);
            $table->string('codigo_fallo', 64)->nullable()->index();
            $table->timestampTz('iniciada_en');
            $table->timestampTz('finalizada_en')->nullable();
            $table->timestampsTz();

            $table->index(['usuario_solicitante_id', 'created_at'], 'evaluaciones_usuario_creacion_index');
            $table->index(['estado', 'created_at'], 'evaluaciones_estado_creacion_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones_sintomas');
    }
};
