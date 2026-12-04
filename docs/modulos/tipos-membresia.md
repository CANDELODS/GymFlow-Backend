# Módulo de gestión de tipos de membresía -- GymFlow

## 1. Objetivo y alcance

El módulo de gestión de tipos de membresía permite administrar las modalidades de membresía que ofrece el gimnasio.

Contempla el registro de nuevos tipos de membresía, definiendo su nombre, duración en días y precio. Cada tipo registrado queda habilitado inicialmente para que pueda utilizarse en el registro de membresías adquiridas por los clientes.

También permite consultar los tipos registrados, buscar por coincidencias parciales del nombre y filtrar los resultados según su estado. La consulta está disponible para usuarios administrativos con rol `dueno` o `empleado` y presenta los resultados en páginas de cinco registros, ordenados alfabéticamente por nombre.

Adicionalmente, permite consultar individualmente un tipo de membresía mediante su identificador.

El módulo también permite actualizar de forma parcial o simultánea el nombre, la duración, el precio y el estado de un tipo de membresía. El estado puede modificarse mediante una operación específica de activación o desactivación.

La desactivación de un tipo de membresía no implica su eliminación. Si existen membresías adquiridas asociadas, estas conservan su información histórica y permanecen intactas. Un tipo desactivado deja de estar disponible para nuevas adquisiciones, pero no afecta los registros creados anteriormente.

Las operaciones del módulo están disponibles para usuarios administrativos con rol Dueño o Empleado.

### Funcionalidades implementadas

- Registro de nuevos tipos de membresía.
- Definición del nombre, duración y precio.
- Validación de unicidad del nombre.
- Validación de la duración y el precio.
- Asignación automática del estado inicial habilitado.
- Consulta de tipos de membresía con búsqueda por nombre y filtros por estado.
- Consulta individual mediante el identificador del registro.
- Ordenamiento alfabético y paginación de cinco registros por página.
- Conservación de los filtros al navegar entre páginas.
- Actualización parcial de los atributos de un tipo de membresía.
- Actualización simultánea de nombre, duración, precio y estado.
- Activación y desactivación mediante una operación específica.
- Conservación de los atributos no modificados durante las actualizaciones.
- Conservación de las membresías adquiridas asociadas al desactivar un tipo.
- Protección de las operaciones concurrentes de registro de membresías adquiridas y desactivación de tipos mediante transacciones y bloqueos de registros.

## 2. Tecnologías utilizadas

| Tecnología | Responsabilidad |
|---|---|
| Laravel 13 | Backend y gestión de solicitudes. |
| Laravel Sanctum | Autenticación de solicitudes API. |
| MySQL 8 | Almacenamiento de tipos de membresía. |
| PHPUnit | Pruebas automatizadas. |

## 3. Componentes y responsabilidades

### TipoMembresia

Archivo: `app/Models/TipoMembresia.php`

Representa el modelo asociado a la tabla `tipo_membresia`.

Configuraciones principales:

- Tabla personalizada: `tipo_membresia`.
- Clave primaria: `id_tipo_membresia`.
- Atributos asignables mediante asignación masiva: `nombre`, `duracion_dias`, `precio` y `activo`.
- Conversión de `duracion_dias` a entero.
- Conversión de `precio` a decimal con dos posiciones.
- Conversión de `activo` a booleano.

También define la relación `membresiasAdquiridas()`, que permite consultar las adquisiciones asociadas al tipo de membresía.

### RegistrarTipoMembresiaRequest

Archivo: `app/Http/Requests/TipoMembresia/RegistrarTipoMembresiaRequest.php`

Valida y autoriza las solicitudes de registro de tipos de membresía.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `nombre` | Obligatorio, texto, máximo 100 caracteres y único en `tipo_membresia`. |
| `duracion_dias` | Obligatoria, entero y mayor que cero. |
| `precio` | Obligatorio, numérico, mayor que cero y con máximo dos decimales. |

También proporciona mensajes de validación personalizados en español.

La validación de unicidad respeta la configuración de comparación de nombres de la base de datos.

### RegistrarTipoMembresia

Archivo: `app/Actions/TipoMembresia/RegistrarTipoMembresia.php`

Centraliza la operación de registro de tipos de membresía.

Responsabilidades:

1. Recibir los datos previamente validados.
2. Crear el tipo de membresía mediante Eloquent.
3. Recuperar los valores almacenados mediante `refresh()`.
4. Devolver la instancia del tipo de membresía registrado.

