<?php

namespace Database\Seeders;

use App\Models\TipoMembresia;
use Illuminate\Database\Seeder;

class TipoMembresiaSeeder extends Seeder
{
    /**
     * Ejecuta los registros iniciales de tipos de membresía.
     */
    public function run(): void
    {
        TipoMembresia::factory()->createMany([
            // Tipos de membresía disponibles.
            [
                'nombre' => 'Mensual',
                'duracion_dias' => 30,
                'precio' => 80000,
                'activo' => true,
            ],
            [
                'nombre' => 'Trimestral',
                'duracion_dias' => 90,
                'precio' => 210000,
                'activo' => true,
            ],
            [
                'nombre' => 'Semestral',
                'duracion_dias' => 180,
                'precio' => 380000,
                'activo' => true,
            ],
            [
                'nombre' => 'Anual',
                'duracion_dias' => 365,
                'precio' => 700000,
                'activo' => true,
            ],

            // Tipos de membresía que ya no se ofrecen.
            [
                'nombre' => 'Semanal',
                'duracion_dias' => 7,
                'precio' => 25000,
                'activo' => false,
            ],
            [
                'nombre' => 'Quincenal',
                'duracion_dias' => 15,
                'precio' => 45000,
                'activo' => false,
            ],
        ]);
    }
}