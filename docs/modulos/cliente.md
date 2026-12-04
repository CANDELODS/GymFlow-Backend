# Módulo de gestión de clientes -- GymFlow

## 1. Objetivo y alcance

El módulo de gestión de clientes permite registrar, consultar, actualizar y gestionar el estado de los clientes del gimnasio, almacenando su información personal y de contacto, así como la autorización para el tratamiento de sus datos personales.

El registro contempla los nombres, apellidos, documento de identidad y teléfono del cliente. El sistema verifica que el documento no se encuentre registrado previamente y establece automáticamente el estado inicial del cliente como activo.

Una característica importante del módulo es la posibilidad de registrar la primera membresía del cliente durante el mismo proceso de creación. De esta manera, el usuario administrativo puede registrar al cliente y, opcionalmente, asociarle una membresía adquirida mediante una única solicitud HTTP.

El registro de la membresía es independiente de la creación del cliente. Si los datos de la membresía no cumplen las reglas de validación o se presenta un error durante su registro, el cliente permanece almacenado en la base de datos.

Adicionalmente, el módulo permite consultar los clientes registrados mediante búsqueda y filtros, facilitando la identificación de clientes y el seguimiento del estado de sus membresías adquiridas.

La consulta de clientes contempla la última membresía adquirida por cada cliente, cuyo estado se determina automáticamente según su fecha de vencimiento.

El módulo también permite consultar la información de membresías de un cliente específico. Esta operación presenta de manera independiente la membresía vigente, cuando existe, y el historial completo de adquisiciones del cliente, incluyendo el usuario administrativo responsable de cada registro.

El historial se ordena desde la adquisición más reciente y se presenta mediante paginación de cinco registros por página. Los clientes que no tienen una membresía vigente pueden consultar igualmente sus adquisiciones anteriores, incluso cuando se encuentran deshabilitados.

El módulo también permite actualizar la información de los clientes registrados y gestionar su estado. Los usuarios administrativos pueden modificar los nombres, apellidos, documento y teléfono, así como habilitar o deshabilitar un cliente.

La actualización de información permite modificar parcialmente los campos editables, conservando los valores de aquellos que no se envían. También permite modificar el estado del cliente durante la misma operación. Adicionalmente, existe una operación independiente para cambiar exclusivamente su estado.

Los clientes deshabilitados conservan su información personal y sus registros históricos de membresías adquiridas. Pueden habilitarse nuevamente cuando corresponda.

Las operaciones del módulo están disponibles para usuarios administrativos con rol Dueño o Empleado.

### Funcionalidades implementadas

- Registro de clientes por parte de usuarios administrativos.
- Registro de nombres, apellidos, documento y teléfono.
- Validación de unicidad del documento de identidad.
- Autorización obligatoria para el tratamiento de datos personales.
- Registro automático de la fecha de autorización por parte del backend.
- Asignación automática del estado activo al cliente.
- Registro opcional de la primera membresía durante la creación del cliente.
- Reutilización de las reglas de validación y la lógica de registro de membresías adquiridas.
- Conservación del cliente cuando los datos de la membresía son inválidos o su registro presenta un error.
- Consulta de clientes por parte de dueños y empleados.
- Búsqueda por nombres, apellidos, documento y teléfono mediante coincidencias parciales.
- Filtrado por estado del cliente: activo o inactivo.
- Filtrado por estado de la última membresía adquirida: activa, por vencer, vencida o sin membresía.
- Clasificación automática del estado de la membresía según su fecha de vencimiento.
- Consulta de la última membresía adquirida de cada cliente.
- Paginación de cinco registros por página y conservación de filtros entre páginas.
- Consulta de la membresía vigente y del historial de adquisiciones de un cliente específico.
- Separación de la membresía vigente y el historial para evitar mostrar dos veces la misma adquisición.
- Ordenamiento del historial desde la adquisición más reciente.
- Paginación del historial de cinco registros por página.
- Consulta de la información del usuario administrativo responsable de cada adquisición.
- Consulta del historial de membresías de clientes deshabilitados.
- Clasificación automática del estado de cada membresía adquirida.
- Actualización parcial de la información de clientes.
- Validación de unicidad del documento al actualizar un cliente, excluyendo su propio registro.
- Actualización opcional del estado durante la modificación de información.
- Habilitación y deshabilitación de clientes mediante una operación independiente.
- Conservación de la autorización para el tratamiento de datos personales y su fecha durante las actualizaciones.
- Conservación de los registros históricos de membresías al actualizar o cambiar el estado de un cliente.
- Posibilidad de habilitar nuevamente clientes previamente deshabilitados.

## 2. Tecnologías utilizadas

| Tecnología | Responsabilidad |
|---|---|
| Laravel 13 | Backend y gestión de solicitudes. |
| Laravel Sanctum | Autenticación de solicitudes API. |
| MySQL 8 | Almacenamiento de clientes y relaciones. |
| PHPUnit | Pruebas automatizadas. |
| Laravel Validation | Validación de los datos recibidos. |
| Laravel Eloquent | Persistencia de información mediante modelos. |
| Laravel Resources | Transformación y estructuración de las respuestas JSON. |

## 3. Componentes y responsabilidades

### Cliente

Archivo: `app/Models/Cliente.php`

Representa el modelo asociado a la tabla `cliente`.

El modelo permite gestionar la información de los clientes y sus relaciones con las membresías adquiridas.

Entre sus relaciones se encuentran:

- `membresiasAdquiridas()`: permite obtener las membresías adquiridas asociadas al cliente.
- `ultimaMembresiaAdquirida()`: permite obtener la última membresía adquirida del cliente mediante `ofMany()`.

La relación `ultimaMembresiaAdquirida()` utiliza `fecha_inicio` como criterio principal de selección y emplea `created_at` e `id_membresia_adquirida` como criterios adicionales de desempate.

Esta relación permite consultar la última adquisición sin recuperar innecesariamente todo el historial de membresías del cliente.

### RegistrarClienteRequest

Archivo: `app/Http/Requests/Cliente/RegistrarClienteRequest.php`

Valida y autoriza las solicitudes de registro de clientes.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `nombres` | Obligatorio, texto y máximo 100 caracteres. |
| `apellidos` | Obligatorio, texto y máximo 100 caracteres. |
| `documento` | Obligatorio, texto, máximo 30 caracteres y único en la tabla `cliente`. |
| `telefono` | Obligatorio, texto y máximo 20 caracteres. |
| `autorizacion_tratamiento` | Obligatorio y debe contener una aceptación válida. |
| `registrar_membresia` | Opcional y de tipo booleano. Indica si se desea registrar la primera membresía durante la creación del cliente. |