La recuperación mediante `refresh()` permite obtener los valores asignados automáticamente por la base de datos, como el estado inicial habilitado.

### ConsultarTiposMembresiaRequest

Archivo: `app/Http/Requests/TipoMembresia/ConsultarTiposMembresiaRequest.php`

Valida y autoriza las solicitudes de consulta de tipos de membresía.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Parámetros validados:**

| Parámetro | Reglas |
|---|---|
| `nombre` | Opcional, texto y máximo 100 caracteres. Se utiliza para buscar coincidencias parciales. |
| `activo` | Opcional y de tipo booleano. Permite filtrar los tipos habilitados o deshabilitados. |
| `page` | Opcional, entero y mínimo 1. |

También proporciona mensajes de validación personalizados en español.

### ConsultarTiposMembresia

Archivo: `app/Actions/TipoMembresia/ConsultarTiposMembresia.php`

Centraliza la consulta de tipos de membresía.

Responsabilidades:

1. Construir la consulta sobre el modelo `TipoMembresia`.
2. Aplicar el filtro por nombre cuando se proporciona, utilizando coincidencias parciales mediante `LIKE`.
3. Aplicar el filtro por estado cuando se proporciona.
4. Ordenar los resultados alfabéticamente por nombre.
5. Paginar los resultados en grupos de cinco registros.
6. Conservar los parámetros de búsqueda y filtrado mediante `withQueryString()`.

El filtro por estado utiliza `array_key_exists()` para permitir las consultas con valores falsy, como `false` o `0`.

### ActualizarTipoMembresiaRequest

Archivo: `app/Http/Requests/TipoMembresia/ActualizarTipoMembresiaRequest.php`

Valida y autoriza las solicitudes de actualización de tipos de membresía.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `nombre` | Opcional; cuando se envía, es obligatorio, texto, máximo 100 caracteres y único, permitiendo conservar el nombre del propio registro. |
| `duracion_dias` | Opcional; cuando se envía, es obligatoria, entera y mayor que cero. |
| `precio` | Opcional; cuando se envía, es obligatorio, numérico, mayor que cero y con máximo dos decimales. |
| `activo` | Opcional; cuando se envía, es obligatorio y debe ser un valor booleano. |

El uso de `sometimes` permite realizar actualizaciones parciales. Los atributos omitidos conservan sus valores actuales.

También es posible actualizar varios atributos, incluido el estado, en una sola solicitud.

### ActualizarTipoMembresia

Archivo: `app/Actions/TipoMembresia/ActualizarTipoMembresia.php`

Centraliza la actualización de los atributos de un tipo de membresía.

Responsabilidades:

1. Recibir el modelo y los datos previamente validados.
2. Actualizar únicamente los atributos recibidos mediante Eloquent.
3. Recuperar los valores actualizados mediante `refresh()`.
4. Devolver la instancia actualizada del tipo de membresía.

### CambiarEstadoTipoMembresiaRequest

Archivo: `app/Http/Requests/TipoMembresia/CambiarEstadoTipoMembresiaRequest.php`

Valida y autoriza las solicitudes específicas de activación o desactivación.

Permite la operación a usuarios autenticados con rol `dueno` o `empleado`.

El campo `activo` es obligatorio y debe contener un valor booleano válido.

También proporciona mensajes de validación personalizados en español.

### CambiarEstadoTipoMembresia

Archivo: `app/Actions/TipoMembresia/CambiarEstadoTipoMembresia.php`

Centraliza la activación y desactivación de tipos de membresía.

La operación se ejecuta dentro de una transacción y vuelve a consultar el registro utilizando `lockForUpdate()` antes de modificar su estado.

Este bloqueo permite coordinar la desactivación con el registro de membresías adquiridas, ya que ambas operaciones bloquean el mismo registro de tipo de membresía.

De esta manera, se evita que una adquisición y una desactivación trabajen simultáneamente sobre estados contradictorios.

La desactivación modifica únicamente el atributo `activo`. No elimina el tipo de membresía ni modifica las adquisiciones históricas asociadas.

### TipoMembresiaController

Archivo: `app/Http/Controllers/TipoMembresiaController.php`

Coordina las solicitudes HTTP relacionadas con la gestión de tipos de membresía.

Implementa los métodos:

- `index()`: consulta los tipos de membresía mediante filtros y paginación.
- `store()`: registra nuevos tipos de membresía.
- `show()`: consulta un tipo de membresía específico.
- `update()`: actualiza sus atributos.
- `cambiarEstado()`: activa o desactiva un tipo de membresía.

