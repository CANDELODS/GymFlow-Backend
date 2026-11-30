<?php

namespace Tests\Feature\Resumen;

use App\Models\Cliente;
use App\Models\MembresiaAdquirida;
use App\Models\TipoMembresia;
use App\Models\UsuarioAdministrativo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultarResumenGimnasioTest extends TestCase
{
    use RefreshDatabase;

    public function test_dueno_puede_consultar_el_resumen_del_gimnasio(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.resumen');

        $this->actingAs($dueno, 'web');

        // Consultamos el resumen del gimnasio.
        $response = $this->getJson(route('resumen.index'));

        // Comprobamos que la consulta sea exitosa.
        $response->assertOk()
            ->assertJsonPath(
                'mensaje',
                'Resumen del gimnasio consultado correctamente.'
            );
    }

    public function test_empleado_puede_consultar_el_resumen_del_gimnasio(): void
    {
        // Creamos y autenticamos al empleado.
        $empleado = $this->crearUsuario('empleado', 'empleado.resumen');

        $this->actingAs($empleado, 'web');

        // Consultamos el resumen del gimnasio.
        $response = $this->getJson(route('resumen.index'));

        // Comprobamos que el empleado pueda consultar el resumen.
        $response->assertOk()
            ->assertJsonPath(
                'mensaje',
                'Resumen del gimnasio consultado correctamente.'
            );
    }

    public function test_usuario_no_autenticado_no_puede_consultar_el_resumen(): void
    {
        // Consultamos el resumen sin autenticar ningún usuario.
        $response = $this->getJson(route('resumen.index'));

        // Comprobamos que el acceso sea rechazado.
        $response->assertUnauthorized();
    }

    public function test_usuario_inactivo_no_puede_consultar_el_resumen(): void
    {
        // Creamos un usuario administrativo inactivo.
        $usuario = $this->crearUsuario(
            'empleado',
            'empleado.inactivo.resumen',
            false
        );

        $this->actingAs($usuario, 'web');

        // Intentamos consultar el resumen.
        $response = $this->getJson(route('resumen.index'));

        // Comprobamos que el acceso sea rechazado.
        $response->assertForbidden();
    }

    public function test_se_utiliza_el_mes_actual_cuando_no_se_envia_un_periodo(): void
    {
        // Fijamos una fecha para comprobar el período predeterminado.
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());

        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.periodo.actual');

        $this->actingAs($dueno, 'web');

        // Consultamos el resumen sin enviar fechas.
        $response = $this->getJson(route('resumen.index'));

        // Comprobamos que se utilice el mes actual completo.
        $response->assertOk()
            ->assertJsonPath('resumen.periodo.fecha_inicio', '2026-11-01')
            ->assertJsonPath('resumen.periodo.fecha_fin', '2026-11-30');
    }

    public function test_se_puede_consultar_el_resumen_con_un_periodo_personalizado(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.periodo.personalizado');

        $this->actingAs($dueno, 'web');

        // Consultamos el resumen con un período personalizado.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2026-10-31',
        ]));

        // Comprobamos que se conserven las fechas solicitadas.
        $response->assertOk()
            ->assertJsonPath('resumen.periodo.fecha_inicio', '2026-10-01')
            ->assertJsonPath('resumen.periodo.fecha_fin', '2026-10-31');
    }

    public function test_no_se_puede_consultar_un_periodo_sin_fecha_final(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.sin.fecha.final');

        $this->actingAs($dueno, 'web');

        // Enviamos únicamente la fecha inicial.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
        ]));

        // Comprobamos que la validación rechace la solicitud.
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_fin']);
    }

    public function test_no_se_puede_consultar_un_periodo_sin_fecha_inicial(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.sin.fecha.inicial');

        $this->actingAs($dueno, 'web');

        // Enviamos únicamente la fecha final.
        $response = $this->getJson(route('resumen.index', [
            'fecha_fin' => '2026-11-30',
        ]));

        // Comprobamos que la validación rechace la solicitud.
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_inicio']);
    }

    public function test_no_se_puede_consultar_un_periodo_con_formato_de_fecha_invalido(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.fecha.invalida');

        $this->actingAs($dueno, 'web');

        // Enviamos fechas con formatos incorrectos.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '01-11-2026',
            'fecha_fin' => '30-11-2026',
        ]));

        // Comprobamos que ambas fechas sean rechazadas.
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'fecha_inicio',
                'fecha_fin',
            ]);
    }

    public function test_no_se_puede_consultar_un_periodo_con_fecha_inicial_posterior_a_la_final(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.rango.invertido');

        $this->actingAs($dueno, 'web');

        // Enviamos un rango de fechas invertido.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-30',
            'fecha_fin' => '2026-11-01',
        ]));

        // Comprobamos que la validación rechace el rango.
        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'fecha_inicio',
                'fecha_fin',
            ]);
    }

    public function test_se_puede_consultar_un_periodo_con_fechas_iguales(): void
    {
        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.fechas.iguales');

        $this->actingAs($dueno, 'web');

        // Enviamos la misma fecha inicial y final.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-15',
            'fecha_fin' => '2026-11-15',
        ]));

        // Comprobamos que la consulta sea permitida.
        $response->assertOk()
            ->assertJsonPath('resumen.periodo.fecha_inicio', '2026-11-15')
            ->assertJsonPath('resumen.periodo.fecha_fin', '2026-11-15');
    }

    public function test_clasifica_correctamente_las_membresias_segun_su_fecha_de_vencimiento(): void
    {
        // Fijamos la fecha actual para controlar los límites de vencimiento.
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.estados');

        $this->actingAs($dueno, 'web');

        // Creamos cuatro clientes con diferentes fechas de vencimiento.
        $clienteVencido = $this->crearCliente('1000000001');
        $clienteVenceHoy = $this->crearCliente('1000000002');
        $clienteVenceLimite = $this->crearCliente('1000000003');
        $clienteActivo = $this->crearCliente('1000000004');

        // Vencimiento anterior al día actual.
        $this->crearAdquisicion(
            $clienteVencido,
            $dueno,
            '2026-10-16'
        );

        // Vencimiento exactamente en el día actual.
        $this->crearAdquisicion(
            $clienteVenceHoy,
            $dueno,
            '2026-10-17'
        );

        // Vencimiento exactamente diez días después.
        $this->crearAdquisicion(
            $clienteVenceLimite,
            $dueno,
            '2026-10-27'
        );

        // Vencimiento once días después.
        $this->crearAdquisicion(
            $clienteActivo,
            $dueno,
            '2026-10-28'
        );

        // Consultamos el resumen del gimnasio.
        $response = $this->getJson(route('resumen.index'));

        // Comprobamos la clasificación de las cuatro membresías.
        $response->assertOk()
            ->assertJsonPath('resumen.membresias_activas', 1)
            ->assertJsonPath('resumen.membresias_por_vencer', 2)
            ->assertJsonPath('resumen.membresias_vencidas', 1);
    }

    public function test_solo_se_considera_la_ultima_membresia_de_cada_cliente(): void
    {
        // Fijamos la fecha actual.
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.ultima.membresia');

        $this->actingAs($dueno, 'web');

        // Creamos un cliente.
        $cliente = $this->crearCliente('1000000005');

        // Primera adquisición: tiene una fecha de vencimiento futura.
        $this->crearAdquisicion(
            $cliente,
            $dueno,
            '2026-10-01',
            60
        );

        // Segunda adquisición: es posterior y se encuentra vencida.
        $this->crearAdquisicion(
            $cliente,
            $dueno,
            '2026-11-01',
            14
        );

        // Consultamos el resumen.
        $response = $this->getJson(route('resumen.index'));

        // La última adquisición debe determinar el estado del cliente.
        $response->assertOk()
            ->assertJsonPath('resumen.membresias_activas', 0)
            ->assertJsonPath('resumen.membresias_por_vencer', 0)
            ->assertJsonPath('resumen.membresias_vencidas', 1);
    }

    public function test_se_cuentan_los_clientes_que_nunca_han_adquirido_una_membresia(): void
    {
        $dueno = $this->crearUsuario('dueno', 'dueno.sin.adquisicion');

        $this->actingAs($dueno, 'web');

        // Creamos clientes sin adquisiciones.
        $this->crearCliente('1000000006');
        $this->crearCliente('1000000007');

        $response = $this->getJson(route('resumen.index'));

        // Ambos clientes deben contabilizarse como sin membresía vigente.
        $response->assertOk()
            ->assertJsonPath('resumen.clientes_sin_membresia_vigente', 2);
    }

    public function test_se_cuentan_los_clientes_cuya_ultima_membresia_esta_vencida(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.ultima.vencida');

        $this->actingAs($dueno, 'web');

        // Cliente con una membresía vencida.
        $clienteVencido = $this->crearCliente('1000000008');

        $this->crearAdquisicion(
            $clienteVencido,
            $dueno,
            '2026-10-01',
            30
        );

        // Cliente con una membresía vigente.
        $clienteActivo = $this->crearCliente('1000000009');

        $this->crearAdquisicion(
            $clienteActivo,
            $dueno,
            '2026-10-28'
        );

        $response = $this->getJson(route('resumen.index'));

        // Solo el cliente cuya última membresía está vencida debe contabilizarse.
        $response->assertOk()
            ->assertJsonPath('resumen.clientes_sin_membresia_vigente', 1);
    }

    public function test_se_incluyen_los_clientes_deshabilitados_en_el_resumen(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.clientes.deshabilitados');

        $this->actingAs($dueno, 'web');

        // Cliente deshabilitado sin membresías.
        $this->crearCliente('1000000010', false);

        // Cliente deshabilitado con una membresía vigente.
        $clienteActivo = $this->crearCliente('1000000011', false);

        $this->crearAdquisicion(
            $clienteActivo,
            $dueno,
            '2026-10-28'
        );

        // Cliente deshabilitado con una membresía vencida.
        $clienteVencido = $this->crearCliente('1000000012', false);

        $this->crearAdquisicion(
            $clienteVencido,
            $dueno,
            '2026-10-01',
            30
        );

        $response = $this->getJson(route('resumen.index'));

        // Los clientes deshabilitados también deben clasificarse según su estado.
        $response->assertOk()
            ->assertJsonPath('resumen.membresias_activas', 1)
            ->assertJsonPath('resumen.membresias_vencidas', 1)
            ->assertJsonPath('resumen.clientes_sin_membresia_vigente', 2);
    }

    public function test_calcula_correctamente_los_ingresos_por_membresias_del_periodo(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.ingresos');

        $this->actingAs($dueno, 'web');

        // Creamos clientes para registrar diferentes adquisiciones.
        $clienteUno = $this->crearCliente('1000000013');
        $clienteDos = $this->crearCliente('1000000014');
        $clienteTres = $this->crearCliente('1000000015');
        $clienteFueraPeriodo = $this->crearCliente('1000000016');

        // Adquisiciones dentro del período.
        $this->crearAdquisicion(
            $clienteUno,
            $dueno,
            '2026-11-05',
            30,
            '50000.00'
        );

        $this->crearAdquisicion(
            $clienteDos,
            $dueno,
            '2026-11-15',
            30,
            '75000.00'
        );

        $this->crearAdquisicion(
            $clienteTres,
            $dueno,
            '2026-11-25',
            30,
            '100000.00'
        );

        // Adquisición fuera del período.
        $this->crearAdquisicion(
            $clienteFueraPeriodo,
            $dueno,
            '2026-12-01',
            30,
            '200000.00'
        );

        // Consultamos el resumen de noviembre.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
        ]));

        // Comprobamos que solamente se sumen los ingresos de noviembre.
        $response->assertOk()
            ->assertJsonPath('resumen.ingresos_membresias', '225000.00');
    }

    public function test_cuenta_correctamente_las_membresias_vendidas_en_el_periodo(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.membresias.vendidas');

        $this->actingAs($dueno, 'web');

        // Creamos clientes para registrar adquisiciones.
        $clienteUno = $this->crearCliente('1000000017');
        $clienteDos = $this->crearCliente('1000000018');
        $clienteTres = $this->crearCliente('1000000019');
        $clienteFueraPeriodo = $this->crearCliente('1000000020');

        // Registramos tres adquisiciones dentro del período.
        $this->crearAdquisicion(
            $clienteUno,
            $dueno,
            '2026-11-05'
        );

        $this->crearAdquisicion(
            $clienteDos,
            $dueno,
            '2026-11-15'
        );

        $this->crearAdquisicion(
            $clienteTres,
            $dueno,
            '2026-11-25'
        );

        // Registramos una adquisición fuera del período.
        $this->crearAdquisicion(
            $clienteFueraPeriodo,
            $dueno,
            '2026-12-01'
        );

        // Consultamos el resumen de noviembre.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
        ]));

        // Comprobamos que solamente se cuenten las adquisiciones de noviembre.
        $response->assertOk()
            ->assertJsonPath('resumen.membresias_vendidas', 3);
    }

    public function test_incluye_las_adquisiciones_registradas_en_los_limites_del_periodo(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.limites.periodo');

        $this->actingAs($dueno, 'web');

        // Creamos clientes para las adquisiciones.
        $clienteAnterior = $this->crearCliente('1000000021');
        $clienteInicio = $this->crearCliente('1000000022');
        $clienteFinal = $this->crearCliente('1000000023');
        $clientePosterior = $this->crearCliente('1000000024');

        // Adquisición del día anterior al período.
        $this->crearAdquisicion(
            $clienteAnterior,
            $dueno,
            '2026-10-31',
            30,
            '100000.00'
        );

        // Adquisición exactamente en la fecha inicial.
        $this->crearAdquisicion(
            $clienteInicio,
            $dueno,
            '2026-11-01',
            30,
            '50000.00'
        );

        // Adquisición exactamente en la fecha final.
        $this->crearAdquisicion(
            $clienteFinal,
            $dueno,
            '2026-11-30',
            30,
            '75000.00'
        );

        // Adquisición del día posterior al período.
        $this->crearAdquisicion(
            $clientePosterior,
            $dueno,
            '2026-12-01',
            30,
            '200000.00'
        );

        // Consultamos noviembre.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
        ]));

        // Comprobamos que se incluyan ambos extremos del período.
        $response->assertOk()
            ->assertJsonPath('resumen.membresias_vendidas', 2)
            ->assertJsonPath('resumen.ingresos_membresias', '125000.00');
    }


    public function test_las_renovaciones_se_cuentan_como_nuevas_membresias_vendidas(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.renovaciones');

        $this->actingAs($dueno, 'web');

        // Creamos un cliente que realizará dos adquisiciones durante el período.
        $cliente = $this->crearCliente('1000000025');

        // Primera adquisición.
        $this->crearAdquisicion(
            $cliente,
            $dueno,
            '2026-11-05',
            30,
            '50000.00'
        );

        // Segunda adquisición del mismo cliente, correspondiente a una renovación.
        $this->crearAdquisicion(
            $cliente,
            $dueno,
            '2026-11-20',
            30,
            '75000.00'
        );

        // Consultamos el resumen de noviembre.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
        ]));

        // Ambas adquisiciones deben contabilizarse individualmente.
        $response->assertOk()
            ->assertJsonPath('resumen.membresias_vendidas', 2)
            ->assertJsonPath('resumen.ingresos_membresias', '125000.00');
    }


    public function test_la_correccion_de_fecha_inicio_cambia_el_periodo_de_contabilizacion(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());

        // Creamos y autenticamos al dueño.
        $dueno = $this->crearUsuario('dueno', 'dueno.correccion.fecha');

        $this->actingAs($dueno, 'web');

        // Creamos un cliente y registramos su adquisición en octubre.
        $cliente = $this->crearCliente('1000000026');

        $membresia = $this->crearAdquisicion(
            $cliente,
            $dueno,
            '2026-10-15',
            30,
            '75000.00'
        );

        // Corregimos la fecha de inicio mediante el endpoint de RF15.
        $respuestaActualizacion = $this->patchJson(
            route(
                'membresias-adquiridas.update',
                $membresia->id_membresia_adquirida
            ),
            [
                'fecha_inicio' => '2026-11-10',
                'motivo' => 'Corrección de la fecha de inicio.',
            ]
        );

        // Comprobamos que la actualización se haya realizado correctamente.
        $respuestaActualizacion->assertOk();

        // Comprobamos que la fecha de inicio se haya actualizado en la base de datos.
        $this->assertDatabaseHas('membresia_adquirida', [
            'id_membresia_adquirida' => $membresia->id_membresia_adquirida,
            'fecha_inicio' => '2026-11-10',
            'valor_pagado' => '75000.00',
        ]);

        // Consultamos octubre, donde se encontraba originalmente la adquisición.
        $respuestaOctubre = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2026-10-31',
        ]));

        // La adquisición ya no debe contabilizarse en octubre.
        $respuestaOctubre->assertOk()
            ->assertJsonPath('resumen.membresias_vendidas', 0)
            ->assertJsonPath('resumen.ingresos_membresias', '0.00');

        // Consultamos noviembre, donde se encuentra la fecha corregida.
        $respuestaNoviembre = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
        ]));

        // La adquisición debe contabilizarse en noviembre.
        $respuestaNoviembre->assertOk()
            ->assertJsonPath('resumen.membresias_vendidas', 1)
            ->assertJsonPath('resumen.ingresos_membresias', '75000.00');
    }


    public function test_un_periodo_sin_adquisiciones_devuelve_ingresos_y_membresias_vendidas_en_cero(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->startOfDay());

        $dueno = $this->crearUsuario('dueno', 'dueno.periodo.vacio');

        $this->actingAs($dueno, 'web');

        // Creamos clientes con adquisiciones fuera del período.
        $clienteOctubre = $this->crearCliente('1000000027');
        $clienteDiciembre = $this->crearCliente('1000000028');

        $this->crearAdquisicion(
            $clienteOctubre,
            $dueno,
            '2026-10-15',
            30,
            '50000.00'
        );

        $this->crearAdquisicion(
            $clienteDiciembre,
            $dueno,
            '2026-12-05',
            30,
            '100000.00'
        );

        // Consultamos un período en el que no existen adquisiciones.
        $response = $this->getJson(route('resumen.index', [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
        ]));

        // Comprobamos que los indicadores económicos y comerciales sean cero.
        $response->assertOk()
            ->assertJsonPath('resumen.ingresos_membresias', '0.00')
            ->assertJsonPath('resumen.membresias_vendidas', 0);
    }

    /**
     * Crea un usuario administrativo para las pruebas.
     */
    private function crearUsuario(
        string $rol,
        string $usuario,
        bool $activo = true
    ): UsuarioAdministrativo {
        return UsuarioAdministrativo::create([
            'usuario' => $usuario,
            'password' => 'Password*123',
            'rol' => $rol,
            'activo' => $activo,
        ]);
    }

    /**
     * Crea un cliente para las pruebas.
     */
    private function crearCliente(
        string $documento,
        bool $activo = true
    ): Cliente {
        return Cliente::create([
            'nombres' => 'Cliente',
            'apellidos' => 'Prueba',
            'documento' => $documento,
            'telefono' => '3001234567',
            'activo' => $activo,
            'autorizacion_tratamiento' => true,
            'fecha_autorizacion' => now(),
        ]);
    }

    /**
     * Crea una adquisición calculando su fecha de vencimiento
     * según la fecha de inicio y la duración de la membresía.
     */
    private function crearAdquisicion(
        Cliente $cliente,
        UsuarioAdministrativo $usuario,
        string $fechaInicio,
        int $duracionDias = 30,
        string $valorPagado = '75000.00'
    ): MembresiaAdquirida {
        // Obtenemos o creamos el tipo de membresía correspondiente.
        $tipoMembresia = TipoMembresia::firstOrCreate(
            ['nombre' => "Membresía de {$duracionDias} días"],
            [
                'duracion_dias' => $duracionDias,
                'precio' => 80000,
                'activo' => true,
            ]
        );

        // Calculamos el vencimiento según la duración de la membresía.
        $fechaVencimiento = Carbon::parse($fechaInicio)
            ->addDays($duracionDias - 1)
            ->endOfDay();

        // Registramos la adquisición con sus datos históricos.
        return MembresiaAdquirida::create([
            'id_cliente' => $cliente->id_cliente,
            'id_tipo_membresia' => $tipoMembresia->id_tipo_membresia,
            'id_usuario_registro' => $usuario->id_usuario,
            'nombre_tipo_snapshot' => $tipoMembresia->nombre,
            'duracion_dias_snapshot' => $duracionDias,
            'fecha_inicio' => $fechaInicio,
            'fecha_vencimiento' => $fechaVencimiento,
            'valor_pagado' => $valorPagado,
            'metodo_pago' => 'efectivo',
        ]);
    }
}
