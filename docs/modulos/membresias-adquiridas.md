# Módulo de gestión de membresías adquiridas -- GymFlow

## 1. Objetivo y alcance

El módulo de gestión de membresías adquiridas permite consultar, registrar y actualizar las membresías que los clientes adquieren en el gimnasio.

Cada adquisición se relaciona con un cliente, un tipo de membresía y el usuario administrativo responsable de realizar el registro.

El módulo contempla tres funcionalidades:

- **RF10:** Consultar la información de las membresías de un cliente.
- **RF14:** Registrar una membresía adquirida.
- **RF15:** Actualizar una membresía adquirida.

La consulta permite identificar la membresía vigente de un cliente y revisar su historial de adquisiciones. El historial se presenta ordenado desde la adquisición más reciente y se pagina de cinco en cinco registros.

El registro contempla la selección de un cliente activo, un tipo de membresía disponible, la fecha de inicio, el valor pagado y el método de pago. A partir de la duración del tipo de membresía seleccionado, el sistema calcula automáticamente la fecha de vencimiento.

La actualización permite modificar parcial o simultáneamente el cliente, el tipo de membresía, la fecha de inicio, el valor pagado y el método de pago. Cuando cambia la fecha de inicio o el tipo de membresía, el sistema recalcula automáticamente la fecha de vencimiento.

Una característica importante del módulo es la conservación de la información histórica. Al registrar una membresía adquirida, se almacenan snapshots del nombre y la duración del tipo de membresía seleccionado. De esta manera, las modificaciones posteriores realizadas sobre el tipo original no alteran la información de la adquisición.

Cuando se actualiza el tipo de membresía de una adquisición, los snapshots se actualizan con la información del nuevo tipo seleccionado.

Adicionalmente, las modificaciones realizadas sobre una membresía adquirida generan registros de auditoría que permiten identificar al usuario administrativo responsable, el motivo de la modificación y los valores anteriores y nuevos de cada campo modificado.

La consulta y el registro están disponibles para usuarios administrativos con rol Dueño o Empleado. La actualización está restringida exclusivamente al rol Dueño.

### Funcionalidades implementadas

- Consulta de la membresía vigente y el historial de adquisiciones de un cliente.
- Consulta de membresías de clientes activos e inactivos.
- Ordenamiento del historial desde la adquisición más reciente.
- Paginación del historial en grupos de cinco registros.
- Inclusión de la información del usuario administrativo que registró cada adquisición.
- Registro de membresías adquiridas para clientes activos.
- Asociación de la adquisición con un tipo de membresía activo.
- Registro automático del usuario administrativo responsable.
- Definición de la fecha de inicio de la membresía.
- Cálculo automático de la fecha de vencimiento según la duración del tipo de membresía.
- Registro del valor pagado y el método de pago.
- Conservación de snapshots del nombre y duración del tipo de membresía.
- Actualización parcial o simultánea de los datos de una membresía adquirida.
- Cambio del cliente asociado a una membresía adquirida.
- Cambio del tipo de membresía y actualización de sus snapshots.
- Recalculación automática de la fecha de vencimiento cuando cambia la fecha de inicio o el tipo de membresía.
- Registro del motivo de cada modificación.
- Auditoría de los campos modificados, conservando los valores anteriores y nuevos.
- Identificación del usuario administrativo responsable de cada modificación.
- Protección de las operaciones mediante autenticación y verificación del estado de la cuenta.
- Restricción de la actualización al rol Dueño.
- Ejecución de las operaciones mediante transacciones de base de datos.
- Control de concurrencia entre el registro de una adquisición y la desactivación de su tipo de membresía.

## 2. Tecnologías utilizadas

| Tecnología | Responsabilidad |
|---|---|
| Laravel 13 | Backend y gestión de solicitudes. |
| Laravel Sanctum | Autenticación de solicitudes API. |
| MySQL 8 | Almacenamiento de membresías adquiridas, relaciones y registros de auditoría. |
| PHPUnit | Pruebas automatizadas. |
| Carbon | Manipulación y cálculo de fechas. |

## 3. Componentes y responsabilidades

### MembresiaAdquirida

Archivo: `app/Models/MembresiaAdquirida.php`

Representa el modelo asociado a la tabla `membresia_adquirida`.

Configuraciones principales:

- Tabla personalizada: `membresia_adquirida`.
- Clave primaria: `id_membresia_adquirida`.
- Almacena la referencia al cliente, al tipo de membresía y al usuario administrativo que realizó el registro.
- Conserva los snapshots del nombre y la duración del tipo de membresía.
- Almacena la fecha de inicio, la fecha de vencimiento, el valor pagado y el método de pago.
- Define las conversiones de los atributos correspondientes a fechas y valores numéricos.

También establece las relaciones con el cliente, el tipo de membresía, el usuario que registró la adquisición y los registros de modificaciones.

### ConsultarMembresiasClienteRequest

Archivo: `app/Http/Requests/Cliente/ConsultarMembresiasClienteRequest.php`

Valida y autoriza las solicitudes de consulta de membresías de un cliente.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Parámetros validados:**

- `page`: opcional, debe ser un número entero mayor o igual a 1.

También proporciona mensajes de validación personalizados en español.

### ConsultarMembresiasCliente

Archivo: `app/Actions/Cliente/ConsultarMembresiasCliente.php`

Centraliza la consulta de la membresía vigente y el historial de adquisiciones de un cliente.

Responsabilidades:

1. Consultar la adquisición más reciente del cliente.
2. Determinar si dicha adquisición continúa vigente, comparando su fecha de vencimiento con la fecha actual.
3. Recuperar la información del usuario administrativo que registró la adquisición.
4. Presentar la membresía vigente en una sección independiente.
5. Consultar el historial de adquisiciones del cliente.
6. Ordenar el historial por fecha de inicio, fecha de creación e identificador, en orden descendente.
7. Excluir del historial la membresía vigente cuando esta se presenta por separado.
8. Paginar el historial en grupos de cinco registros.
9. Conservar los parámetros de consulta en los enlaces de paginación.

