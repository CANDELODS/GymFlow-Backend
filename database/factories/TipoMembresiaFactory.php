<?php

namespace Database\Factories;

use App\Models\TipoMembresia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TipoMembresia>
 */
class TipoMembresiaFactory extends Factory
{
    protected $model = TipoMembresia::class;

    /**
     * Define los atributos predeterminados de un tipo de membresía.
     *
     * Genera nombres únicos y valores aleatorios válidos para
     * facilitar la creación de diferentes tipos de membresía.
     */
    public function definition(): array
    {
        return [
            // Genera un nombre único para evitar conflictos con la restricción UNIQUE.
            'nombre' => 'Plan ' . fake()->unique()->words(2, true),

            // La duración debe ser mayor que cero.
            'duracion_dias' => fake()->numberBetween(1, 365),

            // El precio debe ser mayor que cero.
            'precio' => fake()->randomFloat(2, 10000, 1000000),

            // Los tipos de membresía estarán activos por defecto.
            'activo' => true,
        ];
    }

    /**
     * Genera un tipo de membresía deshabilitado.
     */
    public function inactivo(): static
    {
        return $this->state([
            'activo' => false,
        ]);
    }
}