El Form Request valida exclusivamente los datos correspondientes al cliente y el indicador opcional de registro de membresía.

Los datos de la membresía no se validan en este componente, ya que el cliente debe poder registrarse independientemente del resultado de esa operación.

También proporciona mensajes de validación personalizados en español y atributos descriptivos para los errores.

### ConsultarClientesRequest

Archivo: `app/Http/Requests/Cliente/ConsultarClientesRequest.php`

Valida y autoriza las solicitudes de consulta de clientes.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Parámetros validados:**

| Parámetro | Reglas |
|---|---|
| `buscar` | Opcional, texto y máximo 100 caracteres. Permite buscar por nombres, apellidos, documento o teléfono. |
| `activo` | Opcional y debe contener un valor booleano válido. |
| `estado_membresia` | Opcional y debe corresponder a `activa`, `por_vencer`, `vencida` o `sin_membresia`. |
| `page` | Opcional, entero mayor o igual a 1. |

El Form Request centraliza la validación de los parámetros de consulta y evita que se ejecuten búsquedas con valores inválidos.

También proporciona mensajes de validación personalizados en español.

### ConsultarMembresiasClienteRequest

Archivo: `app/Http/Requests/Cliente/ConsultarMembresiasClienteRequest.php`

Valida y autoriza las solicitudes destinadas a consultar la información de membresías de un cliente específico.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Parámetros validados:**

- `page`: opcional, debe ser un número entero mayor o igual a 1. Permite especificar la página del historial que se desea consultar.

El cliente se identifica mediante el parámetro de ruta `{cliente}`, resuelto por Laravel mediante model binding.

La consulta no exige que el cliente se encuentre activo. Esto permite consultar sus adquisiciones históricas incluso cuando su cuenta ha sido deshabilitada.

El Form Request centraliza la validación del parámetro de paginación y proporciona mensajes personalizados en español.

### ActualizarClienteRequest

Archivo: `app/Http/Requests/Cliente/ActualizarClienteRequest.php`

Valida y autoriza las solicitudes de actualización de información de clientes.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `nombres` | Opcional; cuando se envía, es obligatorio, debe ser texto y tener máximo 100 caracteres. |
| `apellidos` | Opcional; cuando se envía, es obligatorio, debe ser texto y tener máximo 100 caracteres. |
| `documento` | Opcional; cuando se envía, es obligatorio, debe ser texto, tener máximo 30 caracteres y ser único, excluyendo el registro actualizado. |
| `telefono` | Opcional; cuando se envía, es obligatorio, debe ser texto y tener máximo 20 caracteres. |
| `activo` | Opcional; cuando se envía, es obligatorio y debe ser un valor booleano válido. |

El uso de la regla `sometimes` permite realizar actualizaciones parciales, conservando los valores de los campos que no se incluyen en la solicitud.

La autorización para el tratamiento de datos personales y su fecha no forman parte de los campos editables de esta operación.

También proporciona mensajes de validación personalizados en español.

### CambiarEstadoClienteRequest

Archivo: `app/Http/Requests/Cliente/CambiarEstadoClienteRequest.php`

Valida y autoriza las solicitudes destinadas exclusivamente a cambiar el estado de un cliente.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Campos validados:**

- `activo`: obligatorio y debe contener un valor booleano válido.

Este Form Request exige que el estado sea enviado en cada solicitud, evitando cambios de estado sin especificar el nuevo valor.

También proporciona mensajes de validación personalizados en español.

### RegistrarCliente

Archivo: `app/Actions/Cliente/RegistrarCliente.php`

Centraliza la operación de registro de clientes.

Responsabilidades:

1. Recibir los datos previamente validados.
2. Crear el cliente mediante Eloquent.
3. Asignar automáticamente el estado inicial activo.
4. Registrar la autorización para el tratamiento de datos personales.
5. Generar la fecha de autorización mediante `now()`.
6. Devolver la instancia del cliente registrado.

La fecha de autorización se genera en el backend, por lo que no puede ser establecida arbitrariamente desde el frontend.

La acción no registra membresías adquiridas. Esta operación se ejecuta posteriormente desde el controlador cuando se solicita el registro opcional de la primera membresía.

### ConsultarClientes

Archivo: `app/Actions/Cliente/ConsultarClientes.php`

Centraliza la lógica de consulta de clientes y aplicación de filtros.

Responsabilidades:

1. Recibir los parámetros previamente validados.
2. Construir la consulta de clientes mediante Eloquent.
3. Cargar anticipadamente la relación `ultimaMembresiaAdquirida`.
4. Aplicar la búsqueda parcial en los campos nombres, apellidos, documento y teléfono.
5. Aplicar el filtro por estado del cliente cuando se proporciona el parámetro `activo`.
6. Aplicar el filtro por estado de la última membresía adquirida.
7. Ordenar los resultados alfabéticamente por nombres y apellidos.
8. Paginar los resultados de cinco en cinco registros.
9. Conservar los parámetros de consulta mediante `withQueryString()`.

La búsqueda utiliza coincidencias parciales con `LIKE`.

Para el filtro `sin_membresia`, se consultan los clientes que nunca han adquirido una membresía.

Para los demás estados, se utiliza la relación `ultimaMembresiaAdquirida`, evitando clasificar al cliente según una adquisición anterior.

### ConsultarMembresiasCliente

Archivo: `app/Actions/Cliente/ConsultarMembresiasCliente.php`

Centraliza la consulta de la membresía vigente y el historial de adquisiciones de un cliente.

Responsabilidades:

1. Consultar la última membresía adquirida mediante `ultimaMembresiaAdquirida()`.
2. Cargar la relación `usuarioRegistro` para obtener el usuario administrativo responsable de la adquisición.
3. Determinar si la última adquisición continúa vigente.
4. Consultar el historial completo de membresías adquiridas.
5. Cargar la información del usuario administrativo que registró cada adquisición.
6. Ordenar el historial desde la adquisición más reciente.
7. Excluir del historial la membresía vigente cuando exista, para evitar duplicarla.
8. Paginar el historial de cinco en cinco registros.
9. Conservar los parámetros de consulta mediante `withQueryString()`.

La acción devuelve un arreglo con dos elementos:

- `membresia_vigente`: instancia de `MembresiaAdquirida` o `null`.
- `historial`: instancia de `LengthAwarePaginator`.

La membresía se considera vigente cuando su fecha de vencimiento es igual o posterior a la fecha actual.

La consulta se realiza independientemente del estado del cliente, por lo que también permite recuperar el historial de clientes deshabilitados.

### ActualizarCliente

Archivo: `app/Actions/Cliente/ActualizarCliente.php`

Centraliza la actualización de información de un cliente.

Responsabilidades:

1. Recibir el cliente que se actualizará y los datos previamente validados.
2. Actualizar únicamente los campos recibidos.
3. Recuperar el modelo actualizado mediante `refresh()`.
4. Devolver el cliente actualizado.

Los campos de autorización para el tratamiento de datos personales y su fecha no se modifican mediante esta operación.

### CambiarEstadoCliente

Archivo: `app/Actions/Cliente/CambiarEstadoCliente.php`

Centraliza la activación y desactivación de clientes.

Responsabilidades:

1. Recibir el cliente y el nuevo estado.
2. Actualizar exclusivamente el atributo `activo`.
3. Recuperar el modelo actualizado mediante `refresh()`.
4. Devolver el cliente actualizado.

La operación no modifica los demás datos personales ni los registros históricos de membresías adquiridas.

### ClienteController

Archivo: `app/Http/Controllers/ClienteController.php`

Coordina las solicitudes HTTP relacionadas con la gestión de clientes.

Implementa los métodos:

- `index()`: consulta clientes mediante filtros y paginación.
- `store()`: registra clientes y, opcionalmente, su primera membresía.
- `update()`: actualiza parcialmente la información de un cliente.
- `cambiarEstado()`: activa o desactiva un cliente.

En el registro opcional de membresías, el controlador reutiliza `ReglasMembresiaAdquirida` para validar los datos y ejecuta `RegistrarMembresiaAdquirida` cuando son válidos.

### ClienteResource

Archivo: `app/Http/Resources/ClienteResource.php`

Transforma el modelo `Cliente` en una respuesta JSON controlada.

Atributos expuestos:

- `id_cliente`
- `nombres`
- `apellidos`
- `documento`
- `telefono`
- `activo`
- `autorizacion_tratamiento`
- `fecha_autorizacion`

Cuando la relación `ultimaMembresiaAdquirida` está cargada, también incluye:

- `membresia`: información de la última membresía adquirida mediante `MembresiaAdquiridaResource`.
- `estado_membresia`: estado calculado de la última membresía adquirida.

Si el cliente no tiene adquisiciones, `membresia` devuelve `null` y `estado_membresia` devuelve `sin_membresia`.

### MembresiaAdquiridaResource

Archivo: `app/Http/Resources/MembresiaAdquiridaResource.php`

Se utiliza para transformar la información de las membresías adquiridas.

En las consultas de historial incluye los datos de la adquisición, el estado calculado y la información del usuario administrativo responsable cuando la relación `usuarioRegistro` está cargada.

### EstadoMembresia

Archivo: `app/Support/EstadoMembresia.php`

Centraliza el cálculo del estado de una membresía adquirida según su fecha de vencimiento.

Estados posibles:

| Estado | Condición |
|---|---|
| `vencida` | La fecha de vencimiento es anterior al día actual. |
| `por_vencer` | La fecha de vencimiento se encuentra entre el día actual y los próximos diez días, inclusive. |
| `activa` | La fecha de vencimiento es posterior al límite de los próximos diez días. |
| `sin_membresia` | No existe una fecha de vencimiento asociada. |

Esta clase se reutiliza en los recursos de clientes y membresías adquiridas para mantener una clasificación uniforme.

## 4. Flujo de registro

El registro de clientes se realiza mediante una solicitud HTTP `POST`.

### Endpoint

`POST /api/clientes`

**Nombre de ruta:** `cliente.store`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.

La autorización por rol se realiza mediante `RegistrarClienteRequest`, que permite el acceso a usuarios con rol `dueno` o `empleado`.

### Proceso de registro

1. El usuario administrativo envía una solicitud `POST /api/clientes`.
2. Laravel comprueba la autenticación mediante `auth:sanctum`.
3. El middleware `VerificarUsuarioActivo` comprueba que la cuenta administrativa esté activa.
4. `RegistrarClienteRequest` autoriza la operación y valida los datos recibidos.
5. `ClienteController` ejecuta `RegistrarCliente`.
6. La acción crea el cliente con estado activo y registra la autorización para el tratamiento de datos personales junto con la fecha generada por el backend.
7. Si no se solicita registrar una membresía, el backend devuelve HTTP `201 Created` con los datos del cliente.
8. Si se solicita registrar una membresía, el controlador valida sus datos mediante `ReglasMembresiaAdquirida`.
9. Si los datos de la membresía son válidos, ejecuta `RegistrarMembresiaAdquirida`.
10. Si el registro de la membresía finaliza correctamente, el backend devuelve los datos del cliente y de la membresía adquirida.
11. Si los datos de la membresía son inválidos o se presenta una excepción durante su registro, el cliente permanece registrado y el backend informa que la membresía no pudo registrarse.

### Registro opcional de membresía

El campo `registrar_membresia` determina si se intenta registrar la primera membresía durante la creación del cliente.

Cuando su valor es `true`, se deben enviar los datos de la membresía dentro del objeto `membresia`.

Los datos se validan mediante las reglas compartidas del módulo de membresías adquiridas.

**Importante:** el registro del cliente y el registro de la membresía no constituyen una única transacción. Si la membresía no puede registrarse, el cliente permanece almacenado.

### Respuestas exitosas

Cuando únicamente se registra el cliente, la API devuelve HTTP `201 Created`:

```json
{
    "mensaje": "Cliente registrado correctamente.",
    "cliente": {
        "id_cliente": 1,
        "nombres": "Carlos",
        "apellidos": "Gomez",
        "documento": "1234567890",
        "telefono": "3001234567",
        "activo": true,
        "autorizacion_tratamiento": true,
        "fecha_autorizacion": "2026-12-01 10:00:00"
    }
}
```

Cuando también se registra la primera membresía, la respuesta incluye `membresia_adquirida`.

Los valores son ilustrativos.

Cuando el cliente se registra correctamente, pero no es posible registrar la membresía, la respuesta mantiene HTTP `201 Created` e informa:

- El cliente registrado.
- `membresia_registrada`: `false`.
- Los errores de validación, cuando corresponda.

Si ocurre una excepción durante el registro de la membresía, se informa el resultado sin eliminar el cliente registrado.

## 5. Flujo de consulta de clientes

La consulta de clientes se realiza mediante una solicitud HTTP `GET`.

### Endpoint

`GET /api/clientes`

**Nombre de ruta:** `cliente.index`

**Middlewares aplicados:**

- `auth:sanctum`
- `usuario.activo`

La autorización por rol permite el acceso a usuarios `dueno` y `empleado`.

### Parámetros de consulta

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `buscar` | String | No | Término utilizado para buscar por nombres, apellidos, documento o teléfono. |
| `activo` | Boolean | No | Filtra clientes activos o inactivos. |
| `estado_membresia` | String | No | Filtra por estado de la última membresía adquirida. |
| `page` | Integer | No | Número de página que se desea consultar. |