Si el cliente no tiene adquisiciones, la operación devuelve una membresía vigente nula y un historial vacío.

### RegistrarMembresiaAdquiridaRequest

Archivo: `app/Http/Requests/MembresiaAdquirida/RegistrarMembresiaAdquiridaRequest.php`

Valida y autoriza las solicitudes de registro de membresías adquiridas.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

Los campos validados son:

- `id_cliente`: obligatorio, entero y debe corresponder a un cliente existente y activo.
- `id_tipo_membresia`: obligatorio, entero y debe corresponder a un tipo de membresía existente y activo.
- `fecha_inicio`: obligatoria, debe cumplir el formato `Y-m-d` y no puede ser posterior a la fecha actual.
- `valor_pagado`: obligatorio, numérico y mayor que cero.
- `metodo_pago`: obligatorio, texto y debe pertenecer a las opciones permitidas: `efectivo`, `nequi`, `bancolombia` u `otro`.

Las reglas de validación correspondientes a los campos de la membresía se obtienen mediante la clase `ReglasMembresiaAdquirida`, evitando duplicar las mismas definiciones en diferentes componentes del sistema.

La fecha de vencimiento no se recibe desde el frontend, ya que es calculada por el backend a partir de la fecha de inicio y la duración del tipo de membresía.

### ActualizarMembresiaAdquiridaRequest

Archivo: `app/Http/Requests/MembresiaAdquirida/ActualizarMembresiaAdquiridaRequest.php`

Valida y autoriza las solicitudes de actualización de membresías adquiridas.

**Autorización:**

Permite realizar la operación exclusivamente a usuarios autenticados con rol `dueno`.

**Campos validados:**

- `id_cliente`: opcional; cuando se envía, debe ser entero y corresponder a un cliente existente y activo.
- `id_tipo_membresia`: opcional; cuando se envía, debe ser entero y corresponder a un tipo de membresía existente y activo.
- `fecha_inicio`: opcional; cuando se envía, debe cumplir el formato `Y-m-d` y no puede ser posterior a la fecha actual.
- `valor_pagado`: opcional; cuando se envía, debe ser numérico y mayor que cero.
- `metodo_pago`: opcional; cuando se envía, debe pertenecer a las opciones permitidas: `efectivo`, `nequi`, `bancolombia` u `otro`.
- `motivo`: obligatorio, de tipo texto, no puede contener únicamente espacios y tiene una longitud máxima de 255 caracteres.

El Request utiliza reglas de actualización parcial mediante `sometimes|required`, por lo que únicamente valida los campos modificables que se envían en la solicitud.

También comprueba que se incluya al menos un campo modificable. El motivo de la modificación es obligatorio incluso cuando se actualiza un solo atributo.

La autorización impide que los empleados realicen actualizaciones de membresías adquiridas.

### ReglasMembresiaAdquirida

Archivo: `app/Rules/ReglasMembresiaAdquirida.php`

Centraliza las reglas de validación correspondientes a los datos de una membresía adquirida.

La clase proporciona tres métodos estáticos:

- `rules()`: devuelve las reglas de validación de los campos de la membresía.
- `messages()`: proporciona los mensajes personalizados para los errores de validación.
- `attributes()`: define los nombres descriptivos de los atributos.

Esta implementación permite reutilizar las mismas reglas de validación en diferentes componentes del sistema, manteniendo la consistencia de las validaciones y evitando duplicar código.

Actualmente, la clase es utilizada por `RegistrarMembresiaAdquiridaRequest` y permite su reutilización en otros procesos, como el registro de clientes con su primera membresía.

La clase no contiene lógica de negocio ni ejecuta operaciones sobre la base de datos; su responsabilidad se limita a proporcionar las definiciones necesarias para validar los datos de una membresía adquirida.

### RegistrarMembresiaAdquirida

Archivo: `app/Actions/MembresiaAdquirida/RegistrarMembresiaAdquirida.php`

Centraliza la operación de registro de membresías adquiridas.

La operación se ejecuta dentro de una transacción mediante `DB::transaction()`.

Responsabilidades:

1. Recibir los datos previamente validados.
2. Consultar el tipo de membresía seleccionado y comprobar que continúe activo.
3. Bloquear el registro del tipo de membresía mediante `lockForUpdate()`.
4. Obtener el nombre y la duración actuales del tipo de membresía.
5. Calcular la fecha de vencimiento utilizando la fecha de inicio y la duración correspondiente.
6. Registrar la adquisición con la información del cliente, el tipo de membresía y el usuario administrativo responsable.
7. Almacenar los snapshots del nombre y la duración del tipo de membresía.
8. Guardar la fecha de inicio, fecha de vencimiento, valor pagado y método de pago.
9. Devolver la membresía adquirida registrada.

La operación utiliza `auth()->id()` para obtener automáticamente el identificador del usuario administrativo autenticado que realiza el registro.

El bloqueo del tipo de membresía permite coordinar esta operación con la desactivación de tipos de membresía, evitando que ambas operaciones trabajen simultáneamente sobre estados contradictorios.

### ActualizarMembresiaAdquirida

Archivo: `app/Actions/MembresiaAdquirida/ActualizarMembresiaAdquirida.php`

Centraliza la operación de actualización de membresías adquiridas.

La operación se ejecuta dentro de una transacción mediante `DB::transaction()` y utiliza `lockForUpdate()` para bloquear el registro de la membresía durante la actualización.

Responsabilidades:

