<?php

namespace Database\Seeders;

use App\Models\UsuarioAdministrativo;
use Illuminate\Database\Seeder;

class UsuarioAdministrativoSeeder extends Seeder
{
    /**
     * Ejecuta los registros iniciales de usuarios administrativos.
     */
    public function run(): void
    {
        // Usuario principal del sistema.
        UsuarioAdministrativo::factory()
            ->dueno()
            ->create([
                'usuario' => 'admin',
            ]);

        // Cuatro empleados activos y sin intentos fallidos.
        UsuarioAdministrativo::factory()
            ->count(4)
            ->empleado()
            ->create();

        // Empleado deshabilitado.
        UsuarioAdministrativo::factory()
            ->empleado()
            ->inactivo()
            ->create([
                'usuario' => 'empleado.inactivo',
            ]);

        // Empleado activo con intentos fallidos, pero sin bloqueo.
        UsuarioAdministrativo::factory()
            ->empleado()
            ->state([
                'intentos_fallidos' => 3,
            ])
            ->create([
                'usuario' => 'empleado.intentos',
            ]);

        // Empleado bloqueado temporalmente por alcanzar el máximo de intentos.
        UsuarioAdministrativo::factory()
            ->empleado()
            ->bloqueado()
            ->create([
                'usuario' => 'empleado.bloqueado',
            ]);
    }
}