Los valores permitidos para `estado_membresia` son:

- `activa`
- `por_vencer`
- `vencida`
- `sin_membresia`

### Proceso de consulta

1. El usuario administrativo solicita consultar los clientes.
2. El frontend envía una solicitud `GET /api/clientes`.
3. Laravel comprueba la autenticación y el estado activo de la cuenta administrativa.
4. `ConsultarClientesRequest` autoriza la operación y valida los parámetros recibidos.
5. `ClienteController` ejecuta `ConsultarClientes` con los filtros validados.
6. La acción construye la consulta y carga anticipadamente la última membresía adquirida.
7. Se aplican los filtros de búsqueda, estado del cliente y estado de membresía.
8. Los resultados se ordenan por nombres y apellidos.
9. La consulta se pagina de cinco en cinco registros.
10. `ClienteResource::collection()` transforma los resultados.
11. El backend devuelve HTTP `200 OK` con los clientes y la información de paginación.

### Búsqueda

La búsqueda utiliza coincidencias parciales en los siguientes campos:

- Nombres.
- Apellidos.
- Documento.
- Teléfono.

Ejemplo:

`GET /api/clientes?buscar=carlos`

La consulta devuelve los clientes que contienen el término en alguno de los campos indicados.

### Filtro por estado del cliente

El parámetro `activo` permite consultar:

- Clientes activos mediante `activo=true`.
- Clientes inactivos mediante `activo=false`.

Ejemplos:

`GET /api/clientes?activo=true`

`GET /api/clientes?activo=false`

### Filtro por estado de membresía

El parámetro `estado_membresia` permite filtrar clientes según la última membresía adquirida.

Ejemplos:

`GET /api/clientes?estado_membresia=activa`

`GET /api/clientes?estado_membresia=por_vencer`

`GET /api/clientes?estado_membresia=vencida`

`GET /api/clientes?estado_membresia=sin_membresia`

Los estados se determinan según la fecha de vencimiento de la última adquisición, no según cualquier membresía anterior del cliente.

### Combinación de filtros

Los parámetros pueden combinarse en una misma solicitud.

Ejemplo:

`GET /api/clientes?buscar=carlos&activo=true&estado_membresia=activa`

Esta consulta devuelve clientes activos que coincidan con la búsqueda y cuya última membresía tenga estado `activa`.

### Paginación

La consulta devuelve cinco clientes por página.

Ejemplo:

`GET /api/clientes?page=2`

Los filtros aplicados se conservan al cambiar de página mediante `withQueryString()`.

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta administrativa está desactivada o no tiene autorización. |
| `422 Unprocessable Entity` | Los parámetros de consulta incumplen las reglas de validación. |

## 6. Flujo de consulta de membresías de un cliente

La consulta de membresías se realiza mediante una solicitud HTTP `GET`.

### Endpoint

`GET /api/clientes/{cliente}/membresias`

**Nombre de ruta:** `cliente.membresias.index`

**Middlewares aplicados:**

- `auth:sanctum`
- `usuario.activo`

La autorización por rol permite el acceso a usuarios `dueno` y `empleado`.

### Proceso de consulta

1. El usuario administrativo selecciona un cliente.
2. El frontend envía una solicitud `GET /api/clientes/{cliente}/membresias`.
3. Laravel comprueba la autenticación y el estado activo de la cuenta administrativa.
4. `ConsultarMembresiasClienteRequest` autoriza la operación y valida el parámetro de paginación.
5. Laravel identifica al cliente mediante model binding.
6. `MembresiaAdquiridaController` ejecuta `ConsultarMembresiasCliente`.
7. La acción obtiene la última membresía adquirida y determina si continúa vigente.
8. Se consulta el historial de adquisiciones, incluyendo la información del usuario administrativo responsable.
9. Si existe una membresía vigente, se excluye del historial para evitar duplicarla.
10. El historial se ordena desde la adquisición más reciente y se pagina de cinco en cinco registros.
11. `MembresiaAdquiridaResource` transforma la membresía vigente y los registros históricos.
12. El backend devuelve HTTP `200 OK` con la información organizada en dos secciones.

### Estructura de la respuesta

La respuesta contiene tres elementos:

- `mensaje`: confirmación de la consulta.
- `membresia_vigente`: información de la última membresía cuando continúa vigente; de lo contrario, `null`.
- `historial`: colección paginada de las demás adquisiciones del cliente.

Ejemplo de estructura:

```json
{
    "mensaje": "Información de membresías consultada correctamente.",
    "membresia_vigente": null,
    "historial": {
        "data": [],
        "links": {},
        "meta": {}
    }
}
```

La estructura es ilustrativa. Laravel genera los enlaces y metadatos de paginación.

### Membresía vigente

Se considera vigente cuando la fecha de vencimiento de la última adquisición es igual o posterior al día actual.

Si la última adquisición está vencida, `membresia_vigente` devuelve `null`.

### Historial de adquisiciones

El historial contiene las adquisiciones del cliente, excluyendo la membresía vigente cuando esta se presenta por separado.

Los registros se ordenan mediante:

1. `fecha_inicio` descendente.
2. `created_at` descendente.
3. `id_membresia_adquirida` descendente.

Cada registro incluye la información del usuario administrativo responsable de la adquisición.

El historial se pagina de cinco en cinco registros y permite consultar clientes deshabilitados.

### Parámetro de paginación

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `page` | Integer | No | Página del historial que se desea consultar. |

Ejemplo:

`GET /api/clientes/1/membresias?page=2`

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta administrativa está desactivada o no tiene autorización. |
| `404 Not Found` | El cliente solicitado no existe. |
| `422 Unprocessable Entity` | El parámetro de paginación incumple las reglas de validación. |

## 7. Flujo de actualización y gestión del estado

El módulo permite actualizar parcialmente la información de un cliente y gestionar su estado.

Estas operaciones pueden realizarse mediante dos endpoints independientes.

### Actualizar información

**Endpoint:** `PATCH /api/clientes/{cliente}`

**Nombre de ruta:** `cliente.update`

Permite modificar parcialmente:

- Nombres.
- Apellidos.
- Documento.
- Teléfono.
- Estado de activación.

Los campos que no se envían conservan sus valores actuales.

La autorización para el tratamiento de datos personales y su fecha no se pueden modificar mediante este endpoint.

**Proceso:**

1. El usuario administrativo envía una solicitud `PATCH` con los campos que desea modificar.
2. Laravel comprueba la autenticación y que la cuenta administrativa esté activa.
3. `ActualizarClienteRequest` autoriza la operación y valida los datos recibidos.
4. Laravel identifica al cliente mediante model binding.
5. `ClienteController` ejecuta `ActualizarCliente`.
6. La acción actualiza únicamente los campos recibidos.
7. Se recupera el modelo actualizado.
8. El backend devuelve HTTP `200 OK` con el cliente actualizado mediante `ClienteResource`.