1. Recibir la membresía adquirida y los datos previamente validados.
2. Bloquear el registro de la membresía adquirida.
3. Separar el motivo de modificación de los campos que se actualizarán.
4. Comprobar que el cliente seleccionado exista y se encuentre activo cuando se solicita un cambio de cliente.
5. Comprobar que el tipo de membresía seleccionado exista y se encuentre activo cuando se solicita un cambio de tipo.
6. Actualizar los snapshots del nombre y la duración cuando cambia el tipo de membresía.
7. Identificar los cambios reales en los campos modificables.
8. Evitar registrar modificaciones cuando los valores enviados son idénticos a los existentes.
9. Recalcular la fecha de vencimiento cuando cambia la fecha de inicio o el tipo de membresía.
10. Guardar los cambios realizados en la membresía adquirida.
11. Despachar el evento `MembresiaAdquiridaModificadaEvent` con la membresía actualizada, el usuario responsable, el motivo y los campos modificados.
12. Devolver la membresía adquirida actualizada.

La operación utiliza una transacción para garantizar que la actualización de la membresía y el registro de auditoría se mantengan como una sola unidad de trabajo. Si ocurre una excepción durante la operación, los cambios se revierten.

### MembresiaAdquiridaController

Archivo: `app/Http/Controllers/MembresiaAdquiridaController.php`

Coordina las solicitudes HTTP relacionadas con la consulta, el registro y la actualización de membresías adquiridas.

Implementa los métodos:

- `porCliente()`: consulta la membresía vigente y el historial de adquisiciones de un cliente.
- `store()`: registra una nueva membresía adquirida.
- `update()`: actualiza una membresía adquirida existente.

El controlador recibe las solicitudes mediante los Form Requests correspondientes, ejecuta las acciones de negocio y transforma los resultados mediante `MembresiaAdquiridaResource`.

### MembresiaAdquiridaResource

Archivo: `app/Http/Resources/MembresiaAdquiridaResource.php`

Transforma el modelo `MembresiaAdquirida` en una respuesta JSON controlada.

Expone los siguientes atributos:

- `id_membresia_adquirida`
- `id_cliente`
- `id_tipo_membresia`
- `id_usuario_registro`
- `nombre_tipo_snapshot`
- `duracion_dias_snapshot`
- `fecha_inicio`
- `fecha_vencimiento`
- `valor_pagado`
- `metodo_pago`
- `estado`

El estado de la membresía se calcula mediante `EstadoMembresia::calcular()` a partir de la fecha de vencimiento.

Cuando las relaciones correspondientes están cargadas, también incluye información del usuario administrativo que registró la adquisición, del cliente y del tipo de membresía.

### MembresiaAdquiridaModificadaEvent

Archivo: `app/Events/MembresiaAdquiridaModificadaEvent.php`

Representa el evento que se genera cuando se actualiza una membresía adquirida.

Transporta la información necesaria para registrar la modificación:

- La membresía adquirida actualizada.
- El identificador del usuario administrativo responsable.
- El motivo de la modificación.
- Los campos que fueron modificados, incluyendo sus valores anteriores y nuevos.

El evento permite desacoplar la operación de actualización de la lógica encargada de registrar la auditoría.

### RegistrarModificacionMembresiaListener

Archivo: `app/Listeners/RegistrarModificacionMembresiaListener.php`

Escucha el evento `MembresiaAdquiridaModificadaEvent` y se encarga de registrar la auditoría de las modificaciones realizadas sobre una membresía adquirida.

Responsabilidades:

1. Recibir el evento de modificación.
2. Crear un registro general en `registro_modificaciones`.
3. Asociar el registro con la membresía adquirida y el usuario administrativo responsable.
4. Almacenar el motivo de la modificación y la fecha y hora correspondiente.
5. Registrar cada campo modificado en `detalle_modificacion`.
6. Conservar el nombre del campo y sus valores anteriores y nuevos.

El registro de auditoría se ejecuta dentro de la transacción iniciada por la Action de actualización. De esta manera, si ocurre un error durante el proceso, la modificación de la membresía y sus registros de auditoría se revierten conjuntamente.

### RegistroModificacion

Archivo: `app/Models/RegistroModificacion.php`

Representa el modelo asociado a la tabla `registro_modificaciones`.

Almacena la información general de cada modificación realizada sobre una membresía adquirida:

- Identificador de la membresía adquirida.
- Identificador del usuario administrativo responsable.
- Fecha y hora de la modificación.
- Motivo de la modificación.

Establece las relaciones necesarias con la membresía adquirida, el usuario administrativo y los detalles de modificación.

### DetalleModificacion

Archivo: `app/Models/DetalleModificacion.php`

Representa el modelo asociado a la tabla `detalle_modificacion`.

Almacena el detalle de cada campo modificado dentro de un registro de auditoría:

- Identificador del registro de modificación.
- Nombre del campo modificado.
- Valor anterior.
- Valor nuevo.

Permite identificar de manera independiente cada cambio realizado durante una actualización.

## 4. Flujos de operación

### Consulta de membresías de un cliente

La consulta se realiza mediante una solicitud HTTP `GET`.

**Endpoint:**

`GET /api/clientes/{cliente}/membresias`

**Nombre de ruta:** `cliente.membresias.index`

La operación está protegida mediante `auth:sanctum` y `usuario.activo`. El acceso está disponible para usuarios administrativos con rol `dueno` o `empleado`.

**Parámetro opcional:**

| Parámetro | Descripción | Valores |
|---|---|---|
| `page` | Página del historial que se desea consultar. | Entero mayor o igual a 1. |

**Proceso de consulta:**

1. El usuario administrativo solicita las membresías de un cliente.
2. El frontend envía una solicitud `GET /api/clientes/{cliente}/membresias`.
3. Laravel comprueba la autenticación y el estado activo de la cuenta.
4. `ConsultarMembresiasClienteRequest` autoriza la operación y valida los parámetros recibidos.
5. `MembresiaAdquiridaController` recibe el cliente y ejecuta la acción `ConsultarMembresiasCliente`.
6. La acción consulta la adquisición más reciente y determina si continúa vigente.
7. Si existe una membresía vigente, se presenta por separado del historial.
8. La acción consulta las adquisiciones anteriores, ordenándolas desde la más reciente y excluyendo la membresía vigente cuando corresponda.
9. El historial se pagina de cinco en cinco registros.
10. El backend devuelve HTTP `200 OK` con la membresía vigente y el historial de adquisiciones.

