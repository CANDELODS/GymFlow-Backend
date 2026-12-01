<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    /**
     * Define los atributos predeterminados de un cliente.
     *
     * Por defecto, se genera un cliente activo que ha autorizado
     * el tratamiento de sus datos personales.
     */
    public function definition(): array
    {
        return [
            // Genera nombres y apellidos aleatorios.
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),

            // Genera un documento numérico único de 10 dígitos.
            'documento' => fake()->unique()->numerify('##########'),

            // Genera un teléfono móvil colombiano de 10 dígitos.
            'telefono' => fake()->numerify('3#########'),

            // El cliente estará habilitado por defecto.
            'activo' => true,

            // Por defecto, el cliente autoriza el tratamiento de sus datos.
            'autorizacion_tratamiento' => true,

            // La fecha de autorización debe existir cuando hay autorización.
            'fecha_autorizacion' => fake()->dateTimeBetween('-2 years', 'now'),
        ];
    }

    /**
     * Genera un cliente deshabilitado.
     */
    public function inactivo(): static
    {
        return $this->state([
            'activo' => false,
        ]);
    }

    /**
     * Genera un cliente que no ha autorizado el tratamiento de sus datos.
     *
     * La fecha de autorización debe ser null para cumplir
     * la restricción de integridad definida en la migración.
     */
    public function sinAutorizacion(): static
    {
        return $this->state([
            'autorizacion_tratamiento' => false,
            'fecha_autorizacion' => null,
        ]);
    }
}