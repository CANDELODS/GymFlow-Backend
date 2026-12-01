<?php

namespace Database\Factories;

use App\Models\UsuarioAdministrativo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsuarioAdministrativo>
 */
class UsuarioAdministrativoFactory extends Factory
{
    protected $model = UsuarioAdministrativo::class;

    /**
     * Define los atributos predeterminados de un usuario administrativo.
     *
     * Por defecto, se genera un empleado activo, sin intentos fallidos
     * y sin bloqueo temporal.
     */
    public function definition(): array
    {
        return [
            // Faker genera un nombre de usuario único.
            'usuario' => fake()->unique()->userName(),

            // El cast "hashed" del modelo se encarga de cifrar la contraseña.
            'password' => 'GymFlow2026!',

            // Los usuarios generados por defecto tendrán el rol de empleado.
            'rol' => 'empleado',

            // El usuario estará habilitado para acceder al sistema.
            'activo' => true,

            // Estado inicial del control de intentos fallidos.
            'intentos_fallidos' => 0,

            // Un usuario sin bloqueos tiene este campo en null.
            'bloqueado_hasta' => null,
        ];
    }

    /**
     * Genera un usuario administrativo con el rol de dueño.
     */
    public function dueno(): static
    {
        // state() modifica únicamente los atributos que indicamos. Los demás conservan sus valores predeterminados
        return $this->state([
            'rol' => 'dueno',
        ]);
    }

    /**
     * Genera explícitamente un usuario administrativo con el rol de empleado.
     */
    public function empleado(): static
    {
        return $this->state([
            'rol' => 'empleado',
        ]);
    }

    /**
     * Genera un usuario administrativo deshabilitado.
     */
    public function inactivo(): static
    {
        return $this->state([
            'activo' => false,
        ]);
    }

    /**
     * Genera un usuario con el máximo de intentos fallidos
     * y un bloqueo temporal vigente.
     *
     * El bloqueo se establece durante 15 minutos, de acuerdo
     * con la política de autenticación de GymFlow.
     */
    public function bloqueado(): static
    {
        return $this->state([
            'intentos_fallidos' => 5,
            'bloqueado_hasta' => now()->addMinutes(15),
        ]);
    }
}