Si el cliente no tiene membresías adquiridas, la respuesta contiene una membresía vigente nula y un historial vacío.

Cuando la última adquisición está vencida, no se presenta como membresía vigente y permanece dentro del historial.

### Registro de una membresía adquirida

El registro se realiza mediante una solicitud HTTP `POST`.

**Endpoint:**

`POST /api/membresias-adquiridas`

**Nombre de ruta:** `membresias-adquiridas.store`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.

La autorización por rol se realiza mediante `RegistrarMembresiaAdquiridaRequest`, que permite únicamente a usuarios con rol `dueno` o `empleado`.

**Proceso de registro:**

1. El usuario administrativo envía una solicitud `POST /api/membresias-adquiridas` con los datos del cliente, tipo de membresía, fecha de inicio, valor pagado y método de pago.
2. Laravel comprueba la autenticación mediante `auth:sanctum`.
3. El middleware `VerificarUsuarioActivo` comprueba que la cuenta del usuario continúe activa.
4. `RegistrarMembresiaAdquiridaRequest` autoriza la operación y valida los datos recibidos.
5. `MembresiaAdquiridaController` obtiene los datos previamente validados.
6. El controlador ejecuta la acción `RegistrarMembresiaAdquirida`.
7. La acción inicia una transacción y consulta el tipo de membresía seleccionado, comprobando que se encuentre activo.
8. La acción bloquea el registro del tipo de membresía mediante `lockForUpdate()`.
9. Se obtienen el nombre y la duración del tipo de membresía para almacenarlos como snapshots.
10. Se calcula automáticamente la fecha de vencimiento.
11. Se registra la membresía adquirida con los datos recibidos y los valores calculados.
12. La transacción confirma la operación.
13. `MembresiaAdquiridaResource` transforma el modelo registrado.
14. El backend devuelve HTTP `201 Created` con un mensaje de confirmación y los datos de la adquisición.

**Respuesta exitosa:**

```json
{
    "mensaje": "Membresía adquirida registrada correctamente.",
    "membresia_adquirida": {
        "id_membresia_adquirida": 1,
        "id_cliente": 1,
        "id_tipo_membresia": 1,
        "id_usuario_registro": 1,
        "nombre_tipo_snapshot": "Mensual",
        "duracion_dias_snapshot": 30,
        "fecha_inicio": "2026-11-01",
        "fecha_vencimiento": "2026-11-30 23:59:59",
        "valor_pagado": "80000.00",
        "metodo_pago": "efectivo",
        "estado": "..."
    }
}
```

Los valores son ilustrativos. El estado se calcula a partir de la fecha de vencimiento.

### Actualización de una membresía adquirida

La actualización se realiza mediante una solicitud HTTP `PATCH`.

**Endpoint:**

`PATCH /api/membresias-adquiridas/{membresiaAdquirida}`

**Nombre de ruta:** `membresias-adquiridas.update`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.
- `rol.administrativo:dueno`: restringe el acceso al rol Dueño.

La autorización también se realiza mediante `ActualizarMembresiaAdquiridaRequest`, que permite únicamente a usuarios con rol `dueno`.

**Proceso de actualización:**

1. El dueño envía una solicitud `PATCH /api/membresias-adquiridas/{membresiaAdquirida}` con uno o varios campos modificables y el motivo de la modificación.
2. Laravel comprueba la autenticación y el estado activo de la cuenta.
3. El middleware `rol.administrativo:dueno` comprueba que el usuario tenga el rol requerido.
4. `ActualizarMembresiaAdquiridaRequest` autoriza la operación y valida los datos recibidos.
5. `MembresiaAdquiridaController` obtiene los datos previamente validados.
6. El controlador ejecuta la acción `ActualizarMembresiaAdquirida`.
7. La acción inicia una transacción y bloquea el registro de la membresía adquirida mediante `lockForUpdate()`.
8. Cuando se solicita un cambio de cliente, comprueba que el cliente seleccionado exista y se encuentre activo.
9. Cuando se solicita un cambio de tipo de membresía, comprueba que el nuevo tipo exista y se encuentre activo.
10. Si cambia el tipo de membresía, actualiza los snapshots del nombre y la duración.
11. Identifica los campos cuyos valores realmente cambiaron y evita registrar modificaciones cuando no existen cambios efectivos.
12. Si cambia la fecha de inicio o el tipo de membresía, calcula nuevamente la fecha de vencimiento.
13. Guarda los cambios realizados en la membresía adquirida.
14. Despacha el evento `MembresiaAdquiridaModificadaEvent` con la información de la modificación.
15. `RegistrarModificacionMembresiaListener` recibe el evento y registra la información general y el detalle de los campos modificados.
16. La transacción confirma la actualización y los registros de auditoría.
17. `MembresiaAdquiridaResource` transforma el modelo actualizado.
18. El backend devuelve HTTP `200 OK` con un mensaje de confirmación y los datos de la membresía adquirida actualizada.

Si ocurre una excepción durante la actualización o el registro de auditoría, la transacción revierte los cambios realizados.

### Cálculo de la fecha de vencimiento

La fecha de vencimiento se calcula considerando que el día de inicio también forma parte de la duración de la membresía.

Por esta razón, se utiliza la siguiente operación:

```php
Carbon::parse($fechaInicio)
    ->addDays($duracionDias - 1)
    ->setTime(23, 59, 59);
```

De esta manera, una membresía de 30 días que inicia el 1 de noviembre vence el 30 de noviembre a las 23:59:59.

Para una membresía de un solo día, la fecha de vencimiento corresponde al mismo día de inicio a las 23:59:59.

Durante la actualización, este cálculo se vuelve a ejecutar cuando cambia la fecha de inicio o el tipo de membresía. Si se modifica otro campo, como el valor pagado o el método de pago, la fecha de vencimiento se conserva.

