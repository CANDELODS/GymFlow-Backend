<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResumenGimnasioResource extends JsonResource
{
    /**
     * Transforma el resumen del gimnasio en una respuesta JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'membresias_activas' => $this['membresias_activas'],
            'membresias_por_vencer' => $this['membresias_por_vencer'],
            'membresias_vencidas' => $this['membresias_vencidas'],
            'clientes_sin_membresia_vigente' => $this['clientes_sin_membresia_vigente'],
            'ingresos_membresias' => $this['ingresos_membresias'],
            'membresias_vendidas' => $this['membresias_vendidas'],
            'periodo' => [
                'fecha_inicio' => $this['periodo']['fecha_inicio'],
                'fecha_fin' => $this['periodo']['fecha_fin'],
            ],
        ];
    }
}