### Cambiar estado

**Endpoint:** `PATCH /api/clientes/{cliente}/estado`

**Nombre de ruta:** `cliente.estado`

Recibe el campo booleano `activo`:

- `true`: habilita al cliente.
- `false`: deshabilita al cliente.

Esta operación modifica exclusivamente el estado del cliente.

**Proceso:**

1. El usuario administrativo envía una solicitud `PATCH` con el nuevo estado.
2. Laravel comprueba la autenticación y que la cuenta administrativa esté activa.
3. `CambiarEstadoClienteRequest` autoriza la operación y valida el campo `activo`.
4. Laravel identifica al cliente mediante model binding.
5. `ClienteController` ejecuta `CambiarEstadoCliente`.
6. La acción actualiza exclusivamente el estado.
7. Se recupera el modelo actualizado.
8. El backend devuelve HTTP `200 OK` con el cliente y su estado actualizado.

### Conservación de información e historial

La actualización de información no modifica la autorización para el tratamiento de datos personales ni su fecha.

La desactivación de un cliente tampoco elimina sus datos ni sus membresías adquiridas.

Cuando un cliente se deshabilita, sus registros históricos continúan asociados a él y pueden consultarse mediante el endpoint de membresías.

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta administrativa está desactivada o no tiene autorización. |
| `404 Not Found` | El cliente solicitado no existe. |
| `422 Unprocessable Entity` | Los datos enviados incumplen las reglas de validación. |

## 8. Reglas de negocio

### Registro de clientes

- El documento de identidad debe ser único.
- Los nombres, apellidos, documento y teléfono son obligatorios durante el registro.
- La autorización para el tratamiento de datos personales es obligatoria.
- El estado inicial del cliente se establece automáticamente como activo.
- La fecha de autorización se genera en el backend.
- El registro de la primera membresía es opcional.

### Registro de la primera membresía

- La membresía se registra únicamente cuando `registrar_membresia` tiene valor `true`.
- Se reutilizan las reglas de validación del módulo de membresías adquiridas.
- Si los datos de la membresía son inválidos, el cliente permanece registrado.
- Si ocurre una excepción durante el registro de la membresía, el cliente permanece registrado.
- El identificador del cliente creado se incorpora automáticamente a los datos de la membresía.

### Consulta de clientes

- La búsqueda se realiza por nombres, apellidos, documento y teléfono.
- Los filtros de estado del cliente y estado de membresía pueden combinarse.
- El estado de membresía se determina utilizando exclusivamente la última adquisición.
- Los resultados se ordenan alfabéticamente por nombres y apellidos.
- La paginación contiene cinco registros por página.

### Consulta de membresías

- Se consulta la última adquisición para determinar si existe una membresía vigente.
- La membresía vigente se presenta separada del historial.
- Una adquisición presentada como vigente no se repite en el historial.
- El historial se ordena desde la adquisición más reciente.
- Cada adquisición conserva la referencia del usuario administrativo que la registró.
- La consulta está disponible incluso cuando el cliente se encuentra deshabilitado.
- El historial se pagina de cinco en cinco registros.

### Actualización y estado

- La actualización permite modificar parcialmente los datos personales y de contacto.
- El documento debe continuar siendo único.
- La autorización para el tratamiento de datos personales y su fecha no son editables.
- El estado puede modificarse durante la actualización general o mediante el endpoint independiente.
- El endpoint de cambio de estado modifica exclusivamente el atributo `activo`.
- Deshabilitar un cliente no elimina sus registros históricos.
- Un cliente deshabilitado puede habilitarse nuevamente.

## 9. Rutas API

Las rutas relacionadas con el módulo de clientes se encuentran en:

`routes/api.php`

| Método | Endpoint | Nombre | Operación |
|---|---|---|---|
| POST | `/api/clientes` | `cliente.store` | Registrar un cliente y, opcionalmente, su primera membresía. |
| GET | `/api/clientes` | `cliente.index` | Consultar clientes mediante búsqueda, filtros y paginación. |
| GET | `/api/clientes/{cliente}/membresias` | `cliente.membresias.index` | Consultar la membresía vigente y el historial de adquisiciones de un cliente. |
| PATCH | `/api/clientes/{cliente}` | `cliente.update` | Actualizar parcialmente la información del cliente y, opcionalmente, su estado. |
| PATCH | `/api/clientes/{cliente}/estado` | `cliente.estado` | Cambiar exclusivamente el estado del cliente. |

Todas las rutas están protegidas mediante `auth:sanctum` y `usuario.activo`.

La autorización por rol se realiza mediante los respectivos Form Requests, que permiten el acceso a usuarios con rol `dueno` o `empleado`.

## 10. Pruebas automatizadas

Las pruebas del módulo se implementan mediante PHPUnit y verifican los escenarios de registro, consulta, actualización, gestión del estado y consulta de membresías.

### Pruebas de registro de clientes

Archivo: `tests/Feature/Cliente/RegistrarClienteTest.php`

Se implementaron 23 pruebas para verificar el comportamiento del registro de clientes y su integración con el registro opcional de membresías adquiridas.

**Escenarios comprobados:**

1. Un dueño puede registrar un cliente.
2. Un empleado puede registrar un cliente.
3. Un usuario no autenticado no puede registrar un cliente.
4. Un usuario inactivo no puede registrar un cliente.
5. No se puede registrar un cliente sin los campos obligatorios.
6. No se puede registrar un cliente con campos que superan la longitud máxima.
7. No se puede registrar un cliente con tipos de datos incorrectos.
8. No se puede registrar un cliente con un documento ya existente.
9. No se puede registrar un cliente sin autorizar el tratamiento de datos personales.
10. No se puede registrar un cliente con un valor inválido en el indicador de registro de membresía.
11. Se puede registrar un cliente con su primera membresía en una sola solicitud.
12. Se registra el cliente aunque los datos de la membresía sean inválidos.
13. Se puede registrar un cliente sin registrar una membresía.
14. Se registra el cliente aunque el tipo de membresía no exista.
15. Se registra el cliente aunque el tipo de membresía se encuentre inactivo.
16. Se registra el cliente aunque la fecha de inicio de la membresía sea futura.
17. Se registra el cliente aunque la fecha de inicio de la membresía tenga un formato inválido.
18. Se registra el cliente aunque el valor pagado de la membresía sea cero.
19. Se registra el cliente aunque el identificador del tipo de membresía no sea entero.
20. Se registra el cliente aunque el valor pagado de la membresía sea negativo.
21. Se registra el cliente aunque el valor pagado de la membresía no sea numérico.
22. Se registra el cliente aunque el método de pago de la membresía no sea válido.
23. Se registra el cliente aunque los datos de la membresía no sean un arreglo.