El cálculo se realiza en el backend, por lo que el frontend no puede establecer arbitrariamente la fecha de vencimiento.

## 5. Reglas de validación y negocio

### Autorización por roles

La consulta de membresías de un cliente y el registro de adquisiciones están permitidos a los usuarios con rol `dueno` y `empleado`.

La actualización de membresías adquiridas está permitida exclusivamente al usuario con rol `dueno`.

La autorización se comprueba mediante los respectivos Form Requests y, para la actualización, también mediante el middleware `rol.administrativo:dueno`.

### Cliente

El cliente debe existir en la base de datos y encontrarse activo.

No se permite registrar una membresía adquirida para un cliente inexistente o inactivo.

Durante la actualización, si se envía un nuevo `id_cliente`, el sistema comprueba nuevamente que el cliente seleccionado exista y se encuentre activo.

Si el cliente no cumple estas condiciones, la operación es rechazada y se conserva la asociación original de la membresía.

### Tipo de membresía

El tipo de membresía debe existir y encontrarse activo al momento del registro.

Los tipos desactivados no están disponibles para nuevas adquisiciones.

Durante la actualización, si se envía un nuevo `id_tipo_membresia`, el sistema comprueba que el tipo seleccionado exista y se encuentre activo.

Cuando se modifica el tipo de membresía, se actualizan los snapshots del nombre y la duración para conservar la información correspondiente al nuevo tipo seleccionado.

La comprobación de los registros relacionados se realiza nuevamente dentro de la transacción, evitando depender únicamente de la validación inicial del Form Request.

### Fecha de inicio

Durante el registro, la fecha de inicio es obligatoria y debe cumplir el formato `Y-m-d`.

No se permiten fechas posteriores al día actual.

Durante la actualización, la fecha de inicio es opcional. Cuando se envía, debe cumplir las mismas reglas de formato y no puede ser posterior a la fecha actual.

Si cambia la fecha de inicio, el backend recalcula la fecha de vencimiento utilizando la duración almacenada en el snapshot del tipo de membresía actual, salvo que también se haya seleccionado un nuevo tipo de membresía.

### Fecha de vencimiento

La fecha de vencimiento no es proporcionada por el frontend.

El backend la calcula utilizando la fecha de inicio y la duración correspondiente al tipo de membresía. El día de inicio se cuenta como el primer día de la membresía y el vencimiento se establece a las 23:59:59 del último día.

Durante la actualización, el vencimiento se recalcula cuando cambia la fecha de inicio o el tipo de membresía.

### Valor pagado

El valor pagado es obligatorio durante el registro, debe ser numérico y mayor que cero.

Durante la actualización es opcional, pero cuando se envía debe cumplir las mismas restricciones.

La base de datos almacena el valor con dos posiciones decimales.

### Método de pago

El método de pago es obligatorio durante el registro y opcional durante la actualización.

Cuando se envía, debe corresponder a una de las siguientes opciones:

- `efectivo`
- `nequi`
- `bancolombia`
- `otro`

No se permiten valores diferentes a los definidos.

### Motivo de modificación

Toda solicitud de actualización debe incluir el campo `motivo`.

Este campo debe contener texto, no puede estar compuesto únicamente por espacios y no puede superar los 255 caracteres.

El motivo permite identificar la razón por la cual se realizó la modificación y se almacena en el registro general de auditoría.

### Validación de cambios reales

La actualización debe incluir al menos uno de los campos modificables.

Además, el sistema compara los valores recibidos con los almacenados para identificar los cambios efectivos.

Si los datos enviados no producen ninguna modificación real, la operación se rechaza y no se genera un registro de auditoría.

### Snapshots e integridad histórica

Al registrar una membresía adquirida, el sistema almacena los siguientes valores del tipo de membresía:

- `nombre_tipo_snapshot`: nombre que tenía el tipo de membresía al momento de la adquisición.
- `duracion_dias_snapshot`: duración que tenía el tipo de membresía al momento de la adquisición.

Estos valores se almacenan directamente en la tabla `membresia_adquirida`, por lo que no dependen de los valores actuales del tipo de membresía.

Si posteriormente se modifica el nombre o la duración del tipo de membresía, los snapshots de las adquisiciones anteriores permanecen intactos.

De igual manera, cuando un tipo de membresía se desactiva, las adquisiciones existentes no se eliminan ni se modifican.

Cuando se actualiza el tipo de membresía asociado a una adquisición, los snapshots se reemplazan por los valores correspondientes al nuevo tipo seleccionado.

### Auditoría de modificaciones

Cada actualización que produce cambios reales genera un registro de auditoría.

La auditoría se organiza mediante dos tablas:

**`registro_modificaciones`**

Almacena la información general de la modificación:

- `id_modificacion`: identificador del registro.
- `id_membresia_adquirida`: membresía adquirida modificada.
- `id_usuario`: usuario administrativo responsable.
- `fecha_hora`: fecha y hora de la modificación.
- `motivo`: razón de la modificación.

**`detalle_modificacion`**

Almacena los cambios realizados en cada campo:

- `id_detalle`: identificador del detalle.
- `id_modificacion`: registro general al que pertenece.
- `campo_modificado`: nombre del campo modificado.
- `valor_anterior`: valor que tenía el campo antes de la actualización.
- `valor_nuevo`: valor que tiene después de la actualización.

El sistema registra únicamente los campos que presentaron cambios reales.

La información de auditoría permite identificar quién realizó la modificación, cuándo se realizó, por qué se realizó y qué valores fueron modificados.

### Integridad transaccional

Las operaciones de registro y actualización utilizan transacciones de base de datos.

En el caso de la actualización, el registro de la membresía y la generación de los registros de auditoría forman parte de una misma transacción.

Si ocurre una excepción durante el proceso, la operación se revierte para evitar que la membresía quede actualizada sin su correspondiente registro de auditoría o que se almacene una auditoría incompleta.

