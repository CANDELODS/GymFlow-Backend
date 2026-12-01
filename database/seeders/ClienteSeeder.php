<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    /**
     * Ejecuta los registros iniciales de clientes.
     */
    public function run(): void
    {
        // Clientes activos que han autorizado el tratamiento de sus datos.
        Cliente::factory()
            ->count(35)
            ->create();

        // Clientes inactivos que sí cuentan con autorización.
        Cliente::factory()
            ->count(8)
            ->inactivo()
            ->create();

        // Clientes activos que no han autorizado el tratamiento de sus datos.
        Cliente::factory()
            ->count(5)
            ->sinAutorizacion()
            ->create();

        // Clientes inactivos que tampoco han autorizado el tratamiento de sus datos.
        Cliente::factory()
            ->count(2)
            ->inactivo()
            ->sinAutorizacion()
            ->create();
    }
}