Sus responsabilidades son recibir las solicitudes mediante los Form Requests correspondientes, ejecutar las acciones de negocio y devolver las respuestas mediante `TipoMembresiaResource`.

La consulta individual utiliza `TipoMembresia::findOrFail($id)`, por lo que Laravel devuelve HTTP `404 Not Found` cuando el registro no existe.

### TipoMembresiaResource

Archivo: `app/Http/Resources/TipoMembresiaResource.php`

Transforma el modelo `TipoMembresia` en una respuesta JSON controlada.

Atributos expuestos:

- `id_tipo_membresia`
- `nombre`
- `duracion_dias`
- `precio`
- `activo`

## 4. Flujos de operación

### Registro de tipos de membresía

El registro se realiza mediante una solicitud HTTP `POST`.

**Endpoint:** `POST /api/tipos-membresia`

**Nombre de ruta:** `tipos-membresia.store`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.

La autorización por rol se realiza mediante `RegistrarTipoMembresiaRequest`, que permite el acceso a usuarios con rol `dueno` o `empleado`.

**Proceso de registro:**

1. El usuario administrativo envía una solicitud `POST /api/tipos-membresia`.
2. Laravel comprueba la autenticación mediante `auth:sanctum`.
3. El middleware `VerificarUsuarioActivo` comprueba que la cuenta continúe activa.
4. `RegistrarTipoMembresiaRequest` autoriza la operación y valida los datos recibidos.
5. `TipoMembresiaController` obtiene los datos validados.
6. El controlador ejecuta la acción `RegistrarTipoMembresia`.
7. La acción crea el registro mediante Eloquent y recupera los valores almacenados.
8. `TipoMembresiaResource` transforma el modelo registrado.
9. El backend devuelve HTTP `201 Created` con un mensaje de confirmación y los datos del tipo de membresía.

**Respuesta exitosa:**

```json
{
    "mensaje": "Tipo de membresía registrado correctamente.",
    "tipo_membresia": {
        "id_tipo_membresia": 1,
        "nombre": "Mensual",
        "duracion_dias": 30,
        "precio": "80000.00",
        "activo": true
    }
}
```

Los valores son ilustrativos.

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene autorización. |
| `422 Unprocessable Entity` | Los datos enviados incumplen las reglas de validación. |

### Consulta general de tipos de membresía

La consulta se realiza mediante una solicitud HTTP `GET`.

**Endpoint:** `GET /api/tipos-membresia`

**Nombre de ruta:** `tipos-membresia.index`

**Parámetros opcionales:**

| Parámetro | Descripción | Valores |
|---|---|---|
| `nombre` | Busca tipos cuyo nombre contenga el texto indicado. | Texto de hasta 100 caracteres. |
| `activo` | Filtra por estado. | `1` para activos, `0` para inactivos. |
| `page` | Indica la página que se desea consultar. | Entero mayor o igual a 1. |

Los parámetros pueden combinarse. Por ejemplo:

- `GET /api/tipos-membresia?nombre=mens`
- `GET /api/tipos-membresia?activo=1`
- `GET /api/tipos-membresia?nombre=mens&activo=0`
- `GET /api/tipos-membresia?nombre=mens&activo=0&page=2`

La respuesta utiliza la estructura de colección de Laravel Resource, con los resultados dentro de `data` y la información de paginación en `links` y `meta`.

Si no existen registros o no se encuentran coincidencias, `data` contiene una colección vacía.

**Proceso de consulta:**

1. El usuario administrativo solicita la consulta de tipos de membresía.
2. El frontend envía una solicitud `GET /api/tipos-membresia`, incluyendo los filtros opcionales.
3. Laravel comprueba la autenticación y el estado activo de la cuenta.
4. `ConsultarTiposMembresiaRequest` autoriza la operación y valida los parámetros recibidos.
5. `TipoMembresiaController` obtiene los filtros validados.
6. El controlador ejecuta la acción `ConsultarTiposMembresia`.
7. La acción aplica los filtros, ordena los resultados por nombre y pagina los registros de cinco en cinco.
8. `TipoMembresiaResource` transforma los resultados.
9. El backend devuelve HTTP `200 OK` con la colección y los metadatos de paginación.

### Consulta individual de un tipo de membresía

La consulta individual se realiza mediante una solicitud HTTP `GET`.

**Endpoint:** `GET /api/tipos-membresia/{id}`

