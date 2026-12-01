<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\MembresiaAdquirida;
use App\Models\TipoMembresia;
use App\Models\UsuarioAdministrativo;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class MembresiaAdquiridaSeeder extends Seeder
{
    /**
     * Ejecuta los registros iniciales de membresías adquiridas.
     */
    public function run(): void
    {
        $clientes = Cliente::query()
            ->inRandomOrder()
            ->get();

        $usuarios = UsuarioAdministrativo::all();

        $tiposActivos = TipoMembresia::query()
            ->where('activo', true)
            ->get();

        $tiposInactivos = TipoMembresia::query()
            ->where('activo', false)
            ->get();

        // Los primeros ocho clientes no tendrán adquisiciones.
        $clientesConUnaMembresia = $clientes->slice(8, 10)->values();

        // Los siguientes 32 clientes tendrán historiales de adquisiciones.
        $clientesConHistorial = $clientes->slice(18)->values();

        // Distribuimos los estados de las últimas adquisiciones.
        $estadosUnaMembresia = [
            'activa',
            'activa',
            'activa',
            'activa',
            'porVencer',
            'porVencer',
            'porVencer',
            'vencida',
            'vencida',
            'vencida',
        ];

        // Cuatro clientes adicionales por estado respecto al grupo anterior.
        $estadosConHistorial = [
            ...array_fill(0, 10, 'activa'),
            ...array_fill(0, 11, 'porVencer'),
            ...array_fill(0, 11, 'vencida'),
        ];

        shuffle($estadosConHistorial);

        // Clientes con una sola adquisición.
        foreach ($clientesConUnaMembresia as $indice => $cliente) {
            $this->crearUltimaMembresia(
                $cliente,
                $estadosUnaMembresia[$indice],
                $usuarios
            );
        }

        // Clientes con múltiples adquisiciones e historial.
        foreach ($clientesConHistorial as $indice => $cliente) {
            $ultimaMembresia = $this->crearUltimaMembresia(
                $cliente,
                $estadosConHistorial[$indice],
                $usuarios
            );

            // Cada cliente tendrá entre dos y cuatro adquisiciones en total.
            $cantidadHistoriales = fake()->numberBetween(1, 3);

            $this->crearHistorial(
                $ultimaMembresia,
                $cantidadHistoriales,
                $tiposActivos,
                $tiposInactivos,
                $usuarios
            );
        }
    }

    /**
     * Crea la adquisición más reciente de un cliente según el estado indicado.
     */
    private function crearUltimaMembresia(
        Cliente $cliente,
        string $estado,
        Collection $usuarios
    ): MembresiaAdquirida {
        $factory = MembresiaAdquirida::factory()
            ->state([
                'id_cliente' => $cliente->id_cliente,
                'id_usuario_registro' => $usuarios->random()->id_usuario,
            ]);

        return $factory->{$estado}()->create();
    }

    /**
     * Genera adquisiciones históricas anteriores a la última membresía.
     *
     * Las adquisiciones se crean en períodos consecutivos, sin superponer
     * sus fechas de vigencia.
     */
    private function crearHistorial(
        MembresiaAdquirida $ultimaMembresia,
        int $cantidadHistoriales,
        Collection $tiposActivos,
        Collection $tiposInactivos,
        Collection $usuarios
    ): void {
        // La primera adquisición histórica termina el día anterior
        // al inicio de la última membresía.
        $fechaFinAnterior = Carbon::parse($ultimaMembresia->fecha_inicio)
            ->subDay()
            ->setTime(23, 59, 59);

        for ($indice = 0; $indice < $cantidadHistoriales; $indice++) {

            // Incorporamos tipos inactivos en parte del historial para
            // representar planes que dejaron de ofrecerse.
            $usarTipoInactivo = $tiposInactivos->isNotEmpty()
                && $indice % 3 === 0;

            $tipoMembresia = $usarTipoInactivo
                ? $tiposInactivos->random()
                : $tiposActivos->random();

            $duracion = $tipoMembresia->duracion_dias;

            // Calculamos las fechas respetando la duración del snapshot.
            $fechaInicio = $fechaFinAnterior->copy()
                ->startOfDay()
                ->subDays($duracion - 1);

            $fechaVencimiento = $fechaInicio->copy()
                ->addDays($duracion - 1)
                ->setTime(23, 59, 59);

            MembresiaAdquirida::factory()->create([
                'id_cliente' => $ultimaMembresia->id_cliente,
                'id_tipo_membresia' => $tipoMembresia->id_tipo_membresia,
                'id_usuario_registro' => $usuarios->random()->id_usuario,
                'nombre_tipo_snapshot' => $tipoMembresia->nombre,
                'duracion_dias_snapshot' => $duracion,
                'fecha_inicio' => $fechaInicio,
                'fecha_vencimiento' => $fechaVencimiento,
                'valor_pagado' => $tipoMembresia->precio,
                'metodo_pago' => fake()->randomElement([
                    'efectivo',
                    'nequi',
                    'bancolombia',
                    'otro',
                ]),
            ]);

            // La siguiente adquisición histórica debe terminar
            // el día anterior al inicio de la que acabamos de crear.
            $fechaFinAnterior = $fechaInicio->copy()
                ->subDay()
                ->setTime(23, 59, 59);
        }
    }
}