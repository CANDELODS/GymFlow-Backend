<?php

namespace Database\Seeders;

use App\Models\MembresiaAdquirida;
use App\Models\RegistroModificacion;
use App\Models\UsuarioAdministrativo;
use Illuminate\Database\Seeder;

class AuditoriaSeeder extends Seeder
{
    public function run(): void
    {
        $membresias = MembresiaAdquirida::query()
            ->inRandomOrder()
            ->limit(30)
            ->get();

        $duenos = UsuarioAdministrativo::query()
            ->where('rol', 'dueno')
            ->where('activo', true)
            ->get();

        foreach ($membresias as $membresia) {
            $cambios = fake()->numberBetween(1, 2);

            $registro = RegistroModificacion::create([
                'id_membresia_adquirida' => $membresia->id_membresia_adquirida,
                'id_usuario' => $duenos->random()->id_usuario,
                'fecha_hora' => now(),
                'motivo' => 'Actualización de información de la membresía.',
            ]);

            // Registrar el cambio del valor pagado.
            if ($cambios >= 1) {
                $valorActual = number_format(
                    $membresia->valor_pagado,
                    2,
                    '.',
                    ''
                );

                $valorAnterior = number_format(
                    $membresia->valor_pagado + 10000,
                    2,
                    '.',
                    ''
                );

                $registro->detalles()->create([
                    'campo_modificado' => 'valor_pagado',
                    'valor_anterior' => $valorAnterior,
                    'valor_nuevo' => $valorActual,
                ]);
            }

            // Registrar el cambio del método de pago.
            if ($cambios === 2) {
                $metodosPago = [
                    'efectivo',
                    'nequi',
                    'bancolombia',
                    'otro',
                ];

                $metodosAnteriores = array_values(
                    array_filter(
                        $metodosPago,
                        fn ($metodo) => $metodo !== $membresia->metodo_pago
                    )
                );

                $registro->detalles()->create([
                    'campo_modificado' => 'metodo_pago',
                    'valor_anterior' => fake()->randomElement($metodosAnteriores),
                    'valor_nuevo' => $membresia->metodo_pago,
                ]);
            }
        }
    }
}