**Nombre de ruta:** `tipos-membresia.show`

La operación está protegida mediante `auth:sanctum` y `usuario.activo`. El acceso está disponible para usuarios administrativos con rol `dueno` o `empleado`.

**Proceso de consulta:**

1. El usuario administrativo solicita un tipo de membresía específico.
2. El frontend envía una solicitud `GET /api/tipos-membresia/{id}`.
3. Laravel comprueba la autenticación y el estado activo de la cuenta.
4. `TipoMembresiaController` busca el registro mediante `TipoMembresia::findOrFail($id)`.
5. Si el registro existe, `TipoMembresiaResource` transforma el modelo.
6. El backend devuelve HTTP `200 OK` con los datos del tipo de membresía.

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta del usuario está desactivada. |
| `404 Not Found` | No existe un tipo de membresía con el identificador proporcionado. |

### Actualización de tipos de membresía

La actualización se realiza mediante una solicitud HTTP `PATCH`.

**Endpoint:** `PATCH /api/tipos-membresia/{tipoMembresia}`

**Nombre de ruta:** `tipos-membresia.update`

La operación está protegida por `auth:sanctum` y `usuario.activo`.

`ActualizarTipoMembresiaRequest` autoriza a usuarios con rol `dueno` o `empleado` y valida los atributos enviados.

Se pueden actualizar uno o varios atributos en una misma solicitud.

Ejemplo:

```json
{
    "precio": 60000,
    "activo": false
}
```

Los atributos que no se envían conservan sus valores actuales.

El controlador ejecuta `ActualizarTipoMembresia` y devuelve HTTP `200 OK` con un mensaje de confirmación y el recurso actualizado.

### Cambio de estado de tipos de membresía

La activación o desactivación específica se realiza mediante una solicitud HTTP `PATCH`.

**Endpoint:** `PATCH /api/tipos-membresia/{tipoMembresia}/estado`

**Nombre de ruta:** `tipos-membresia.estado`

La operación está protegida por `auth:sanctum` y `usuario.activo`.

`CambiarEstadoTipoMembresiaRequest` autoriza a usuarios con rol `dueno` o `empleado` y exige el campo booleano `activo`.

Ejemplo de solicitud para desactivar un tipo:

```json
{
    "activo": false
}
```

El controlador ejecuta `CambiarEstadoTipoMembresia`, que realiza el cambio dentro de una transacción y bloquea el registro durante la operación.

La respuesta exitosa utiliza HTTP `200 OK` y devuelve el recurso actualizado.

La desactivación no elimina el registro ni afecta las membresías adquiridas que ya estén asociadas a ese tipo. Estas conservan los datos históricos almacenados al momento de su registro.

## 5. Reglas de validación y negocio

### Autorización por roles

El registro, la consulta, la actualización y el cambio de estado están disponibles para usuarios administrativos con rol `dueno` o `empleado`.

La autorización se comprueba mediante los Form Requests correspondientes.

Todas las rutas del módulo están protegidas mediante autenticación con Sanctum y verificación del estado de la cuenta administrativa.

### Unicidad del nombre

El nombre de cada tipo de membresía debe ser único dentro de la tabla `tipo_membresia`.

La validación se realiza mediante la regla `unique` de Laravel y se complementa con la restricción UNIQUE de la base de datos.

La comparación de nombres respeta la configuración de la collation de la columna, por lo que no se consideran diferentes únicamente por el uso de mayúsculas y minúsculas.

Durante la actualización se excluye el propio registro de la validación de unicidad, permitiendo conservar su nombre actual.

### Duración

La duración debe ser un número entero mayor que cero, expresado en días.

### Precio

El precio debe ser un valor numérico mayor que cero y admitir como máximo dos posiciones decimales.

### Actualización de atributos

La actualización permite modificar de forma parcial `nombre`, `duracion_dias`, `precio` y `activo`.

Cada campo es opcional, pero debe cumplir sus reglas cuando se incluye en la solicitud.

Los atributos omitidos conservan sus valores actuales.

### Cambio de estado

La operación específica de cambio de estado modifica únicamente el atributo `activo`.

Se ejecuta dentro de una transacción y utiliza `lockForUpdate()` para bloquear el registro mientras se realiza la modificación.

### Relación con las membresías adquiridas

Un tipo de membresía puede estar asociado a una o varias membresías adquiridas por los clientes.

Cuando un tipo de membresía se desactiva:

