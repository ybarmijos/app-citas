<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llamadas_proveedor_ia', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('evaluacion_sintomas_id')
                ->constrained('evaluaciones_sintomas')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('numero_intento');
            $table->string('proveedor', 24)->index();
            $table->string('modelo', 120)->nullable();
            $table->string('estado', 24)->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('proveedor_request_id')->nullable();
            $table->unsignedInteger('latencia_ms');
            $table->unsignedInteger('tokens_entrada')->nullable();
            $table->unsignedInteger('tokens_salida')->nullable();
            $table->unsignedInteger('tokens_totales')->nullable();
            $table->unsignedInteger('retry_after_segundos')->nullable();
            $table->unsignedBigInteger('solicitudes_restantes')->nullable();
            $table->unsignedBigInteger('tokens_restantes')->nullable();
            $table->string('version_prompt', 40);
            $table->string('version_esquema', 40);
            $table->char('hash_solicitud', 64)->nullable();
            $table->char('hash_respuesta', 64)->nullable();
            $table->string('codigo_error', 64)->nullable()->index();
            $table->timestampTz('iniciada_en');
            $table->timestampTz('finalizada_en');
            $table->timestampsTz();

            $table->unique(
                ['evaluacion_sintomas_id', 'numero_intento'],
                'llamadas_ia_evaluacion_intento_unique',
            );
            $table->index(['proveedor', 'estado', 'created_at'], 'llamadas_ia_proveedor_estado_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llamadas_proveedor_ia');
    }
};
