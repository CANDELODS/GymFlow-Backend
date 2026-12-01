<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Ejecuta los seeders principales de la aplicación.
     */
    public function run(): void
    {
        $this->call([
            UsuarioAdministrativoSeeder::class,
            ClienteSeeder::class,
            TipoMembresiaSeeder::class,
            MembresiaAdquiridaSeeder::class,
            AuditoriaSeeder::class,
        ]);
    }
}