- Su registro permanece en la base de datos.
- Deja de estar disponible para nuevas adquisiciones, ya que el registro de membresías adquiridas exige que el tipo se encuentre activo.
- Las membresías adquiridas anteriormente permanecen intactas.
- Los snapshots almacenados en cada adquisición conservan el nombre y la duración que tenía el tipo al momento del registro.
- La desactivación no modifica las fechas, los valores pagados ni los demás datos históricos de las adquisiciones.

### Control de concurrencia

El registro de una membresía adquirida y la desactivación de su tipo pueden ejecutarse desde procesos independientes.

Ambas operaciones utilizan transacciones y `lockForUpdate()` sobre el mismo registro de `tipo_membresia`.

Esto permite que las operaciones se serialicen y evita que una adquisición se registre utilizando un tipo que ya fue desactivado antes de que el registro obtenga el bloqueo y compruebe su estado.

Si el registro de la adquisición obtiene primero el bloqueo, puede completarse antes de que se desactive el tipo. Si la desactivación obtiene primero el bloqueo, el registro posterior debe rechazarse al comprobar que el tipo ya no está activo.

### Estado inicial

Los tipos de membresía se registran inicialmente habilitados.

El valor predeterminado se establece en la base de datos mediante el atributo booleano `activo`.

### Búsqueda y filtros

La búsqueda por `nombre` permite coincidencias parciales y admite hasta 100 caracteres.

El parámetro `activo` acepta valores booleanos válidos. En las consultas mediante URL se utilizan `1` para los tipos activos y `0` para los inactivos.

Cuando el parámetro no se proporciona, se incluyen ambos estados.

### Paginación

Los resultados se ordenan alfabéticamente por nombre y se presentan en páginas de cinco registros.

El parámetro `page` debe ser un entero mayor o igual a 1.

Los filtros aplicados se conservan en los enlaces de paginación.

## 6. Rutas API

Las rutas relacionadas con la gestión de tipos de membresía se encuentran en:

`routes/api.php`

| Método | Endpoint | Nombre | Operación |
|---|---|---|---|
| POST | `/api/tipos-membresia` | `tipos-membresia.store` | Registrar tipo de membresía. |
| GET | `/api/tipos-membresia` | `tipos-membresia.index` | Consultar tipos de membresía. |
| GET | `/api/tipos-membresia/{id}` | `tipos-membresia.show` | Consultar un tipo de membresía específico. |
| PATCH | `/api/tipos-membresia/{tipoMembresia}` | `tipos-membresia.update` | Actualizar uno o varios atributos del tipo de membresía. |
| PATCH | `/api/tipos-membresia/{tipoMembresia}/estado` | `tipos-membresia.estado` | Activar o desactivar un tipo de membresía. |

Todas las rutas están protegidas mediante `auth:sanctum` y `usuario.activo`.

La autorización por rol se realiza mediante los respectivos Form Requests y permite el acceso a usuarios con rol `dueno` o `empleado`.

## 7. Pruebas automatizadas

Las pruebas del módulo se implementan mediante PHPUnit y verifican los escenarios de registro, consulta, actualización y cambio de estado.

### Pruebas de registro de tipos de membresía

Archivo: `tests/Feature/TipoMembresia/RegistrarTipoMembresiaTest.php`

Se implementaron 13 pruebas para verificar el comportamiento del registro.

**Escenarios comprobados:**

1. Un dueño puede registrar un tipo de membresía.
2. Un empleado puede registrar un tipo de membresía.
3. Un usuario no autenticado no puede registrar tipos de membresía.
4. Un usuario inactivo no puede registrar tipos de membresía.
5. Todos los campos del registro son obligatorios.
6. La duración y el precio deben ser mayores que cero.
7. Los campos deben cumplir con sus tipos de datos.
8. El precio no puede tener más de dos decimales.
9. No se permite registrar un tipo de membresía con un nombre duplicado.
10. No se permite registrar nombres que solo difieren en mayúsculas y minúsculas.
11. El nombre no puede superar los cien caracteres.
12. Se permite registrar un tipo de membresía con un nombre de cien caracteres.
13. Se permite registrar un tipo de membresía con dos decimales en el precio.

### Pruebas de consulta de tipos de membresía

Archivo: `tests/Feature/TipoMembresia/ConsultarTiposMembresiaTest.php`

Se implementaron 18 pruebas para verificar el comportamiento de la consulta.

**Escenarios comprobados:**