### Pruebas de consulta de clientes

Archivo: `tests/Feature/Cliente/ConsultarClientesTest.php`

Se implementaron 30 pruebas para verificar los permisos, la búsqueda, los filtros, la clasificación de membresías, la paginación y las combinaciones de parámetros de consulta.

**Escenarios comprobados:**

- Consulta por usuarios con rol `dueno` y `empleado`.
- Rechazo de usuarios no autenticados e inactivos.
- Búsqueda por nombres, apellidos, documento y teléfono.
- Coincidencias parciales.
- Consulta de clientes activos e inactivos.
- Filtrado por membresías activas, por vencer, vencidas y clientes sin membresías.
- Clasificación según la fecha de vencimiento.
- Consulta del estado de la última membresía adquirida.
- Paginación de cinco registros por página.
- Conservación de filtros al cambiar de página.
- Validación de búsqueda, estados y paginación.
- Combinación de filtros.
- Consulta sin resultados y sin clientes registrados.

### Pruebas de consulta de membresías de clientes

Archivo: `tests/Feature/MembresiaAdquirida/ConsultarMembresiasClienteTest.php`

El archivo contiene actualmente 15 métodos de prueba. Se verifican los permisos, la consulta de la membresía vigente, el historial de adquisiciones, la clasificación de estados, la información del usuario responsable y la paginación.

**Escenarios comprobados:**

1. Un dueño puede consultar las membresías de un cliente.
2. Un empleado puede consultar las membresías de un cliente.
3. Un usuario no autenticado no puede consultar membresías.
4. Un usuario inactivo no puede consultar membresías.
5. No se pueden consultar membresías de un cliente inexistente.
6. Se pueden consultar las membresías de un cliente inactivo.
7. Un cliente sin membresías adquiridas recibe un historial vacío.
8. La membresía vigente se muestra separada del historial.
9. Se calcula correctamente el estado de las membresías.
10. Se conserva la información del usuario que registró la adquisición.
11. Si la membresía más reciente está vencida, se conserva el historial.
12. El historial se ordena desde la adquisición más reciente.
13. El historial se pagina de cinco en cinco registros.
14. No se puede consultar una página menor que uno.
15. No se puede consultar una página que no sea entera.

### Pruebas de actualización de clientes

Archivo: `tests/Feature/Cliente/ActualizarClienteTest.php`

Se implementaron 16 pruebas para verificar la actualización parcial de información, la validación de los campos editables, la autorización y la conservación de los registros históricos.

**Escenarios comprobados:**

1. Un dueño puede actualizar un cliente.
2. Un empleado puede actualizar un cliente.
3. Un usuario no autenticado no puede actualizar un cliente.
4. Un usuario inactivo no puede actualizar un cliente.
5. Se pueden actualizar todos los campos simultáneamente.
6. Se pueden actualizar individualmente los campos del cliente.
7. Se permite actualizar con una solicitud vacía.
8. No se permite actualizar con campos obligatorios vacíos.
9. No se permite actualizar con valores que superen las longitudes máximas.
10. No se permite actualizar con valores que no sean cadenas.
11. No se permite utilizar el documento de otro cliente.
12. Se permite conservar el documento actual del cliente.
13. No se permite actualizar con un estado inválido.
14. No se puede actualizar un cliente inexistente.
15. No se permite modificar los datos de autorización de tratamiento.
16. Actualizar un cliente no modifica su historial de membresías.

### Pruebas de cambio de estado de clientes

Archivo: `tests/Feature/Cliente/CambiarEstadoClienteTest.php`

Se implementaron 10 pruebas para verificar la habilitación y deshabilitación de clientes, la autorización de la operación y la conservación de la información asociada.

**Escenarios comprobados:**

1. Un dueño puede deshabilitar un cliente.
2. Un empleado puede deshabilitar un cliente.
3. Un dueño puede habilitar nuevamente un cliente.
4. Un usuario no autenticado no puede cambiar el estado de un cliente.
5. Un usuario inactivo no puede cambiar el estado de un cliente.
6. No se permite cambiar el estado sin enviar el campo `activo`.
7. No se permite cambiar el estado con valores inválidos.
8. No se puede cambiar el estado de un cliente inexistente.
9. Cambiar el estado no modifica los demás datos del cliente.
10. Cambiar el estado no modifica el historial de membresías.

### Ejecución de las pruebas

Para ejecutar las pruebas de registro:

```bash
herd php artisan test --filter=RegistrarClienteTest
```

Para ejecutar las pruebas de consulta:

```bash
herd php artisan test --filter=ConsultarClientesTest
```

Para ejecutar las pruebas de consulta de membresías:

```bash
herd php artisan test --filter=ConsultarMembresiasClienteTest
```

Para ejecutar las pruebas de actualización:

```bash
herd php artisan test --filter=ActualizarClienteTest
```

Para ejecutar las pruebas de cambio de estado:

```bash
herd php artisan test --filter=CambiarEstadoClienteTest
```

Para ejecutar todas las pruebas del módulo de clientes:

```bash
herd php artisan test tests/Feature/Cliente
```

Para ejecutar las pruebas de consulta de membresías:

```bash
herd php artisan test tests/Feature/MembresiaAdquirida/ConsultarMembresiasClienteTest.php
```

Para ejecutar toda la suite del backend:

```bash
herd php artisan test
```

### Resultado de las pruebas

**Registro de clientes:**

```text
Tests: 23 passed (184 assertions)
```

**Consulta de clientes:**

```text
Tests: 30 passed (141 assertions)
```

**Actualización de clientes:**

```text
Tests: 16 passed (74 assertions)
```

**Cambio de estado de clientes:**

```text
Tests: 10 passed (31 assertions)
```

**Consulta de membresías de clientes:**

```text
Tests: 15 passed (65 assertions)
```

**Resultado consolidado de las funcionalidades documentadas del módulo de clientes:**

```text
Tests: 94 passed (495 assertions)
```

## 11. Estado del módulo

El módulo de gestión de clientes contempla las funcionalidades de registro (RF7), consulta (RF8), actualización y gestión del estado (RF9), y consulta de información de membresías (RF10).

El registro permite crear clientes con sus datos personales y de contacto, exigir la autorización para el tratamiento de datos personales y establecer automáticamente su estado inicial activo.

También permite registrar opcionalmente la primera membresía del cliente durante la misma solicitud, reutilizando las reglas de validación y la lógica de negocio del módulo de membresías adquiridas.

