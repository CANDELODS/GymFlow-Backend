<?php

namespace App\Http\Controllers;

use App\Actions\Resumen\ConsultarResumenGimnasio;
use App\Http\Requests\Resumen\ConsultarResumenRequest;
use App\Http\Resources\ResumenGimnasioResource;

class ResumenController extends Controller
{
    /**
     * Consulta el resumen general del gimnasio.
     */
    public function index(
        ConsultarResumenRequest $request,
        ConsultarResumenGimnasio $consultarResumenGimnasio
    ) {
        // Ejecutamos la acción con los filtros previamente validados.
        $resumen = $consultarResumenGimnasio->ejecutar(
            $request->validated()
        );

        // Devolvemos el resumen mediante su Resource.
        return response()->json([
            'mensaje' => 'Resumen del gimnasio consultado correctamente.',
            'resumen' => new ResumenGimnasioResource($resumen),
        ], 200);
    }
}