1. Un dueño puede consultar los tipos de membresía.
2. Un empleado puede consultar los tipos de membresía.
3. Un usuario no autenticado no puede consultar tipos de membresía.
4. Un usuario inactivo no puede consultar tipos de membresía.
5. La búsqueda permite encontrar coincidencias parciales por nombre.
6. Una búsqueda sin coincidencias devuelve una colección vacía.
7. Se pueden consultar únicamente los tipos activos.
8. Se pueden consultar únicamente los tipos inactivos.
9. Se pueden combinar la búsqueda por nombre y el filtro por estado.
10. Los resultados se paginan de cinco en cinco.
11. Los filtros se conservan al cambiar de página.
12. No se permiten números de página menores que uno.
13. No se permiten valores no numéricos para el número de página.
14. El parámetro `nombre` debe ser de tipo texto.
15. No se permiten búsquedas con nombres de más de 100 caracteres.
16. Se permiten búsquedas con nombres de exactamente 100 caracteres.
17. El parámetro `activo` debe contener un valor booleano válido.
18. Sin tipos de membresía registrados, se devuelve una colección vacía.

### Pruebas de actualización de tipos de membresía

Archivo: `tests/Feature/TipoMembresia/ActualizarTipoMembresiaTest.php`

Se implementaron 21 pruebas para verificar la actualización de tipos de membresía.

**Escenarios comprobados:**

- Actualización por parte de dueños y empleados.
- Rechazo de solicitudes de usuarios no autenticados e inactivos.
- Actualización parcial y aceptación de una solicitud sin cambios.
- Validación del nombre, duración, precio y estado.
- Protección frente a nombres duplicados y tipos inexistentes.
- Actualización exclusiva de la duración.
- Actualización exclusiva del estado.
- Actualización simultánea del precio y el estado.
- Actualización simultánea de todos los atributos.
- Conservación del estado cuando no se envía el campo `activo`.
- Rechazo de estados vacíos o no booleanos.

### Pruebas de cambio de estado de tipos de membresía

Archivo: `tests/Feature/TipoMembresia/CambiarEstadoTipoMembresiaTest.php`

Se implementaron 13 pruebas para verificar la activación y desactivación de tipos de membresía.

**Escenarios comprobados:**

- Activación y desactivación por parte de dueños y empleados.
- Repetición de solicitudes de activación o desactivación cuando el tipo ya tiene ese estado.
- Rechazo de solicitudes de usuarios no autenticados e inactivos.
- Validación del campo `activo` obligatorio y booleano.
- Rechazo de solicitudes para tipos de membresía inexistentes.
- Conservación de los demás atributos al cambiar el estado.
- Ignorar atributos adicionales enviados a este endpoint.

### Ejecución de las pruebas

Las pruebas de RF11 se ejecutan mediante:

```bash
herd php artisan test --filter=RegistrarTipoMembresiaTest
```

Las pruebas de RF12 se ejecutan mediante:

```bash
herd php artisan test --filter=ConsultarTiposMembresiaTest
```

Las pruebas de RF13 se ejecutan mediante:

```bash
herd php artisan test --filter=ActualizarTipoMembresiaTest
herd php artisan test --filter=CambiarEstadoTipoMembresiaTest
```

Para ejecutar todas las pruebas del módulo:

```bash
herd php artisan test tests/Feature/TipoMembresia
```

Para ejecutar toda la suite del proyecto:

```bash
herd php artisan test
```

### Resultado de las pruebas

Última ejecución registrada para los requerimientos de este módulo:

```text
Tests: 65 passed (289 assertions)
```

## 8. Estado del módulo

El módulo de gestión de tipos de membresía cuenta con el registro (RF11), la consulta general e individual (RF12) y la actualización y gestión del estado (RF13), implementados y validados mediante pruebas automatizadas.

Las operaciones de actualización permiten modificar de forma parcial o simultánea los atributos del tipo de membresía. También se dispone de una operación específica para activar o desactivar un registro.

La consulta individual permite recuperar un tipo de membresía mediante su identificador y devuelve `404 Not Found` cuando el registro no existe.

La desactivación de un tipo de membresía conserva los registros históricos de las adquisiciones asociadas y evita que se utilice para nuevas adquisiciones.

El control de concurrencia entre el registro de adquisiciones y la desactivación protege la consistencia de estas operaciones.

## 9. Consumo de la API

Esta sección describe cómo consumir los endpoints del módulo de tipos de membresía desde el frontend o herramientas de pruebas como Postman.

### Configuración general

