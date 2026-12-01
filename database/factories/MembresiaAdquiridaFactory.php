<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\MembresiaAdquirida;
use App\Models\TipoMembresia;
use App\Models\UsuarioAdministrativo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<MembresiaAdquirida>
 */
class MembresiaAdquiridaFactory extends Factory
{
    protected $model = MembresiaAdquirida::class;

    /**
     * Define los atributos predeterminados de una membresía adquirida.
     *
     * Selecciona un tipo de membresía activo y utiliza su información
     * para generar los snapshots y calcular la fecha de vencimiento.
     */
    public function definition(): array
    {
        // Buscamos un tipo de membresía que esté disponible.
        $tipoMembresia = TipoMembresia::query()
            ->where('activo', true)
            ->inRandomOrder()
            ->first();

        // Si no existen tipos activos, creamos uno para poder continuar.
        $tipoMembresia ??= TipoMembresia::factory()->create();

        // Generamos una fecha de inicio dentro de los últimos seis meses.
        $fechaInicio = fake()->dateTimeBetween('-6 months', 'now');

        // Calculamos el vencimiento utilizando la duración del snapshot.
        $fechaVencimiento = Carbon::parse($fechaInicio)
            ->addDays($tipoMembresia->duracion_dias - 1)
            ->setTime(23, 59, 59);

        return [
            // Si no se especifica un cliente, Laravel creará uno automáticamente.
            'id_cliente' => Cliente::factory(),

            // Relacionamos la adquisición con el tipo de membresía seleccionado.
            'id_tipo_membresia' => $tipoMembresia->id_tipo_membresia,

            // Si no se especifica un usuario, se creará uno automáticamente.
            'id_usuario_registro' => UsuarioAdministrativo::factory(),

            // Conservamos una copia de los datos del tipo de membresía.
            'nombre_tipo_snapshot' => $tipoMembresia->nombre,
            'duracion_dias_snapshot' => $tipoMembresia->duracion_dias,

            // Datos correspondientes al período de vigencia.
            'fecha_inicio' => $fechaInicio,
            'fecha_vencimiento' => $fechaVencimiento,

            // El valor pagado corresponde al precio del tipo seleccionado.
            'valor_pagado' => $tipoMembresia->precio,

            // Seleccionamos uno de los métodos de pago permitidos.
            'metodo_pago' => fake()->randomElement([
                'efectivo',
                'nequi',
                'bancolombia',
                'otro',
            ]),
        ];
    }

    /**
     * Genera una membresía cuya fecha de vencimiento corresponde al día anterior.
     */
    public function vencida(): static
    {
        return $this->state(function (array $attributes) {
            // Recuperamos la duración almacenada en el snapshot.
            $duracion = $attributes['duracion_dias_snapshot'];

            // Establecemos el vencimiento al final del día anterior.
            $fechaVencimiento = Carbon::yesterday()
                ->setTime(23, 59, 59);

            // Calculamos la fecha de inicio respetando la duración.
            $fechaInicio = Carbon::parse($fechaVencimiento)
                ->subDays($duracion - 1)
                ->startOfDay();

            return [
                'fecha_inicio' => $fechaInicio,
                'fecha_vencimiento' => $fechaVencimiento,
            ];
        });
    }

    /**
     * Genera una membresía que vencerá entre hoy y los próximos diez días.
     */
    public function porVencer(): static
    {
        return $this->state(function (array $attributes) {
            // Recuperamos la duración almacenada en el snapshot.
            $duracion = $attributes['duracion_dias_snapshot'];

            // Seleccionamos cuántos días faltan para el vencimiento.
            $diasHastaVencer = fake()->numberBetween(0, 10);

            // Calculamos la fecha de vencimiento.
            $fechaVencimiento = Carbon::today()
                ->addDays($diasHastaVencer)
                ->setTime(23, 59, 59);

            // Calculamos la fecha de inicio respetando la duración.
            $fechaInicio = Carbon::parse($fechaVencimiento)
                ->subDays($duracion - 1)
                ->startOfDay();

            return [
                'fecha_inicio' => $fechaInicio,
                'fecha_vencimiento' => $fechaVencimiento,
            ];
        });
    }

    /**
     * Genera una membresía que vencerá dentro de 11 a 30 días.
     */
    public function activa(): static
    {
        return $this->state(function (array $attributes) {
            // Recuperamos la duración almacenada en el snapshot.
            $duracion = $attributes['duracion_dias_snapshot'];

            // Seleccionamos cuántos días faltan para el vencimiento.
            $diasHastaVencer = fake()->numberBetween(11, 30);

            // Calculamos la fecha de vencimiento.
            $fechaVencimiento = Carbon::today()
                ->addDays($diasHastaVencer)
                ->setTime(23, 59, 59);

            // Calculamos la fecha de inicio respetando la duración.
            $fechaInicio = Carbon::parse($fechaVencimiento)
                ->subDays($duracion - 1)
                ->startOfDay();

            return [
                'fecha_inicio' => $fechaInicio,
                'fecha_vencimiento' => $fechaVencimiento,
            ];
        });
    }
}