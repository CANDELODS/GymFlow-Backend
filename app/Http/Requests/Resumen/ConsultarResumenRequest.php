<?php

namespace App\Http\Requests\Resumen;

use Illuminate\Foundation\Http\FormRequest;

class ConsultarResumenRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado para realizar la consulta.
     */
    public function authorize(): bool
    {
        // Permitimos la consulta explícitamente a dueños y empleados.
        return in_array(
            $this->user()?->rol,
            ['dueno', 'empleado'],
            true
        );
    }

    /**
     * Retorna las reglas de validación de la consulta.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fecha_inicio' => [
                'required_with:fecha_fin',
                'date_format:Y-m-d',
                'before_or_equal:fecha_fin',
            ],

            'fecha_fin' => [
                'required_with:fecha_inicio',
                'date_format:Y-m-d',
                'after_or_equal:fecha_inicio',
            ],
        ];
    }

    /**
     * Retorna los mensajes personalizados de validación.
     */
    public function messages(): array
    {
        return [
            // Fecha inicial.
            'fecha_inicio.required_with' => 'La fecha inicial es obligatoria cuando se proporciona una fecha final.',
            'fecha_inicio.date_format' => 'La fecha inicial debe tener el formato YYYY-MM-DD.',
            'fecha_inicio.before_or_equal' => 'La fecha inicial no puede ser posterior a la fecha final.',

            // Fecha final.
            'fecha_fin.required_with' => 'La fecha final es obligatoria cuando se proporciona una fecha inicial.',
            'fecha_fin.date_format' => 'La fecha final debe tener el formato YYYY-MM-DD.',
            'fecha_fin.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
        ];
    }

    /**
     * Retorna los nombres personalizados de los atributos.
     */
    public function attributes(): array
    {
        return [
            'fecha_inicio' => 'Fecha inicial',
            'fecha_fin' => 'Fecha final',
        ];
    }
}