**URL base:**

```text
{{base_url}}
```

**Autenticación:**

Las solicitudes utilizan autenticación basada en sesiones mediante Laravel Sanctum.

El usuario debe contar con una sesión autenticada y una cuenta activa.

Las operaciones de registro, consulta general, actualización y cambio de estado requieren un usuario con rol `dueno` o `empleado`.

La consulta individual está protegida por autenticación y verificación de cuenta activa.

**Encabezados:**

| Encabezado | Valor |
|---|---|
| `Accept` | `application/json` |
| `Content-Type` | `application/json` |
| `Origin` | URL del frontend. |
| `Referer` | URL de referencia del frontend. |

Cuando se utiliza autenticación basada en cookies, se debe conservar la configuración de sesión y protección CSRF establecida por Laravel Sanctum.

### 9.1. Registrar tipo de membresía

**Método:** `POST`

**Endpoint:** `/api/tipos-membresia`

**Nombre de ruta:** `tipos-membresia.store`

Permite registrar un nuevo tipo de membresía.

**Autorización:** Sesión autenticada con rol `dueno` o `empleado`.

**Body (JSON):**

```json
{
    "nombre": "Mensual",
    "duracion_dias": 30,
    "precio": 80000
}
```

**Campos:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `nombre` | String | Sí | Nombre del tipo de membresía. Máximo 100 caracteres y único. |
| `duracion_dias` | Integer | Sí | Duración en días. Debe ser mayor que cero. |
| `precio` | Numeric | Sí | Precio de la membresía. Debe ser mayor que cero y tener máximo dos decimales. |

El tipo de membresía se registra inicialmente con estado activo.

**Respuesta exitosa: `201 Created`**

```json
{
    "mensaje": "Tipo de membresía registrado correctamente.",
    "tipo_membresia": {
        "id_tipo_membresia": 1,
        "nombre": "Mensual",
        "duracion_dias": 30,
        "precio": "80000.00",
        "activo": true
    }
}
```

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene autorización. |
| `422 Unprocessable Entity` | Los datos enviados incumplen las reglas de validación o el nombre ya está registrado. |

### 9.2. Obtener tipos de membresía

**Método:** `GET`

**Endpoint:** `/api/tipos-membresia`

**Nombre de ruta:** `tipos-membresia.index`

Permite consultar el listado de tipos de membresía registrados, aplicar búsquedas y filtros, y navegar entre los resultados mediante paginación.

**Autorización:** Sesión autenticada con rol `dueno` o `empleado`.

**Parámetros de consulta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `nombre` | String | No | Busca coincidencias parciales por el nombre del tipo de membresía. Máximo 100 caracteres. |
| `activo` | Boolean | No | Filtra tipos de membresía activos (`true`) o inactivos (`false`). |
| `page` | Integer | No | Número de página que se desea consultar. Mínimo 1. |

Los parámetros son opcionales y pueden combinarse.

**Ejemplos de consulta:**

Consultar todos los tipos de membresía:

```text
GET /api/tipos-membresia
```

Buscar por nombre:

```text
GET /api/tipos-membresia?nombre=mens
```

Consultar únicamente tipos activos:

```text
GET /api/tipos-membresia?activo=true
```

Consultar únicamente tipos inactivos:

```text
GET /api/tipos-membresia?activo=false
```

Combinar búsqueda y filtro:

```text
GET /api/tipos-membresia?nombre=mens&activo=true
```

Consultar una página específica:

```text
GET /api/tipos-membresia?page=2
```

La consulta presenta los resultados ordenados alfabéticamente por nombre y paginados de cinco en cinco registros. Los filtros se conservan al navegar entre páginas.

**Respuesta exitosa: `200 OK`**

La respuesta incluye los registros dentro de `data` y la información de navegación en `links` y `meta`.

Ejemplo de un registro:

```json
{
    "data": [
        {
            "id_tipo_membresia": 1,
            "nombre": "Mensual",
            "duracion_dias": 30,
            "precio": "80000.00",
            "activo": true
        }
    ],
    "links": {
        "first": "http://gymflow.test/api/tipos-membresia?page=1",
        "last": "http://gymflow.test/api/tipos-membresia?page=2",
        "prev": null,
        "next": "http://gymflow.test/api/tipos-membresia?page=2"
    },
    "meta": {
        "current_page": 1,
        "per_page": 5,
        "total": 6,
        "last_page": 2
    }
}
```

