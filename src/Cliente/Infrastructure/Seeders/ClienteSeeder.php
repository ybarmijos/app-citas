<?php

namespace Src\Cliente\Infrastructure\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;

class ClienteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = fake();

        DB::transaction(function () use ($faker): void {
            $usedDocumentNumbers = array_fill_keys(
                ClienteEloquentModel::query()->pluck('numero_documento')->all(),
                true,
            );
            $usedEmails = array_fill_keys(
                ClienteEloquentModel::query()->pluck('email')->all(),
                true,
            );

            for ($index = 0; $index < 2_000; $index++) {
                do {
                    $documentNumber = $faker->numerify('##########');
                    $email = $faker->safeEmail();
                } while (isset($usedDocumentNumbers[$documentNumber]) || isset($usedEmails[$email]));

                $usedDocumentNumbers[$documentNumber] = true;
                $usedEmails[$email] = true;

                ClienteEloquentModel::create([
                    'id' => (string) Str::uuid(),
                    'tipo_documento' => $faker->randomElement(['DNI', 'RUC', 'CE', 'PASAPORTE']),
                    'numero_documento' => $documentNumber,
                    'razon_social' => $faker->company(),
                    'direccion' => $faker->address(),
                    'telefono' => $faker->phoneNumber(),
                    'email' => $email,
                ]);
            }
        });
    }
}