La actualización también utiliza `lockForUpdate()` sobre la membresía adquirida para proteger el registro mientras se ejecuta la operación.

### Control de concurrencia

El registro de una membresía adquirida y la desactivación de un tipo de membresía pueden ejecutarse desde procesos independientes.

Ambas operaciones utilizan transacciones y `lockForUpdate()` sobre el mismo registro de `tipo_membresia`.

Esto permite serializar las operaciones y mantener la consistencia de los datos.

Los escenarios posibles son:

- **El registro de la adquisición obtiene primero el bloqueo:** la membresía adquirida puede registrarse correctamente y, posteriormente, el tipo puede desactivarse.
- **La desactivación obtiene primero el bloqueo:** la adquisición espera a que termine la operación y, al continuar, comprueba que el tipo ya está inactivo. En consecuencia, el registro es rechazado.

En ambos casos se conserva la integridad de la información y no se permite registrar una nueva adquisición utilizando un tipo que ya se encuentra desactivado.

### Integridad referencial

La tabla `membresia_adquirida` establece relaciones mediante claves foráneas con el cliente, el tipo de membresía y el usuario administrativo que realizó el registro.

Las restricciones de la base de datos protegen la integridad de las adquisiciones y de los registros de auditoría asociados.

## 6. Rutas API

Las rutas relacionadas con el módulo se encuentran en:

`routes/api.php`

Actualmente se encuentran implementadas:

| Método | Endpoint | Nombre | Operación |
|---|---|---|---|
| GET | `/api/clientes/{cliente}/membresias` | `cliente.membresias.index` | Consultar la membresía vigente y el historial de un cliente. |
| POST | `/api/membresias-adquiridas` | `membresias-adquiridas.store` | Registrar una membresía adquirida. |
| PATCH | `/api/membresias-adquiridas/{membresiaAdquirida}` | `membresias-adquiridas.update` | Actualizar una membresía adquirida. |

Todas las rutas están protegidas mediante `auth:sanctum` y `usuario.activo`.

La autorización por rol se realiza de la siguiente manera:

- Consulta de membresías del cliente: usuarios con rol `dueno` o `empleado`.
- Registro de membresías adquiridas: usuarios con rol `dueno` o `empleado`.
- Actualización de membresías adquiridas: exclusivamente usuarios con rol `dueno`.

## 7. Pruebas automatizadas

Las pruebas del módulo se implementan mediante PHPUnit y verifican los escenarios de consulta, registro, actualización y concurrencia.

### Pruebas de consulta de membresías de un cliente

Archivo: `tests/Feature/MembresiaAdquirida/ConsultarMembresiasClienteTest.php`

Se implementaron 15 pruebas para verificar el comportamiento de la consulta.

**Escenarios comprobados:**

1. Un dueño puede consultar las membresías de un cliente.
2. Un empleado puede consultar las membresías de un cliente.
3. Un usuario no autenticado no puede consultar membresías.
4. Un usuario inactivo no puede consultar membresías.
5. No se pueden consultar las membresías de un cliente inexistente.
6. Se pueden consultar las membresías de un cliente inactivo.
7. Un cliente sin membresías adquiridas recibe un historial vacío.
8. La membresía vigente se muestra separada del historial.
9. Se calcula correctamente el estado de las membresías.
10. Se conserva la información del usuario que registró la adquisición.
11. Si la membresía más reciente está vencida, se conserva dentro del historial.
12. El historial se ordena desde la adquisición más reciente.
13. El historial se pagina de cinco en cinco registros.
14. No se puede consultar una página menor que uno.
15. No se puede consultar una página que no sea entera.

### Pruebas de registro de membresías adquiridas

Archivo: `tests/Feature/MembresiaAdquirida/RegistrarMembresiaAdquiridaTest.php`

Se implementaron 26 pruebas para verificar el comportamiento del registro.

**Escenarios comprobados:**

- Registro por parte de dueños y empleados.
- Rechazo de solicitudes de usuarios no autenticados e inactivos.
- Rechazo de clientes inexistentes o inactivos.
- Rechazo de tipos de membresía inexistentes o inactivos.
- Validación de la fecha de inicio y rechazo de fechas futuras.
- Validación del valor pagado y rechazo de valores iguales o inferiores a cero.
- Validación del método de pago y rechazo de opciones no permitidas.
- Validación de los campos obligatorios.
- Conservación de los snapshots cuando se modifica el tipo de membresía original.
- Registro con los métodos de pago `bancolombia` y `otro`.
- Cálculo correcto del vencimiento para membresías de un día.
- Registro de valores pagados con decimales.
- Cálculo del vencimiento al cambiar de mes y de año.
- Conservación de adquisiciones anteriores cuando se desactiva el tipo de membresía.
- Registro de una nueva membresía sin modificar una membresía vigente anterior.

### Pruebas de concurrencia

Archivo: `tests/Feature/MembresiaAdquirida/ConcurrenciaMembresiaAdquiridaTest.php`

Se implementó una prueba para verificar el comportamiento del registro de membresías adquiridas frente a la desactivación simultánea del tipo de membresía asociado.

**Escenario comprobado:**

- Se ejecutan procesos independientes para registrar una membresía adquirida y desactivar el tipo de membresía correspondiente.
- Se comprueba que la operación de desactivación pueda completarse y que el registro de la adquisición respete el estado del tipo de membresía.
- Se verifica el resultado de ambas operaciones y la consistencia de los registros almacenados.

El escenario utiliza procesos independientes y una base de datos MySQL para comprobar el comportamiento de los bloqueos transaccionales.

### Pruebas de actualización de membresías adquiridas

Archivo: `tests/Feature/MembresiaAdquirida/ActualizarMembresiaAdquiridaTest.php`

Se implementaron 19 pruebas para verificar el comportamiento de la actualización.

**Escenarios comprobados:**