La consulta permite obtener los clientes registrados mediante búsquedas parciales y filtros por estado del cliente y estado de la última membresía adquirida.

La consulta de membresías permite obtener la membresía vigente de un cliente, cuando existe, y consultar su historial completo de adquisiciones. El historial se presenta de forma independiente a la membresía vigente, se ordena desde la adquisición más reciente y se pagina de cinco en cinco registros.

Cada adquisición incluye la información del usuario administrativo responsable de su registro.

La consulta del historial está disponible incluso para clientes deshabilitados y conserva la información de los usuarios responsables aunque sus cuentas administrativas se encuentren inactivas.

La actualización permite modificar parcialmente los datos personales y de contacto, validar la unicidad del documento y gestionar el estado del cliente.

Los clientes deshabilitados conservan su información y el historial de membresías adquiridas, y pueden habilitarse nuevamente cuando corresponda.

Los requerimientos RF7, RF8, RF9 y RF10 cuentan con pruebas automatizadas que verifican sus reglas de negocio, validaciones, permisos y respuestas de la API.

## 12. Consumo de la API

Esta sección describe cómo consumir los endpoints del módulo de gestión de clientes. Incluye las solicitudes HTTP, los parámetros, las estructuras de los cuerpos de petición y ejemplos de respuestas.

### Configuración general

**Base URL:**

```text
http://gymflow.test
```

**Headers comunes:**

| Header | Valor |
|---|---|
| `Accept` | `application/json` |
| `Content-Type` | `application/json` |
| `Origin` | `http://gymflow.test:8080` |
| `Referer` | `http://gymflow.test:8080/` |

Las solicitudes requieren una sesión autenticada mediante Laravel Sanctum y una cuenta administrativa activa. Las operaciones del módulo están disponibles para los roles `dueno` y `empleado`.

En las solicitudes que modifican información se debe enviar el encabezado `X-XSRF-TOKEN`, obtenido a partir de la cookie `XSRF-TOKEN`.

### 1. Registrar cliente

**RF7 — Registrar cliente**

| Propiedad | Valor |
|---|---|
| Método | `POST` |
| Endpoint | `/api/clientes` |
| Autorización | Usuario autenticado con rol `dueno` o `empleado` |
| Content-Type | `application/json` |
| Respuesta exitosa | `201 Created` |

**Ejemplo de solicitud:**

```http
POST /api/clientes
```

**Body de ejemplo — Registrar únicamente el cliente:**

```json
{
    "nombres": "Carlos",
    "apellidos": "Gomez",
    "documento": "1234567890",
    "telefono": "3001234567",
    "autorizacion_tratamiento": true
}
```

**Campos de la solicitud:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `nombres` | String | Sí | Nombres del cliente, máximo 100 caracteres. |
| `apellidos` | String | Sí | Apellidos del cliente, máximo 100 caracteres. |
| `documento` | String | Sí | Documento de identidad, máximo 30 caracteres y único. |
| `telefono` | String | Sí | Número de teléfono, máximo 20 caracteres. |
| `autorizacion_tratamiento` | Boolean | Sí | Aceptación del tratamiento de datos personales. |
| `registrar_membresia` | Boolean | No | Indica si se intenta registrar la primera membresía durante la creación. |

El estado inicial del cliente se establece automáticamente como activo y `fecha_autorizacion` se genera en el backend. Ninguno de estos valores debe enviarse desde el frontend.

**Registro opcional de la primera membresía:**

Cuando se desea registrar una membresía durante la creación del cliente, se envía `registrar_membresia` con valor `true` y se agrega el objeto `membresia`:

```json
{
    "nombres": "Carlos",
    "apellidos": "Gomez",
    "documento": "1234567890",
    "telefono": "3001234567",
    "autorizacion_tratamiento": true,
    "registrar_membresia": true,
    "membresia": {
        "id_tipo_membresia": 1,
        "fecha_inicio": "2026-12-01",
        "valor_pagado": 80000,
        "metodo_pago": "efectivo"
    }
}
```

**Campos del objeto `membresia`:**

| Campo | Tipo | Obligatorio cuando se registra la membresía | Descripción |
|---|---|---|---|
| `id_tipo_membresia` | Integer | Sí | Identificador de un tipo de membresía existente y activo. |
| `fecha_inicio` | Date | Sí | Fecha de inicio en formato `Y-m-d`; no puede ser futura. |
| `valor_pagado` | Numeric | Sí | Valor pagado, debe ser mayor que cero. |
| `metodo_pago` | String | Sí | `efectivo`, `nequi`, `bancolombia` u `otro`. |

El identificador del cliente no se envía dentro de `membresia`, porque el backend utiliza el cliente que acaba de registrar. La fecha de vencimiento tampoco se envía: se calcula en el backend.

**Respuesta exitosa — HTTP 201:**

Cuando únicamente se registra el cliente:

```json
{
    "mensaje": "Cliente registrado correctamente.",
    "cliente": {
        "id_cliente": 1,
        "nombres": "Carlos",
        "apellidos": "Gomez",
        "documento": "1234567890",
        "telefono": "3001234567",
        "activo": true,
        "autorizacion_tratamiento": true,
        "fecha_autorizacion": "2026-12-01 10:00:00"
    }
}
```

Cuando también se registra la membresía, la respuesta incluye `membresia_adquirida` con la información de la adquisición.

Si el cliente se registra correctamente, pero la membresía no puede registrarse, el cliente permanece almacenado. La respuesta informa `membresia_registrada: false` y los errores correspondientes cuando se trata de errores de validación. Por tanto, el registro del cliente y el de la membresía no deben interpretarse como una única transacción.

### 2. Obtener clientes

**RF8 — Consultar clientes**

| Propiedad | Valor |
|---|---|
| Método | `GET` |
| Endpoint | `/api/clientes` |
| Autorización | Usuario autenticado con rol `dueno` o `empleado` |
| Respuesta exitosa | `200 OK` |

**Ejemplo de solicitud:**

```http
GET /api/clientes
```

**Parámetros de consulta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `buscar` | String | No | Búsqueda parcial por nombres, apellidos, documento o teléfono. |
| `activo` | Boolean | No | Filtra clientes activos (`true`) o inactivos (`false`). |
| `estado_membresia` | String | No | Filtra por `activa`, `por_vencer`, `vencida` o `sin_membresia`. |
| `page` | Integer | No | Número de página; por defecto, la primera. |

Los parámetros se pueden combinar. Por ejemplo:

```http
GET /api/clientes?buscar=carlos&activo=true&estado_membresia=activa&page=1
```

La consulta devuelve cinco registros por página, ordenados por nombres y apellidos. El estado de membresía corresponde a la última adquisición del cliente.

