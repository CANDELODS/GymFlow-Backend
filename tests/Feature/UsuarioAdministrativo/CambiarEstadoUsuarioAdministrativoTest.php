<?php

namespace Tests\Feature\UsuarioAdministrativo;

use App\Models\Cliente;
use App\Models\DetalleModificacion;
use App\Models\MembresiaAdquirida;
use App\Models\RegistroModificacion;
use App\Models\TipoMembresia;
use App\Models\UsuarioAdministrativo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CambiarEstadoUsuarioAdministrativoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Un dueño puede desactivar la cuenta de un empleado.
     */
    public function test_dueno_puede_desactivar_cuenta_de_empleado(): void
    {
        // Creamos el dueño que realizará la operación.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Creamos el empleado que será desactivado.
        $empleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado123',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => true,
        ]);

        // Autenticamos al dueño.
        $this->actingAs($dueno, 'web');

        // Enviamos la solicitud para desactivar al empleado.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $empleado->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que la solicitud haya sido exitosa.
        $response->assertOk();

        // Comprobamos que el empleado haya quedado desactivado.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $empleado->id_usuario,
            'activo' => false,
        ]);
    }

    /**
     * Un dueño puede activar la cuenta de un empleado.
     */
    public function test_dueno_puede_activar_cuenta_de_empleado(): void
    {
        // Creamos el dueño que realizará la operación.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Creamos un empleado con su cuenta desactivada.
        $empleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado123',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => false,
        ]);

        // Autenticamos al dueño.
        $this->actingAs($dueno, 'web');

        // Enviamos la solicitud para activar al empleado.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $empleado->id_usuario),
            [
                'activo' => true,
            ]
        );

        // Verificamos que la solicitud haya sido exitosa.
        $response->assertOk();

        // Comprobamos que el empleado haya quedado activo.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $empleado->id_usuario,
            'activo' => true,
        ]);
    }

    /**
     * Un dueño puede desactivar a otro dueño cuando existen más dueños activos.
     */
    public function test_dueno_puede_desactivar_a_otro_dueno_si_existen_mas_duenos_activos(): void
    {
        // Creamos el dueño que realizará la operación.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Creamos otro dueño que será desactivado.
        $otroDueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno456',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Autenticamos al dueño.
        $this->actingAs($dueno, 'web');

        // Enviamos la solicitud para desactivar al otro dueño.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $otroDueno->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que la solicitud haya sido exitosa.
        $response->assertOk();

        // Comprobamos que el otro dueño haya quedado desactivado.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $otroDueno->id_usuario,
            'rol' => 'dueno',
            'activo' => false,
        ]);

        // Comprobamos que el dueño autenticado siga activo.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $dueno->id_usuario,
            'rol' => 'dueno',
            'activo' => true,
        ]);
    }


    /**
     * No se puede desactivar al último dueño activo del sistema.
     */
    public function test_no_se_puede_desactivar_al_ultimo_dueno_activo(): void
    {
        // Creamos el único dueño activo del sistema.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Autenticamos al dueño.
        $this->actingAs($dueno, 'web');

        // Intentamos desactivar su cuenta mediante el endpoint exclusivo de estado.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $dueno->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que la operación sea rechazada.
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['activo']);

        // Comprobamos que el dueño conserve su estado activo.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $dueno->id_usuario,
            'rol' => 'dueno',
            'activo' => true,
        ]);
    }

    /**
     * Un dueño no puede desactivar su propia cuenta.
     */
    public function test_dueno_no_puede_desactivar_su_propia_cuenta(): void
    {
        // Creamos el dueño que realizará la operación.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Autenticamos al dueño.
        $this->actingAs($dueno, 'web');

        // Intentamos desactivar nuestra propia cuenta.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $dueno->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que se rechace la operación.
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['activo']);

        // Comprobamos que la cuenta conserve su estado activo.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $dueno->id_usuario,
            'rol' => 'dueno',
            'activo' => true,
        ]);
    }

    /**
     * Se rechazan los valores que no representan un estado booleano válido.
     */
    public function test_se_rechazan_valores_invalidos_para_estado(): void
    {
        // La regla boolean de laravel admite: true, false, 1, 0, '1', '0'
        $valoresInvalidos = [
            'texto' => 'inactivo', // Es una cadena que no representa un booleano válido.
            'numero' => 2, // No es uno de los valores booleanos admitidos por Laravel.
            'arreglo' => ['activo' => true], // Es un arreglo, no un booleano.
        ];

        // Creamos el dueño que realizará las solicitudes.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Creamos el empleado cuyo estado intentaremos modificar.
        $empleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado123',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => true,
        ]);

        $this->actingAs($dueno, 'web');

        foreach ($valoresInvalidos as $valor) {

            $response = $this->patchJson(
                route('usuarios-administrativos.estado', $empleado->id_usuario),
                [
                    'activo' => $valor,
                ]
            );

            // Verificamos que cada valor sea rechazado.
            $response->assertUnprocessable()
                ->assertJsonValidationErrors(['activo']);
        }

        // Comprobamos que el estado original del empleado se conserve.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $empleado->id_usuario,
            'activo' => true,
        ]);
    }

    /**
     * Un empleado no puede cambiar el estado de otros usuarios administrativos.
     */
    public function test_empleado_no_puede_cambiar_estado_de_usuarios_administrativos(): void
    {
        // Creamos el empleado que realizará la solicitud.
        $empleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado123',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => true,
        ]);

        // Creamos otro empleado cuyo estado intentaremos modificar.
        $otroEmpleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado456',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => true,
        ]);

        // Autenticamos al empleado.
        $this->actingAs($empleado, 'web');

        // Intentamos desactivar al otro empleado.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $otroEmpleado->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que el acceso sea rechazado.
        $response->assertForbidden();

        // Comprobamos que el otro empleado conserve su estado activo.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $otroEmpleado->id_usuario,
            'activo' => true,
        ]);
    }

    /**
     * Un usuario no autenticado no puede cambiar el estado de usuarios administrativos.
     */
    public function test_usuario_no_autenticado_no_puede_cambiar_estado_de_usuarios_administrativos(): void
    {
        // Creamos el usuario cuyo estado intentaremos modificar.
        $empleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado123',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => true,
        ]);

        // No autenticamos ningún usuario.

        // Intentamos desactivar al empleado.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $empleado->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que se rechace la solicitud por falta de autenticación.
        $response->assertUnauthorized();

        // Comprobamos que el estado original del empleado se conserve.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $empleado->id_usuario,
            'activo' => true,
        ]);
    }


    /**
     * Al desactivar un usuario administrativo se conserva su historial de operaciones.
     */
    public function test_desactivar_usuario_administrativo_no_elimina_su_historial(): void
    {
        // Creamos el dueño que realizará la operación.
        $dueno = UsuarioAdministrativo::create([
            'usuario' => 'dueno123',
            'password' => 'Password123!',
            'rol' => 'dueno',
            'activo' => true,
        ]);

        // Creamos el empleado cuyo historial vamos a proteger.
        $empleado = UsuarioAdministrativo::create([
            'usuario' => 'empleado123',
            'password' => 'Password123!',
            'rol' => 'empleado',
            'activo' => true,
        ]);

        // Creamos un cliente para registrar una membresía.
        $cliente = Cliente::create([
            'nombres' => 'Carlos',
            'apellidos' => 'Gomez',
            'documento' => '1234567890',
            'telefono' => '3001234567',
            'activo' => true,
            'autorizacion_tratamiento' => true,
            'fecha_autorizacion' => now(),
        ]);

        // Creamos un tipo de membresía.
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual',
            'duracion_dias' => 30,
            'precio' => 80000,
            'activo' => true,
        ]);

        // Registramos una membresía a nombre del empleado.
        $membresia = MembresiaAdquirida::create([
            'id_cliente' => $cliente->id_cliente,
            'id_tipo_membresia' => $tipoMembresia->id_tipo_membresia,
            'id_usuario_registro' => $empleado->id_usuario,
            'nombre_tipo_snapshot' => 'Mensual',
            'duracion_dias_snapshot' => 30,
            'fecha_inicio' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(29)->endOfDay(),
            'valor_pagado' => 80000,
            'metodo_pago' => 'efectivo',
        ]);

        // Creamos un registro de auditoría realizado por el empleado.
        $registro = RegistroModificacion::create([
            'id_membresia_adquirida' => $membresia->id_membresia_adquirida,
            'id_usuario' => $empleado->id_usuario,
            'fecha_hora' => now(),
            'motivo' => 'Corrección del valor pagado.',
        ]);

        // Creamos el detalle de la modificación.
        DetalleModificacion::create([
            'id_modificacion' => $registro->id_modificacion,
            'campo_modificado' => 'valor_pagado',
            'valor_anterior' => '75000.00',
            'valor_nuevo' => '80000.00',
        ]);

        // Autenticamos al dueño.
        $this->actingAs($dueno, 'web');

        // Desactivamos la cuenta del empleado.
        $response = $this->patchJson(
            route('usuarios-administrativos.estado', $empleado->id_usuario),
            [
                'activo' => false,
            ]
        );

        // Verificamos que la desactivación haya sido exitosa.
        $response->assertOk();

        // Comprobamos que el empleado siga existiendo y esté inactivo.
        $this->assertDatabaseHas('usuario_administrativo', [
            'id_usuario' => $empleado->id_usuario,
            'usuario' => 'empleado123',
            'activo' => false,
        ]);

        // Comprobamos que se conserve la membresía registrada por el empleado.
        $this->assertDatabaseHas('membresia_adquirida', [
            'id_membresia_adquirida' => $membresia->id_membresia_adquirida,
            'id_usuario_registro' => $empleado->id_usuario,
        ]);

        // Comprobamos que se conserve el registro de auditoría.
        $this->assertDatabaseHas('registro_modificaciones', [
            'id_modificacion' => $registro->id_modificacion,
            'id_usuario' => $empleado->id_usuario,
            'motivo' => 'Corrección del valor pagado.',
        ]);

        // Comprobamos que se conserve el detalle de la modificación.
        $this->assertDatabaseHas('detalle_modificacion', [
            'id_modificacion' => $registro->id_modificacion,
            'campo_modificado' => 'valor_pagado',
            'valor_anterior' => '75000.00',
            'valor_nuevo' => '80000.00',
        ]);

        // Verificamos que no se hayan eliminado ni duplicado registros históricos.
        $this->assertDatabaseCount('membresia_adquirida', 1);
        $this->assertDatabaseCount('registro_modificaciones', 1);
        $this->assertDatabaseCount('detalle_modificacion', 1);
    }
}