1. Un dueño puede actualizar el valor pagado de una membresía adquirida.
2. Un dueño puede actualizar el cliente de una membresía adquirida.
3. Un dueño puede actualizar el tipo de membresía y sus snapshots.
4. Un dueño puede actualizar la fecha de inicio y recalcular el vencimiento.
5. Un dueño puede actualizar el método de pago de una membresía adquirida.
6. Un dueño puede actualizar varios campos de una membresía adquirida.
7. Un empleado no puede actualizar una membresía adquirida.
8. Un usuario no autenticado no puede actualizar una membresía adquirida.
9. No se puede actualizar una membresía sin campos modificables.
10. No se puede actualizar una membresía con un motivo vacío.
11. No se puede actualizar una membresía con un valor pagado negativo.
12. No se puede actualizar una membresía con un método de pago no permitido.
13. No se puede asignar un cliente inactivo a una membresía adquirida.
14. No se puede asignar un tipo de membresía inactivo.
15. No se puede actualizar una membresía con los mismos valores.
16. No se puede asignar un cliente inexistente.
17. No se puede asignar un tipo de membresía inexistente.
18. No se puede actualizar una membresía adquirida inexistente.
19. Se revierte la actualización si falla el registro de auditoría.

**Aspectos verificados:**

- Actualización individual y simultánea de los campos permitidos.
- Validación de permisos según el rol del usuario administrativo.
- Validación de clientes y tipos de membresía existentes y activos.
- Rechazo de solicitudes que no cumplen las reglas de validación.
- Rechazo de actualizaciones que no generan cambios reales.
- Recalculación de la fecha de vencimiento cuando corresponde.
- Actualización de snapshots cuando cambia el tipo de membresía.
- Registro de auditoría con los campos modificados, sus valores anteriores y nuevos, el motivo y el usuario responsable.
- Reversión de los cambios de la membresía y de la auditoría cuando ocurre una excepción durante la operación.

### Ejecución de las pruebas

Las pruebas de consulta se ejecutan mediante:

```bash
herd php artisan test --filter=ConsultarMembresiasClienteTest
```

Las pruebas de registro se ejecutan mediante:

```bash
herd php artisan test --filter=RegistrarMembresiaAdquiridaTest
```

La prueba de concurrencia se ejecuta mediante:

```bash
herd php artisan test --filter=ConcurrenciaMembresiaAdquiridaTest
```

Las pruebas de actualización se ejecutan mediante:

```bash
herd php artisan test --filter=ActualizarMembresiaAdquiridaTest
```

Para ejecutar todas las pruebas del módulo:

```bash
herd php artisan test tests/Feature/MembresiaAdquirida
```

### Resultado de la última ejecución del módulo

```text
Tests: 61 passed (301 assertions)
Duration: 26.51s
```

## 8. Estado del módulo

El módulo de gestión de membresías adquiridas cuenta con la consulta de membresías de un cliente (RF10), el registro de adquisiciones (RF14) y la actualización de adquisiciones (RF15), implementados y cubiertos mediante pruebas automatizadas.

La consulta permite identificar la membresía vigente y revisar el historial de adquisiciones del cliente.

El registro permite asociar una adquisición con un cliente activo y un tipo de membresía disponible, almacenando la información correspondiente al pago y al período de vigencia.

La actualización permite modificar los datos de una adquisición, recalcular su fecha de vencimiento cuando corresponde y conservar los snapshots del tipo de membresía asociado.

Las modificaciones realizadas quedan registradas mediante un sistema de auditoría que conserva el usuario administrativo responsable, el motivo y los valores anteriores y nuevos de cada campo modificado.

El cálculo de la fecha de vencimiento se realiza automáticamente en el backend. Los snapshots permiten conservar la información histórica del tipo de membresía correspondiente a cada adquisición.

También se implementaron transacciones y control de concurrencia para proteger los registros y mantener la consistencia de la información.

## 9. Consumo de la API

Esta sección describe cómo consumir los endpoints del módulo de membresías adquiridas desde el frontend o herramientas de pruebas como Postman.

### Configuración general

**URL base:**

```text
{{base_url}}
```

**Autenticación:**

Las solicitudes utilizan autenticación basada en sesiones mediante Laravel Sanctum.

El usuario debe contar con una sesión autenticada y una cuenta activa.

La autorización por roles se establece de la siguiente manera:

- Registro de membresías adquiridas: usuarios con rol `dueno` o `empleado`.
- Actualización de membresías adquiridas: exclusivamente usuarios con rol `dueno`.

**Encabezados:**

| Encabezado | Valor |
|---|---|
| `Accept` | `application/json` |
| `Content-Type` | `application/json` |
| `Origin` | URL del frontend. |
| `Referer` | URL de referencia del frontend. |

Cuando se utiliza autenticación basada en cookies, se debe conservar la configuración de sesión y protección CSRF establecida por Laravel Sanctum.

### 9.1. Registrar membresía adquirida

**Método:** `POST`

**Endpoint:** `/api/membresias-adquiridas`

**Nombre de ruta:** `membresias-adquiridas.store`

**RF14**

Permite registrar una nueva membresía adquirida, asociándola con un cliente activo, un tipo de membresía activo y el usuario administrativo responsable del registro.

**Autorización:** Sesión autenticada con rol `dueno` o `empleado`.

**Body (JSON):**

```json
{
    "id_cliente": 1,
    "id_tipo_membresia": 1,
    "fecha_inicio": "2026-12-03",
    "valor_pagado": 75000,
    "metodo_pago": "efectivo"
}
```