**Respuesta exitosa — HTTP 200:**

La respuesta contiene una colección paginada de clientes. Cada elemento de `data` incluye los atributos del cliente y, cuando corresponde, `membresia` y `estado_membresia`:

```json
{
    "data": [
        {
            "id_cliente": 1,
            "nombres": "Carlos",
            "apellidos": "Gomez",
            "documento": "1234567890",
            "telefono": "3001234567",
            "activo": true,
            "autorizacion_tratamiento": true,
            "fecha_autorizacion": "2026-12-01 10:00:00",
            "membresia": null,
            "estado_membresia": "sin_membresia"
        }
    ],
    "links": {
        "first": "http://gymflow.test/api/clientes?page=1",
        "last": "http://gymflow.test/api/clientes?page=1",
        "prev": null,
        "next": null
    },
    "meta": {
        "current_page": 1,
        "per_page": 5,
        "total": 1
    }
}
```

Los datos de paginación son ilustrativos. La respuesta real incluye los enlaces y metadatos generados por Laravel.

### 3. Consultar membresías de un cliente

**RF10 — Consultar membresía vigente e historial de adquisiciones**

| Propiedad | Valor |
|---|---|
| Método | `GET` |
| Endpoint | `/api/clientes/{cliente}/membresias` |
| Autorización | Usuario autenticado con rol `dueno` o `empleado` |
| Respuesta exitosa | `200 OK` |

El parámetro `{cliente}` corresponde al identificador del cliente cuyas membresías se desean consultar.

**Ejemplo de solicitud:**

```http
GET /api/clientes/1/membresias
```

**Parámetros de consulta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `page` | Integer | No | Página del historial que se desea consultar; por defecto, la primera. |

Para consultar otra página del historial:

```http
GET /api/clientes/1/membresias?page=2
```

**Respuesta exitosa — HTTP 200:**

```json
{
    "mensaje": "Información de membresías consultada correctamente.",
    "membresia_vigente": {
        "id_membresia_adquirida": 3,
        "id_cliente": 1,
        "id_tipo_membresia": 1,
        "id_usuario_registro": 1,
        "nombre_tipo_snapshot": "Mensual",
        "duracion_dias_snapshot": 30,
        "fecha_inicio": "2026-12-01",
        "fecha_vencimiento": "2026-12-30 23:59:59",
        "valor_pagado": "80000.00",
        "metodo_pago": "efectivo",
        "estado": "activa",
        "usuario_registro": {
            "id_usuario": 1,
            "usuario": "admin"
        }
    },
    "historial": {
        "data": [],
        "links": {},
        "meta": {}
    }
}
```

Los datos de ejemplo son ilustrativos. La respuesta real conserva los enlaces y metadatos de paginación dentro de `historial`.

`membresia_vigente` devuelve `null` cuando la última adquisición no está vigente. El historial presenta las demás adquisiciones, ordenadas desde la más reciente y paginadas de cinco en cinco registros. La membresía vigente, cuando existe, no se repite dentro del historial.

La consulta también está permitida para clientes deshabilitados.

### 4. Actualizar información del cliente

**RF9 — Actualizar cliente**

| Propiedad | Valor |
|---|---|
| Método | `PATCH` |
| Endpoint | `/api/clientes/{cliente}` |
| Autorización | Usuario autenticado con rol `dueno` o `empleado` |
| Content-Type | `application/json` |
| Respuesta exitosa | `200 OK` |

**Ejemplo de solicitud:**

```http
PATCH /api/clientes/1
```

**Body de ejemplo:**

```json
{
    "telefono": "3119876543",
    "documento": "1234567890"
}
```

**Campos disponibles:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `nombres` | String | No | Nuevos nombres, máximo 100 caracteres. |
| `apellidos` | String | No | Nuevos apellidos, máximo 100 caracteres. |
| `documento` | String | No | Nuevo documento, máximo 30 caracteres y único, exceptuando el cliente actualizado. |
| `telefono` | String | No | Nuevo teléfono, máximo 20 caracteres. |
| `activo` | Boolean | No | Nuevo estado del cliente. |

Todos los campos son opcionales. Se deben enviar únicamente los atributos que se desean modificar. Si se envía un campo, no puede estar vacío y debe cumplir sus reglas de validación.

La autorización para el tratamiento de datos personales y su fecha no se pueden modificar mediante esta solicitud.

**Respuesta exitosa — HTTP 200:**

La respuesta contiene un mensaje de confirmación y el cliente actualizado mediante `ClienteResource`:

```json
{
    "mensaje": "Cliente actualizado correctamente.",
    "cliente": {
        "id_cliente": 1,
        "nombres": "Carlos",
        "apellidos": "Gomez",
        "documento": "1234567890",
        "telefono": "3119876543",
        "activo": true,
        "autorizacion_tratamiento": true,
        "fecha_autorizacion": "2026-12-01 10:00:00"
    }
}
```

Los valores son ilustrativos.

### 5. Cambiar estado del cliente

**RF9 — Habilitar o deshabilitar cliente**

| Propiedad | Valor |
|---|---|
| Método | `PATCH` |
| Endpoint | `/api/clientes/{cliente}/estado` |
| Autorización | Usuario autenticado con rol `dueno` o `empleado` |
| Content-Type | `application/json` |
| Respuesta exitosa | `200 OK` |

**Ejemplo de solicitud:**

```http
PATCH /api/clientes/1/estado
```

**Body de ejemplo — Deshabilitar:**

```json
{
    "activo": false
}
```

**Body de ejemplo — Habilitar:**

```json
{
    "activo": true
}
```

**Campos de la solicitud:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `activo` | Boolean | Sí | `true` para habilitar o `false` para deshabilitar el cliente. |

La operación modifica exclusivamente el estado del cliente y conserva sus datos personales y el historial de membresías adquiridas.

**Respuesta exitosa — HTTP 200:**

La respuesta contiene un mensaje de confirmación y el cliente actualizado mediante `ClienteResource`.

### Códigos HTTP y errores frecuentes

| Código HTTP | Descripción |
|---|---|
| `200 OK` | Solicitud procesada correctamente. |
| `201 Created` | Cliente registrado correctamente. |
| `401 Unauthorized` | No existe una sesión autenticada válida. |
| `403 Forbidden` | La cuenta administrativa está desactivada o el usuario no tiene autorización. |
| `404 Not Found` | No se encontró el cliente solicitado. |
| `419` | La solicitud no superó la validación CSRF o la sesión ha expirado. |
| `422 Unprocessable Entity` | Los datos enviados no cumplen las reglas de validación. |

Las respuestas de validación incluyen los errores asociados a los campos que no superaron las reglas correspondientes.