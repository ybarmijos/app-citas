<?php

namespace Tests\Unit\OrientacionMedica;

use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Src\OrientacionMedica\Domain\ValueObjects\OrientacionMedica;

class SalidaProveedorTest extends TestCase
{
    public function test_acepta_una_orientacion_estructurada_y_permitida(): void
    {
        $orientacion = OrientacionMedica::desdeSalidaProveedor([
            'especialidad' => 'cardiologia',
            'prioridad' => 'alta',
            'motivo_breve' => 'Los síntomas indicados requieren valoración prioritaria por esta especialidad.',
        ]);

        $this->assertSame('cardiologia', $orientacion->especialidad()->value);
        $this->assertSame('alta', $orientacion->prioridad()->value);
        $this->assertSame('Los síntomas indicados requieren valoración prioritaria por esta especialidad.', $orientacion->motivoBreve());
        $this->assertNotSame('', $orientacion->advertencia());
    }

    #[DataProvider('salidasNoSeguras')]
    public function test_rechaza_salidas_malformadas_o_clinicamente_no_permitidas(array $salida): void
    {
        $this->expectException(DomainException::class);

        OrientacionMedica::desdeSalidaProveedor($salida);
    }

    #[DataProvider('combinacionesEmergenciaContradictorias')]
    public function test_rechaza_combinaciones_de_emergencia_contradictorias(string $especialidad, string $prioridad): void
    {
        $this->expectException(DomainException::class);

        OrientacionMedica::desdeSalidaProveedor([
            'especialidad' => $especialidad,
            'prioridad' => $prioridad,
            'motivo_breve' => 'Se requiere una valoración profesional inmediata.',
        ]);
    }

    public static function combinacionesEmergenciaContradictorias(): iterable
    {
        yield 'especialidad de emergencia sin prioridad de emergencia' => ['emergencia', 'baja'];
        yield 'prioridad de emergencia sin especialidad de emergencia' => ['medicina_general', 'emergencia'];
    }

    public static function salidasNoSeguras(): iterable
    {
        yield 'especialidad no permitida' => [[
            'especialidad' => 'neurologia',
            'prioridad' => 'alta',
            'motivo_breve' => 'Se requiere una valoración profesional.',
        ]];

        yield 'prioridad no permitida' => [[
            'especialidad' => 'medicina_general',
            'prioridad' => 'urgente',
            'motivo_breve' => 'Se requiere una valoración profesional.',
        ]];

        yield 'campo de diagnóstico' => [[
            'especialidad' => 'medicina_general',
            'prioridad' => 'media',
            'motivo_breve' => 'Se requiere una valoración profesional.',
            'diagnostico' => 'gripe',
        ]];

        yield 'indicación de tratamiento' => [[
            'especialidad' => 'medicina_general',
            'prioridad' => 'media',
            'motivo_breve' => 'Debe tomar un medicamento cada ocho horas.',
        ]];

        yield 'afirmación diagnóstica sin campo explícito' => [[
            'especialidad' => 'medicina_general',
            'prioridad' => 'media',
            'motivo_breve' => 'Probablemente tiene gripe y requiere valoración.',
        ]];

        yield 'diagnóstico y prescripción imperativa' => [[
            'especialidad' => 'cardiologia',
            'prioridad' => 'emergencia',
            'motivo_breve' => 'Los síntomas son compatibles con un infarto; tome aspirina ahora.',
        ]];

        yield 'motivo vacío' => [[
            'especialidad' => 'medicina_general',
            'prioridad' => 'baja',
            'motivo_breve' => '',
        ]];
    }
}