**Campos:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id_cliente` | Integer | Sí | Identificador de un cliente existente y activo. |
| `id_tipo_membresia` | Integer | Sí | Identificador de un tipo de membresía existente y activo. |
| `fecha_inicio` | Date | Sí | Fecha de inicio de la membresía. Formato `Y-m-d`, no puede ser futura. |
| `valor_pagado` | Numeric | Sí | Valor efectivamente pagado. Debe ser mayor que cero. |
| `metodo_pago` | String | Sí | Método de pago: `efectivo`, `nequi`, `bancolombia` u `otro`. |

**Consideraciones:**

- La fecha de vencimiento no se recibe desde el frontend.
- El backend calcula automáticamente el vencimiento a partir de la fecha de inicio y la duración del tipo de membresía.
- El día de inicio se cuenta como el primer día de vigencia y el vencimiento se establece a las 23:59:59 del último día.
- Se almacenan snapshots del nombre y la duración del tipo de membresía al momento de la adquisición.
- El identificador del usuario administrativo responsable se obtiene automáticamente de la sesión autenticada.
- La operación se ejecuta dentro de una transacción y utiliza bloqueo del tipo de membresía para proteger la integridad del registro frente a operaciones concurrentes de desactivación.

**Respuesta exitosa: `201 Created`**

```json
{
    "mensaje": "Membresía adquirida registrada correctamente.",
    "membresia_adquirida": {
        "id_membresia_adquirida": 1,
        "id_cliente": 1,
        "id_tipo_membresia": 1,
        "id_usuario_registro": 1,
        "nombre_tipo_snapshot": "Mensual",
        "duracion_dias_snapshot": 30,
        "fecha_inicio": "2026-12-03",
        "fecha_vencimiento": "2027-01-01 23:59:59",
        "valor_pagado": "75000.00",
        "metodo_pago": "efectivo",
        "estado": "activa"
    }
}
```

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene autorización. |
| `422 Unprocessable Entity` | Alguno de los campos incumple las reglas de validación, el cliente o tipo de membresía no existe o se encuentra inactivo. |

### 9.2. Actualizar membresía adquirida

**Método:** `PATCH`

**Endpoint:** `/api/membresias-adquiridas/{membresiaAdquirida}`

**Nombre de ruta:** `membresias-adquiridas.update`

**RF15**

Permite actualizar parcial o simultáneamente los datos de una membresía adquirida, registrando el motivo y la información de los cambios realizados en el sistema de auditoría.

**Autorización:** Sesión autenticada exclusivamente con rol `dueno`.

**Parámetros de ruta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `membresiaAdquirida` | Integer | Sí | Identificador de la membresía adquirida que se desea actualizar. |

**Body (JSON):**

Todos los campos modificables son opcionales, pero se debe enviar al menos uno de ellos. El campo `motivo` siempre es obligatorio.

```json
{
    "valor_pagado": 80000,
    "metodo_pago": "nequi",
    "motivo": "Corrección del valor pagado y método de pago."
}
```

**Campos:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id_cliente` | Integer | No | Identificador de un cliente existente y activo. |
| `id_tipo_membresia` | Integer | No | Identificador de un tipo de membresía existente y activo. |
| `fecha_inicio` | Date | No | Nueva fecha de inicio. Formato `Y-m-d`, no puede ser futura. |
| `valor_pagado` | Numeric | No | Nuevo valor pagado. Debe ser mayor que cero. |
| `metodo_pago` | String | No | Método de pago: `efectivo`, `nequi`, `bancolombia` u `otro`. |
| `motivo` | String | Sí | Justificación de la modificación. Máximo 255 caracteres y no puede contener únicamente espacios. |

**Consideraciones:**

- La actualización es parcial y permite modificar uno o varios atributos simultáneamente.
- El motivo es obligatorio incluso cuando se modifica un solo atributo.
- No se permite actualizar una membresía si no se envía ningún campo modificable.
- El sistema compara los valores enviados con los almacenados y rechaza las solicitudes que no producen cambios reales.
- Cuando cambia el tipo de membresía, se actualizan los snapshots de su nombre y duración.
- Cuando cambia la fecha de inicio o el tipo de membresía, el backend recalcula automáticamente la fecha de vencimiento.
- Los atributos que no se modifican conservan sus valores actuales.
- Cada actualización efectiva genera un registro general de auditoría y los detalles de los campos modificados.
- La auditoría conserva el usuario responsable, la fecha y hora, el motivo y los valores anteriores y nuevos.
- La actualización y sus registros de auditoría se ejecutan dentro de una misma transacción. Si ocurre un error durante el proceso, los cambios se revierten.

**Respuesta exitosa: `200 OK`**

```json
{
    "mensaje": "Membresía adquirida actualizada correctamente.",
    "membresia_adquirida": {
        "id_membresia_adquirida": 1,
        "id_cliente": 1,
        "id_tipo_membresia": 1,
        "id_usuario_registro": 1,
        "nombre_tipo_snapshot": "Mensual",
        "duracion_dias_snapshot": 30,
        "fecha_inicio": "2026-12-03",
        "fecha_vencimiento": "2027-01-01 23:59:59",
        "valor_pagado": "80000.00",
        "metodo_pago": "nequi",
        "estado": "activa",
        "usuario_registro": {
            "id_usuario": 1,
            "usuario": "dueno",
            "rol": "dueno",
            "activo": true
        },
        "cliente": {
            "id_cliente": 1,
            "nombres": "Juan",
            "apellidos": "Perez",
            "documento": "1234567890",
            "activo": true
        },
        "tipo_membresia": {
            "id_tipo_membresia": 1,
            "nombre": "Mensual",
            "duracion_dias": 30,
            "precio": "80000.00",
            "activo": true
        }
    }
}
```

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene permisos de propietario (`dueno`). |
| `404 Not Found` | La membresía adquirida solicitada no existe. |
| `422 Unprocessable Entity` | Alguno de los campos incumple las reglas de validación, falta el motivo, no se envían campos modificables o no se detectan cambios reales. |

### Consulta de membresías de un cliente

La consulta de la membresía vigente y el historial de adquisiciones se realiza mediante el endpoint:

`GET /api/clientes/{cliente}/membresias`

Esta operación corresponde al RF10 y se encuentra documentada en la sección de consumo de API del módulo **02 - Clientes**.