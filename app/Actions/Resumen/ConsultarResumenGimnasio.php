<?php

namespace App\Actions\Resumen;

use App\Models\Cliente;
use App\Models\MembresiaAdquirida;

class ConsultarResumenGimnasio
{
    /**
     * Consulta los indicadores generales del gimnasio y las métricas
     * correspondientes al período seleccionado.
     *
     * @return array<string, mixed>
     */
    public function ejecutar(array $filtros): array
    {
        // Definimos el período de consulta.
        // Si no se proporcionan fechas, utilizamos el mes actual.
        $fechaInicio = $filtros['fecha_inicio']
            ?? now()->startOfMonth()->toDateString();

        $fechaFin = $filtros['fecha_fin']
            ?? now()->endOfMonth()->toDateString();

        // Obtenemos las fechas de referencia para clasificar las membresías.
        $hoy = now()->toDateString();
        $limite = now()->addDays(10)->toDateString();

        // Consultamos la cantidad de clientes cuya última membresía se encuentra activa.
        $membresiasActivas = Cliente::query()
            ->whereHas('ultimaMembresiaAdquirida', function ($query) use ($limite) {
                $query->whereDate('fecha_vencimiento', '>', $limite);
            })
            ->count();

        // Consultamos la cantidad de clientes cuya última membresía se encuentra próxima a vencer.
        $membresiasPorVencer = Cliente::query()
            ->whereHas('ultimaMembresiaAdquirida', function ($query) use ($hoy, $limite) {
                $query->whereDate('fecha_vencimiento', '>=', $hoy)
                    ->whereDate('fecha_vencimiento', '<=', $limite);
            })
            ->count();

        // Consultamos la cantidad de clientes cuya última membresía se encuentra vencida.
        $membresiasVencidas = Cliente::query()
            ->whereHas('ultimaMembresiaAdquirida', function ($query) use ($hoy) {
                $query->whereDate('fecha_vencimiento', '<', $hoy);
            })
            ->count();

        // Consultamos los clientes que nunca han adquirido una membresía
        // o cuya última membresía se encuentra vencida.
        $clientesSinMembresiaVigente = Cliente::query()
            ->whereDoesntHave('ultimaMembresiaAdquirida')
            ->orWhereHas('ultimaMembresiaAdquirida', function ($query) use ($hoy) {
                $query->whereDate('fecha_vencimiento', '<', $hoy);
            })
            ->count();

        // Inicializamos la consulta de membresías adquiridas
        // aplicando el período seleccionado sobre la fecha de inicio.
        $consultaPeriodo = MembresiaAdquirida::query()
            ->whereBetween('fecha_inicio', [$fechaInicio, $fechaFin]);

        // Calculamos los ingresos correspondientes al período.
        $ingresosMembresias = $consultaPeriodo->sum('valor_pagado');

        // Calculamos la cantidad de membresías adquiridas durante el período.
        $membresiasVendidas = $consultaPeriodo->count();

        // Devolvemos los indicadores del resumen del gimnasio.
        return [
            'membresias_activas' => $membresiasActivas,
            'membresias_por_vencer' => $membresiasPorVencer,
            'membresias_vencidas' => $membresiasVencidas,
            'clientes_sin_membresia_vigente' => $clientesSinMembresiaVigente,
            'ingresos_membresias' => number_format(
                $ingresosMembresias,
                2,
                '.',
                ''
            ),
            'membresias_vendidas' => $membresiasVendidas,
            'periodo' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
            ],
        ];
    }
}