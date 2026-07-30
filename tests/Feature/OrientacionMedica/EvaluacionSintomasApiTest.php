<?php

namespace Tests\Feature\OrientacionMedica;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Tests\TestCase;

class EvaluacionSintomasApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.groq', [
            'key' => 'clave-solo-para-http-falso',
            'base_url' => 'https://api.groq.com/openai/v1',
            'model' => 'openai/gpt-oss-20b',
            'timeout' => 2,
            'max_retries' => 0,
        ]);

        $this->crearEsquemaAcotado();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Http::preventStrayRequests();
    }

    public function test_una_respuesta_groq_valida_se_verifica_y_persiste_sin_exponer_datos_tecnicos(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response([
                'id' => 'completion-test-id',
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'especialidad' => 'cardiologia',
                            'prioridad' => 'alta',
                            'motivo_breve' => 'Los signos informados ameritan valoración prioritaria por cardiología.',
                        ], JSON_THROW_ON_ERROR),
                    ],
                ]],
                'usage' => [
                    'prompt_tokens' => 110,
                    'completion_tokens' => 30,
                    'total_tokens' => 140,
                ],
            ], 200, [
                'x-groq-request-id' => 'request-test-id',
                'x-ratelimit-remaining-requests' => '20',
                'x-ratelimit-remaining-tokens' => '9000',
            ]),
        ]);

        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');
        Sanctum::actingAs($usuario);

        $respuesta = $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada([
            'sintomasPrincipales' => ['Palpitaciones; contacto persona@example.com. Me llamo Ana Pérez'],
            'nivelDolor' => 5,
            'urgenciaPercibida' => 'alta',
            'antecedentesRelevantes' => 'Teléfono +51 987 654 321. Ana Pérez vive en Calle Falsa 123',
            'observaciones' => 'Documento AB12345678. Mi dirección es Avenida Siempre Viva 742',
        ]));

        $respuesta
            ->assertCreated()
            ->assertJsonPath('data.especialidad', 'cardiologia')
            ->assertJsonPath('data.prioridad', 'alta')
            ->assertJsonPath('data.modoEjecucion', 'groq');

        Http::assertSent(function ($solicitud): bool {
            $contenido = $solicitud['messages'][1]['content'];

            return !str_contains($contenido, 'persona@example.com')
                && !str_contains($contenido, '+51 987 654 321')
                && !str_contains($contenido, 'AB12345678')
                && !str_contains($contenido, 'Ana Pérez')
                && !str_contains($contenido, 'Calle Falsa 123')
                && !str_contains($contenido, 'Avenida Siempre Viva 742')
                && substr_count($contenido, '[dato_redactado]') === 6
                && $solicitud->url() === 'https://api.groq.com/openai/v1/chat/completions'
                && $solicitud['response_format']['type'] === 'json_schema'
                && $solicitud['response_format']['json_schema']['schema']['additionalProperties'] === false
                && !array_key_exists('minLength', $solicitud['response_format']['json_schema']['schema']['properties']['motivo_breve'])
                && !array_key_exists('maxLength', $solicitud['response_format']['json_schema']['schema']['properties']['motivo_breve'])
                && $solicitud->hasHeader('Authorization');
        });

        $this->assertDatabaseHas('llamadas_proveedor_ia', [
            'proveedor' => 'groq',
            'estado' => 'exitosa',
            'http_status' => 200,
            'proveedor_request_id' => 'request-test-id',
            'tokens_totales' => 140,
        ]);
        $this->assertDatabaseMissing('llamadas_proveedor_ia', ['proveedor' => 'simulado']);

        $datos = $respuesta->json('data');
        foreach (['diagnostico', 'tratamiento', 'medicacion', 'intentos', 'errorTecnico', 'hashSolicitud', 'tokens'] as $campo) {
            $this->assertArrayNotHasKey($campo, $datos);
        }
        $this->assertStringNotContainsString('clave-solo-para-http-falso', $respuesta->getContent());
        $this->assertStringNotContainsString('request-test-id', $respuesta->getContent());
    }

    public function test_sin_clave_falla_sin_fabricar_orientacion_ni_llamada(): void
    {
        config()->set('services.groq.key', '');
        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');
        Sanctum::actingAs($usuario);

        $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada([
            'sintomasPrincipales' => ['Erupción en la piel'],
        ]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('llamadas_proveedor_ia', 0);
        $this->assertDatabaseHas('evaluaciones_sintomas', [
            'estado' => 'fallida',
            'estado_tecnico' => 'fallida',
            'modo_ejecucion' => null,
            'codigo_fallo' => 'proveedor_no_configurado',
        ]);
    }

    #[DataProvider('fallosGroq')]
    public function test_un_fallo_groq_persiste_el_intento_y_falla_sin_simulacion(string $fallo, string $codigo): void
    {
        if ($fallo === 'timeout') {
            Http::fake(['*' => Http::failedConnection('tiempo agotado de prueba')]);
        } elseif ($fallo === 'rate_limit') {
            Http::fake(['*' => Http::response([], 429, ['retry-after' => '30'])]);
        } elseif ($fallo === 'server_error') {
            Http::fake(['*' => Http::response([], 503)]);
        } else {
            Http::fake(['*' => Http::response([
                'choices' => [['message' => ['content' => '{json-invalido']]],
            ])]);
        }

        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');
        Sanctum::actingAs($usuario);

        $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada())
            ->assertStatus(503)
            ->assertJsonPath('message', 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.');

        $this->assertDatabaseCount('llamadas_proveedor_ia', 1);
        $this->assertDatabaseHas('llamadas_proveedor_ia', [
            'numero_intento' => 1,
            'proveedor' => 'groq',
            'estado' => 'fallida',
            'codigo_error' => $codigo,
        ]);
        $this->assertDatabaseHas('evaluaciones_sintomas', [
            'estado' => 'fallida',
            'modo_ejecucion' => 'groq',
            'codigo_fallo' => $codigo,
        ]);
        $this->assertDatabaseMissing('llamadas_proveedor_ia', ['proveedor' => 'simulado']);
    }

    public static function fallosGroq(): iterable
    {
        yield 'límite de tasa' => ['rate_limit', 'limite_tasa'];
        yield 'error 5xx' => ['server_error', 'proveedor_no_disponible'];
        yield 'timeout o conexión' => ['timeout', 'conexion_proveedor'];
        yield 'JSON inválido' => ['invalid_json', 'salida_json_invalida'];
    }

    public function test_como_maximo_realiza_un_reintento_configurado_y_registra_ambos_intentos(): void
    {
        config()->set('services.groq.max_retries', 1);
        Http::fake([
            '*' => Http::sequence()
                ->push([], 503)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'especialidad' => 'medicina_general',
                                'prioridad' => 'media',
                                'motivo_breve' => 'Los síntomas informados pueden valorarse inicialmente por medicina general.',
                            ], JSON_THROW_ON_ERROR),
                        ],
                    ]],
                ], 200),
        ]);

        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');
        Sanctum::actingAs($usuario);

        $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada())
            ->assertCreated()
            ->assertJsonPath('data.modoEjecucion', 'groq');

        Http::assertSentCount(2);
        $this->assertDatabaseCount('llamadas_proveedor_ia', 2);
        $this->assertDatabaseHas('llamadas_proveedor_ia', [
            'numero_intento' => 1,
            'proveedor' => 'groq',
            'estado' => 'fallida',
        ]);
        $this->assertDatabaseHas('llamadas_proveedor_ia', [
            'numero_intento' => 2,
            'proveedor' => 'groq',
            'estado' => 'exitosa',
        ]);
    }

    public function test_rechaza_entradas_invalidas_e_identificadores_no_permitidos(): void
    {
        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');
        Sanctum::actingAs($usuario);

        $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada([
            'edad' => 200,
            'nivelDolor' => 20,
            'email' => 'persona@example.com',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['edad', 'nivelDolor', 'entrada']);

        Http::assertNothingSent();
    }

    public function test_solo_el_propietario_o_quien_tenga_permiso_global_puede_consultar(): void
    {
        $this->prepararRespuestaGroqExitosa();
        $propietario = $this->usuarioConPermisos(
            'symptom_evaluations.create',
            'symptom_evaluations.view_own',
        );
        Sanctum::actingAs($propietario);

        $id = $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada())
            ->assertCreated()
            ->json('data.id');

        $this->getJson("/api/v1/evaluaciones-sintomas/{$id}")->assertOk();

        $otroUsuario = $this->usuarioConPermisos('symptom_evaluations.view_own');
        Sanctum::actingAs($otroUsuario);
        $this->getJson("/api/v1/evaluaciones-sintomas/{$id}")->assertForbidden();

        $usuarioGlobal = $this->usuarioConPermisos('symptom_evaluations.view');
        Sanctum::actingAs($usuarioGlobal);
        $this->getJson("/api/v1/evaluaciones-sintomas/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id);
    }

    public function test_un_usuario_inactivo_no_puede_crear_ni_consultar_evaluaciones(): void
    {
        $this->prepararRespuestaGroqExitosa();
        $usuario = $this->usuarioConPermisos(
            'symptom_evaluations.create',
            'symptom_evaluations.view_own',
        );
        Sanctum::actingAs($usuario);
        $id = $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada())
            ->assertCreated()
            ->json('data.id');
        $usuario->update(['is_active' => false]);
        $this->postJson('/api/v1/evaluaciones-sintomas', $this->entrada())->assertForbidden();
        $this->getJson("/api/v1/evaluaciones-sintomas/{$id}")->assertForbidden();
        $this->assertDatabaseCount('evaluaciones_sintomas', 1);
    }

    public function test_solo_las_rutas_post_de_creacion_tienen_throttle(): void
    {
        foreach (['evaluaciones-sintomas.store', 'orientacion-medica.store'] as $nombre) {
            $this->assertContains('throttle:3,1', Route::getRoutes()->getByName($nombre)->gatherMiddleware());
        }

        foreach (['evaluaciones-sintomas.show', 'orientacion-medica.index'] as $nombre) {
            $this->assertNotContains('throttle:3,1', Route::getRoutes()->getByName($nombre)->gatherMiddleware());
        }
    }

    public function test_un_usuario_autorizado_puede_ver_el_formulario_web(): void
    {
        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');

        $this->actingAs($usuario)
            ->get('/orientacion-medica')
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('OrientacionMedica/Index')
                ->where('resultado', null)
                ->where('auth.user.permissions', fn ($permisos) => $permisos
                    ->contains('symptom_evaluations.create')));
    }

    public function test_el_formulario_web_rechaza_usuarios_sin_permiso_o_inactivos(): void
    {
        $sinPermiso = $this->usuarioConPermisos();
        $this->actingAs($sinPermiso)->get('/orientacion-medica')->assertForbidden();

        $inactivo = $this->usuarioConPermisos('symptom_evaluations.create');
        $inactivo->update(['is_active' => false]);
        $this->actingAs($inactivo)
            ->get('/orientacion-medica')
            ->assertRedirect(route('login'));
    }

    public function test_el_envio_web_entrega_un_resultado_seguro_mediante_inertia(): void
    {
        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'especialidad' => 'dermatologia',
                'prioridad' => 'media',
                'motivo_breve' => 'Se requiere una valoración profesional por esta especialidad.',
            ], JSON_THROW_ON_ERROR)]]],
        ])]);
        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');

        $this->actingAs($usuario)
            ->followingRedirects()
            ->post('/orientacion-medica', $this->entrada([
                'sintomasPrincipales' => ['Erupción persistente en la piel'],
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('OrientacionMedica/Index')
                ->where('resultado.especialidad', 'dermatologia')
                ->where('resultado.prioridad', 'media')
                ->where('resultado.modoEjecucion', 'groq')
                ->has('resultado.motivoBreve')
                ->has('resultado.advertencia')
                ->missing('resultado.diagnostico')
                ->missing('resultado.intentos'));
    }

    public function test_el_formulario_web_muestra_error_controlado_si_groq_no_esta_disponible(): void
    {
        config()->set('services.groq.key', '');
        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');

        $this->actingAs($usuario)
            ->from('/orientacion-medica')
            ->post('/orientacion-medica', $this->entrada())
            ->assertRedirect('/orientacion-medica')
            ->assertSessionHas('error', 'No fue posible obtener una orientación de Groq en este momento. Intente nuevamente más tarde.')
            ->assertSessionMissing('orientacionResultado');
        Http::assertNothingSent();
        $this->assertDatabaseHas('evaluaciones_sintomas', ['estado' => 'fallida']);
        $this->assertDatabaseMissing('llamadas_proveedor_ia', ['proveedor' => 'simulado']);
    }

    public function test_el_envio_web_con_errores_regresa_con_validacion_y_datos_previos(): void
    {
        $usuario = $this->usuarioConPermisos('symptom_evaluations.create');

        $this->actingAs($usuario)
            ->from('/orientacion-medica')
            ->post('/orientacion-medica', $this->entrada([
                'edad' => 200,
                'sintomasPrincipales' => [],
            ]))
            ->assertRedirect('/orientacion-medica')
            ->assertSessionHasErrors(['edad', 'sintomasPrincipales'])
            ->assertSessionHasInput('edad', 200);
    }

    private function prepararRespuestaGroqExitosa(): void
    {
        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'especialidad' => 'medicina_general',
                'prioridad' => 'media',
                'motivo_breve' => 'La información puede ser valorada inicialmente por medicina general.',
            ], JSON_THROW_ON_ERROR)]]],
        ])]);
    }

    private function crearEsquemaAcotado(): void
    {
        Schema::disableForeignKeyConstraints();

        (require base_path('src/Auth/Infrastructure/Migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require base_path('database/migrations/2026_07_15_003300_add_is_active_to_users_table.php'))->up();
        (require base_path('database/migrations/2026_07_15_003225_create_permission_tables.php'))->up();

        $migraciones = glob(base_path('src/OrientacionMedica/Infrastructure/Migrations/*.php'));
        $this->assertCount(2, $migraciones, 'El contexto debe contener exactamente dos migraciones.');

        foreach ($migraciones as $migracion) {
            (require $migracion)->up();
        }

        Schema::enableForeignKeyConstraints();
    }

    private function usuarioConPermisos(string ...$permisos): UserEloquentModel
    {
        $usuario = UserEloquentModel::create([
            'name' => 'Usuario de prueba',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password-de-prueba',
        ]);

        foreach ($permisos as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }

        $usuario->givePermissionTo($permisos);

        return $usuario;
    }

    private function entrada(array $cambios = []): array
    {
        return array_replace([
            'edad' => 34,
            'genero' => 'no_especificado',
            'sintomasPrincipales' => ['Malestar general'],
            'duracionCantidad' => 2,
            'duracionUnidad' => 'dias',
            'nivelDolor' => 2,
            'tieneFiebre' => false,
            'dificultadRespiratoria' => false,
            'dolorToracico' => false,
            'antecedentesRelevantes' => null,
            'urgenciaPercibida' => 'baja',
            'observaciones' => null,
        ], $cambios);
    }
}