El ejemplo muestra únicamente los campos principales de paginación. La respuesta completa incluye también los enlaces y metadatos adicionales generados por Laravel.

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene autorización. |
| `422 Unprocessable Entity` | Alguno de los parámetros de consulta incumple las reglas de validación. |

### 9.3. Buscar un tipo de membresía

**Método:** `GET`

**Endpoint:** `/api/tipos-membresia/{id}`

**Nombre de ruta:** `tipos-membresia.show`

Permite consultar individualmente un tipo de membresía mediante su identificador.

**Autorización:** Sesión autenticada con una cuenta activa.

**Parámetros de ruta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id` | Integer | Sí | Identificador del tipo de membresía que se desea consultar. |

**Ejemplo de consulta:**

```text
GET /api/tipos-membresia/1
```

La consulta permite obtener tanto tipos de membresía activos como inactivos.

**Respuesta exitosa: `200 OK`**

```json
{
    "data": {
        "id_tipo_membresia": 1,
        "nombre": "Mensual",
        "duracion_dias": 30,
        "precio": "80000.00",
        "activo": true
    }
}
```

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada. |
| `404 Not Found` | No existe un tipo de membresía con el identificador proporcionado. |

### 9.4. Actualizar tipo de membresía

**Método:** `PATCH`

**Endpoint:** `/api/tipos-membresia/{tipoMembresia}`

**Nombre de ruta:** `tipos-membresia.update`

Permite actualizar parcialmente uno o varios atributos de un tipo de membresía existente.

**Autorización:** Sesión autenticada con rol `dueno` o `empleado`.

**Parámetros de ruta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `tipoMembresia` | Integer | Sí | Identificador del tipo de membresía que se desea actualizar. |

**Body (JSON):**

Todos los campos son opcionales y pueden combinarse.

```json
{
    "nombre": "Mensual Premium",
    "duracion_dias": 30,
    "precio": 90000,
    "activo": true
}
```

**Campos:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `nombre` | String | No | Nuevo nombre. Máximo 100 caracteres y único. |
| `duracion_dias` | Integer | No | Nueva duración en días. Debe ser mayor que cero. |
| `precio` | Numeric | No | Nuevo precio. Debe ser mayor que cero y tener máximo dos decimales. |
| `activo` | Boolean | No | Nuevo estado del tipo de membresía. |

Los atributos que no se envían conservan sus valores actuales. Si se envía el mismo nombre que ya tiene el registro, la actualización es válida.

**Respuesta exitosa: `200 OK`**

```json
{
    "mensaje": "Tipo de membresía actualizado correctamente.",
    "tipo_membresia": {
        "id_tipo_membresia": 1,
        "nombre": "Mensual Premium",
        "duracion_dias": 30,
        "precio": "90000.00",
        "activo": true
    }
}
```

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene autorización. |
| `404 Not Found` | El tipo de membresía solicitado no existe. |
| `422 Unprocessable Entity` | Alguno de los atributos enviados incumple las reglas de validación o el nombre pertenece a otro tipo de membresía. |

### 9.5. Cambiar estado de tipo de membresía

**Método:** `PATCH`

**Endpoint:** `/api/tipos-membresia/{tipoMembresia}/estado`

**Nombre de ruta:** `tipos-membresia.estado`

Permite activar o desactivar un tipo de membresía sin modificar sus demás atributos.

**Autorización:** Sesión autenticada con rol `dueno` o `empleado`.

**Parámetros de ruta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `tipoMembresia` | Integer | Sí | Identificador del tipo de membresía cuyo estado se desea modificar. |

**Body (JSON):**

```json
{
    "activo": false
}
```

**Campos:**

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `activo` | Boolean | Sí | Nuevo estado: `true` para activar y `false` para desactivar. |

La operación modifica exclusivamente el estado del tipo de membresía. Puede utilizarse para activar un registro inactivo o desactivar uno activo.

La desactivación no elimina el registro ni modifica las membresías adquiridas asociadas.

**Respuesta exitosa: `200 OK`**

```json
{
    "mensaje": "Estado del tipo de membresía actualizado correctamente.",
    "tipo_membresia": {
        "id_tipo_membresia": 1,
        "nombre": "Mensual",
        "duracion_dias": 30,
        "precio": "80000.00",
        "activo": false
    }
}
```

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene autorización. |
| `404 Not Found` | El tipo de membresía solicitado no existe. |
| `422 Unprocessable Entity` | El campo `activo` está ausente o no contiene un valor booleano válido. |