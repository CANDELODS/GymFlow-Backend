# Módulo de administración de usuarios administrativos -- GymFlow

## 1. Objetivo y alcance

El módulo de administración de usuarios administrativos permite gestionar las cuentas de acceso al sistema GymFlow.

Contempla las siguientes operaciones:

- Registrar nuevos usuarios administrativos.
- Consultar las cuentas registradas.
- Buscar usuarios mediante su nombre de usuario.
- Actualizar parcialmente la información de una cuenta.
- Cambiar la contraseña de otro usuario administrativo.
- Activar y desactivar cuentas.

El sistema contempla dos roles administrativos:

- **Dueño (`dueno`):** usuario con permisos administrativos superiores.
- **Empleado (`empleado`):** usuario con permisos operativos según las restricciones del sistema.

El registro, la consulta, la actualización y la gestión del estado de las cuentas administrativas están restringidos exclusivamente a usuarios autenticados con el rol `dueno`.

### Funcionalidades implementadas

- Registro de usuarios con asignación de rol y estado inicial.
- Validación de la unicidad del nombre de usuario.
- Validación de contraseñas mediante una política de seguridad.
- Consulta de usuarios administrativos con búsqueda parcial y paginación.
- Actualización parcial del nombre de usuario, rol, contraseña y estado.
- Activación y desactivación mediante un endpoint independiente.
- Protección para impedir la desactivación de la propia cuenta.
- Protección para garantizar que siempre exista al menos un dueño activo.
- Invalidación del acceso de usuarios cuyas cuentas sean desactivadas.
- Protección de las operaciones concurrentes que podrían dejar el sistema sin dueños activos.
- Conservación de los registros históricos asociados a las operaciones realizadas por usuarios administrativos desactivados.

## 2. Tecnologías utilizadas

| Tecnología | Responsabilidad |
|---|---|
| Laravel 13 | Backend y gestión de solicitudes. |
| Laravel Sanctum | Autenticación de solicitudes API. |
| MySQL 8 | Almacenamiento de usuarios administrativos. |
| PHPUnit | Pruebas automatizadas. |

## 3. Componentes y responsabilidades

### RegistrarUsuarioAdministrativoRequest

Archivo: `app/Http/Requests/UsuarioAdministrativo/RegistrarUsuarioAdministrativoRequest.php`

Valida y autoriza los datos enviados para registrar un nuevo usuario administrativo.

**Autorización:**

Comprueba que el usuario autenticado tenga el rol `dueno`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `usuario` | Obligatorio, texto, entre 5 y 100 caracteres y único en `usuario_administrativo`. |
| `password` | Obligatoria, texto, máximo 255 caracteres y sujeta a la política de seguridad. |
| `password_confirmation` | Obligatoria, texto y debe coincidir con `password`. |
| `rol` | Obligatorio y limitado a `dueno` o `empleado`. |
| `activo` | Obligatorio y de tipo booleano. |

También proporciona mensajes de validación personalizados en español.

### PoliticaContrasena

Archivo: `app/Rules/PoliticaContrasena.php`

Implementa las condiciones de seguridad definidas para las nuevas contraseñas:

- Mínimo 8 caracteres.
- Al menos un número.
- Al menos un carácter especial distinto de un espacio en blanco.

Esta regla se reutiliza en el registro y en el cambio de contraseña, evitando duplicar la lógica de validación.

### RegistrarUsuarioAdministrativo

Archivo: `app/Actions/UsuarioAdministrativo/RegistrarUsuarioAdministrativo.php`

Centraliza la operación de registro de usuarios administrativos.

Responsabilidades:

1. Recibir los datos previamente validados.
2. Seleccionar explícitamente los atributos que serán almacenados.
3. Crear el usuario administrativo mediante Eloquent.
4. Devolver la instancia del usuario creado.

Los campos persistidos son:

- `usuario`
- `password`
- `rol`
- `activo`

La confirmación de contraseña no se almacena.

El hashing de la contraseña es realizado automáticamente mediante el cast `hashed` definido en el modelo `UsuarioAdministrativo`.

### ConsultarUsuariosAdministrativosRequest

Archivo: `app/Http/Requests/UsuarioAdministrativo/ConsultarUsuariosAdministrativosRequest.php`

Valida y autoriza las solicitudes de consulta de usuarios administrativos.

**Autorización:**

Comprueba que el usuario autenticado tenga el rol `dueno`.

**Parámetros validados:**

| Parámetro | Reglas |
|---|---|
| `usuario` | Opcional, texto y máximo 100 caracteres. |
| `page` | Opcional, número entero mayor o igual a 1. |

También proporciona mensajes de validación personalizados en español.

### ConsultarUsuariosAdministrativos

Archivo: `app/Actions/UsuarioAdministrativo/ConsultarUsuariosAdministrativos.php`

Centraliza la lógica de consulta de usuarios administrativos.

Responsabilidades:

1. Inicializar una consulta sobre el modelo `UsuarioAdministrativo`.
2. Aplicar el filtro por nombre de usuario cuando se proporciona.
3. Buscar mediante coincidencias parciales utilizando `LIKE`.
4. Ordenar los resultados alfabéticamente por nombre de usuario.
5. Paginar los resultados en grupos de cinco registros.
6. Conservar los parámetros de consulta al cambiar de página mediante `withQueryString()`.

Devuelve una instancia de `LengthAwarePaginator`, que proporciona los registros y la información necesaria para construir la paginación.

### ActualizarUsuarioAdministrativoRequest

Archivo: `app/Http/Requests/UsuarioAdministrativo/ActualizarUsuarioAdministrativoRequest.php`

Valida y autoriza las solicitudes de actualización de usuarios administrativos.

**Autorización:**

Comprueba que el usuario autenticado tenga el rol `dueno`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `usuario` | Opcional; cuando se envía, debe ser texto, tener entre 5 y 100 caracteres y ser único, exceptuando el registro que se actualiza. |
| `password` | Opcional; puede omitirse o enviarse como `null`. Cuando se proporciona, debe ser texto, no superar los 255 caracteres y cumplir la política de seguridad. |
| `password_confirmation` | Obligatoria cuando se proporciona `password` y debe coincidir con ella. |
| `rol` | Opcional; cuando se envía, debe corresponder a `dueno` o `empleado`. |
| `activo` | Opcional y de tipo booleano. Permite activar o desactivar la cuenta durante la actualización. |

### ActualizarUsuarioAdministrativo

Archivo: `app/Actions/UsuarioAdministrativo/ActualizarUsuarioAdministrativo.php`

Centraliza la actualización de la información de una cuenta administrativa.

Responsabilidades:

1. Recibir el usuario que se actualizará y los datos previamente validados.
2. Ejecutar la operación dentro de una transacción.
3. Bloquear los registros de usuarios administrativos para proteger las reglas relacionadas con los dueños activos.
4. Recuperar el registro actualizado desde los registros bloqueados.
5. Determinar los nuevos valores de los atributos enviados, conservando los actuales cuando no se proporcionan.
6. Impedir que un dueño desactive su propia cuenta.
7. Impedir que el sistema se quede sin dueños activos cuando se intenta cambiar el rol o el estado del último dueño activo.
8. Actualizar únicamente los atributos proporcionados en la solicitud.
9. Actualizar la contraseña únicamente cuando se proporciona una nueva.
10. Guardar y devolver el usuario actualizado.

El hashing de la nueva contraseña se realiza mediante el cast `hashed` del modelo `UsuarioAdministrativo`.

### CambiarEstadoUsuarioAdministrativoRequest

Archivo: `app/Http/Requests/UsuarioAdministrativo/CambiarEstadoUsuarioAdministrativoRequest.php`

Autoriza la operación únicamente para usuarios con rol `dueno`.

Valida que el campo `activo` sea obligatorio y represente un valor booleano válido.

### CambiarEstadoUsuarioAdministrativo

Archivo: `app/Actions/UsuarioAdministrativo/CambiarEstadoUsuarioAdministrativo.php`

Centraliza la activación y desactivación de cuentas administrativas.

Responsabilidades:

1. Ejecutar el cambio de estado dentro de una transacción.
2. Bloquear los registros de usuarios administrativos para proteger la regla del último dueño activo.
3. Recuperar el registro actualizado desde los registros bloqueados.
4. Impedir que un dueño desactive su propia cuenta.
5. Impedir que se desactive al último dueño activo.
6. Guardar y devolver el usuario con el estado actualizado.

La acción permite activar cuentas desactivadas y desactivar cuentas siempre que se respeten las restricciones anteriores.

### VerificarUsuarioActivo

Archivo: `app/Http/Middleware/VerificarUsuarioActivo.php`

Comprueba que la cuenta del usuario autenticado continúe activa antes de permitir el acceso a rutas protegidas.

Si la cuenta está desactivada:

1. Cierra la autenticación mediante el guard `web`.
2. Invalida la sesión y regenera el token CSRF cuando la solicitud dispone de una sesión.
3. Devuelve una respuesta JSON con HTTP `403 Forbidden`.

Este control permite revocar el acceso de una sesión que ya estaba iniciada cuando un dueño desactiva la cuenta.

### UsuarioAdministrativoController

Archivo: `app/Http/Controllers/UsuarioAdministrativoController.php`

Coordina las solicitudes HTTP relacionadas con la administración de usuarios administrativos.

Implementa los métodos:

- `index()`: consulta usuarios administrativos.
- `store()`: registra un usuario administrativo.
- `update()`: actualiza la información de un usuario.
- `cambiarEstado()`: activa o desactiva una cuenta.

Sus responsabilidades son recibir las solicitudes mediante las Requests correspondientes, ejecutar las acciones de negocio y devolver las respuestas transformadas mediante `UsuarioAdministrativoResource`.

### UsuarioAdministrativoResource

Archivo: `app/Http/Resources/UsuarioAdministrativoResource.php`

Transforma el modelo `UsuarioAdministrativo` en una respuesta JSON controlada.

Atributos expuestos:

- `id_usuario`
- `usuario`
- `rol`
- `activo`

Se excluyen los atributos internos y sensibles, como la contraseña, los intentos fallidos y la fecha de bloqueo.

Este Resource se reutiliza en las operaciones de registro, consulta, actualización y cambio de estado.

### VerificarRolUsuarioAdministrativo

Archivo: `app/Http/Middleware/VerificarRolUsuarioAdministrativo.php`

Controla el acceso a las operaciones según los roles administrativos permitidos.

Responsabilidades:

1. Obtener el usuario autenticado.
2. Comprobar que exista un usuario autenticado.
3. Verificar que su rol coincida con alguno de los roles permitidos.
4. Rechazar la solicitud con HTTP `403 Forbidden` cuando no tenga autorización.

El middleware permite recibir uno o varios roles como parámetros.

## 4. Flujo de registro

El registro de usuarios administrativos se realiza mediante una solicitud HTTP `POST`.

### Endpoint

`POST /api/usuarios-administrativos`

**Nombre de ruta:** `usuarios-administrativos.store`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.
- `rol.administrativo:dueno`: permite únicamente el acceso a usuarios con rol `dueno`.

### Proceso de registro

1. El dueño accede a la funcionalidad de registro de usuarios administrativos.
2. El frontend envía una solicitud `POST /api/usuarios-administrativos`.
3. Laravel comprueba la autenticación mediante `auth:sanctum`.
4. El middleware `VerificarUsuarioActivo` comprueba que la cuenta del solicitante esté activa.
5. El middleware `VerificarRolUsuarioAdministrativo` comprueba que el usuario tenga el rol `dueno`.
6. `RegistrarUsuarioAdministrativoRequest` autoriza la operación y valida los datos recibidos.
7. `UsuarioAdministrativoController` obtiene los datos validados.
8. El controlador ejecuta `RegistrarUsuarioAdministrativo`.
9. La acción crea el registro mediante Eloquent.
10. El modelo aplica el hashing de la contraseña.
11. `UsuarioAdministrativoResource` transforma el usuario creado.
12. El backend devuelve HTTP `201 Created` con un mensaje de confirmación y los datos permitidos del usuario.

### Respuesta exitosa

La API devuelve una respuesta JSON con la siguiente estructura:

```json
{
    "mensaje": "Usuario administrativo registrado correctamente.",
    "usuario": {
        "id_usuario": 2,
        "usuario": "empleado.test",
        "rol": "empleado",
        "activo": true
    }
}
```

Los valores son ilustrativos.

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | El usuario autenticado no tiene el rol requerido o su cuenta está desactivada. |
| `422 Unprocessable Entity` | Los datos enviados incumplen las reglas de validación. |

## 5. Flujo de consulta

La consulta de usuarios administrativos se realiza mediante una solicitud HTTP `GET`.

### Endpoint

`GET /api/usuarios-administrativos`

**Nombre de ruta:** `usuarios-administrativos.index`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.
- `rol.administrativo:dueno`: permite únicamente el acceso a usuarios con rol `dueno`.

### Parámetros de consulta

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `usuario` | String | No | Nombre de usuario utilizado para realizar la búsqueda parcial. |
| `page` | Integer | No | Número de página que se desea consultar. |

La paginación devuelve cinco registros por página. Si no se proporciona el parámetro `page`, se consulta la primera página.

### Proceso de consulta

1. El dueño solicita consultar los usuarios administrativos.
2. El frontend envía una solicitud `GET /api/usuarios-administrativos`.
3. Laravel comprueba la autenticación mediante `auth:sanctum`.
4. El middleware `VerificarUsuarioActivo` comprueba que la cuenta esté activa.
5. El middleware `VerificarRolUsuarioAdministrativo` comprueba que el usuario tenga el rol `dueno`.
6. `ConsultarUsuariosAdministrativosRequest` autoriza la operación y valida los parámetros recibidos.
7. `UsuarioAdministrativoController` obtiene los filtros validados.
8. El controlador ejecuta la acción `ConsultarUsuariosAdministrativos`.
9. La acción construye la consulta, aplica los filtros y pagina los resultados.
10. `UsuarioAdministrativoResource::collection()` transforma los registros.
11. El backend devuelve HTTP `200 OK` con los usuarios encontrados y la información de paginación.

### Búsqueda

La búsqueda se realiza mediante coincidencias parciales del nombre de usuario.

Por ejemplo:

`GET /api/usuarios-administrativos?usuario=cand`

La consulta devuelve los usuarios cuyos nombres contienen el texto proporcionado.

### Paginación

La consulta utiliza cinco registros por página.

Para acceder a otra página:

`GET /api/usuarios-administrativos?page=2`

También es posible conservar el filtro de búsqueda:

`GET /api/usuarios-administrativos?usuario=cand&page=2`

La acción utiliza `withQueryString()` para conservar los parámetros de consulta al generar los enlaces de paginación.

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | El usuario autenticado no tiene el rol requerido o su cuenta está desactivada. |
| `422 Unprocessable Entity` | Los parámetros enviados incumplen las reglas de validación. |

## 6. Flujo de actualización y gestión del estado

La actualización de información y la gestión del estado pueden realizarse mediante el endpoint general de actualización. Adicionalmente, se conserva un endpoint independiente para activar o desactivar cuentas administrativas.

### Actualizar información

**Endpoint:** `PATCH /api/usuarios-administrativos/{usuarioAdministrativo}`

**Nombre de ruta:** `usuarios-administrativos.update`

Permite modificar parcialmente los siguientes atributos:

- Nombre de usuario.
- Rol.
- Contraseña.
- Estado de activación.

Los atributos son opcionales, por lo que solo se actualizan aquellos que se envían en la solicitud.

Para cambiar la contraseña se deben enviar `password` y `password_confirmation`. Si no se proporciona una contraseña nueva, se conserva la actual.

El campo `activo` permite activar o desactivar la cuenta durante esta misma operación.

**Proceso:**

1. El dueño envía la solicitud `PATCH` con los datos que desea actualizar.
2. Laravel comprueba la autenticación y que la cuenta del solicitante esté activa.
3. El middleware de rol y `ActualizarUsuarioAdministrativoRequest` restringen la operación al rol `dueno`.
4. La Request valida los datos recibidos.
5. `UsuarioAdministrativoController` ejecuta `ActualizarUsuarioAdministrativo`.
6. La acción recupera el registro dentro de una transacción y aplica las reglas de protección del último dueño activo y de auto-desactivación.
7. Se guardan los cambios permitidos.
8. El backend devuelve HTTP `200 OK` con el usuario actualizado mediante `UsuarioAdministrativoResource`.

### Cambiar estado de una cuenta

**Endpoint:** `PATCH /api/usuarios-administrativos/{usuarioAdministrativo}/estado`

**Nombre de ruta:** `usuarios-administrativos.estado`

Recibe el campo booleano `activo`:

- `true`: activa la cuenta.
- `false`: desactiva la cuenta.

Este endpoint se conserva como alternativa independiente para modificar exclusivamente el estado de activación, sin necesidad de utilizar la actualización general.

**Proceso:**

1. El dueño envía la solicitud `PATCH` con el nuevo estado.
2. Laravel comprueba la autenticación y que la cuenta del solicitante esté activa.
3. El middleware de rol y `CambiarEstadoUsuarioAdministrativoRequest` restringen la operación al rol `dueno` y validan el estado.
4. El controlador ejecuta `CambiarEstadoUsuarioAdministrativo`.
5. La acción aplica las restricciones de auto-desactivación y protección del último dueño activo dentro de una transacción.
6. El backend devuelve HTTP `200 OK` con el usuario y su estado actualizado.

### Reglas para proteger a los dueños activos

- Un dueño no puede desactivar su propia cuenta.
- Un dueño puede cambiar su propio rol si existe otro dueño activo.
- No se puede desactivar ni cambiar a `empleado` al último dueño activo.
- Las operaciones que pueden afectar la cantidad de dueños activos bloquean los registros dentro de una transacción para evitar que solicitudes concurrentes incumplan esta regla.

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | El usuario no tiene el rol requerido o su cuenta está desactivada. |
| `422 Unprocessable Entity` | Los datos no son válidos o se incumple una regla de negocio, como intentar desactivar la propia cuenta o modificar al último dueño activo. |

## 7. Reglas de seguridad

### Autorización por roles

El registro, la consulta, la actualización y la gestión del estado de usuarios administrativos están restringidos al rol `dueno`.

La autorización se comprueba mediante:

- El middleware `rol.administrativo:dueno` aplicado a las rutas.
- El método `authorize()` de las Requests correspondientes.

El frontend no constituye el mecanismo de seguridad: la restricción se aplica en el backend.

### Unicidad del usuario

El nombre de usuario debe ser único dentro de la tabla `usuario_administrativo`.

La validación se realiza mediante la regla `unique` de Laravel. Durante la actualización se excluye el registro que se está modificando, permitiendo conservar su nombre de usuario actual sin generar un error de duplicidad.

### Política de contraseñas

Las contraseñas nuevas deben cumplir las siguientes condiciones:

| Condición | Requisito |
|---|---|
| Longitud mínima | 8 caracteres |
| Número | Al menos uno |
| Carácter especial | Al menos uno, distinto de un espacio en blanco |
| Longitud máxima | 255 caracteres |
| Almacenamiento | Mediante hashing; nunca en texto plano |

### Estado de la cuenta

Durante el registro, el dueño puede establecer si la cuenta se encuentra activa o inactiva.

Posteriormente, puede modificar el estado mediante el endpoint general de actualización o mediante el endpoint específico de cambio de estado.

El estado se almacena mediante el atributo booleano `activo`.

Los usuarios con cuentas desactivadas no pueden iniciar sesión ni acceder a rutas protegidas. Si una cuenta se desactiva mientras mantiene una sesión iniciada, `VerificarUsuarioActivo` cierra esa sesión cuando intenta acceder nuevamente a una ruta protegida.

### Protección del último dueño activo

El sistema debe conservar al menos un dueño activo para garantizar la disponibilidad de la administración.

Por esta razón:

- No se permite desactivar al último dueño activo.
- No se permite cambiar el rol del último dueño activo a `empleado`.
- No se permite que un dueño desactive su propia cuenta.
- Las operaciones que pueden afectar estas condiciones se ejecutan dentro de transacciones y utilizan `lockForUpdate()` sobre los registros de usuarios administrativos.

Estas restricciones se aplican tanto en la actualización general como en el cambio de estado.

### Conservación del historial

La desactivación de una cuenta no elimina el registro del usuario administrativo ni los registros históricos asociados a sus operaciones.

Esto permite conservar la trazabilidad de las membresías registradas y de las modificaciones realizadas por el usuario.

### Protección de información sensible

Las respuestas de la API utilizan `UsuarioAdministrativoResource` para exponer únicamente los atributos necesarios:

- `id_usuario`
- `usuario`
- `rol`
- `activo`

No se devuelven contraseñas, contadores de intentos fallidos ni fechas de bloqueo.

## 8. Rutas API

Las rutas relacionadas con la administración de usuarios administrativos se encuentran en:

`routes/api.php`

| Método | Endpoint | Nombre | Operación |
|---|---|---|---|
| POST | `/api/usuarios-administrativos` | `usuarios-administrativos.store` | Registrar usuario administrativo. |
| GET | `/api/usuarios-administrativos` | `usuarios-administrativos.index` | Consultar usuarios administrativos. |
| PATCH | `/api/usuarios-administrativos/{usuarioAdministrativo}` | `usuarios-administrativos.update` | Actualizar información de un usuario administrativo. |
| PATCH | `/api/usuarios-administrativos/{usuarioAdministrativo}/estado` | `usuarios-administrativos.estado` | Activar o desactivar una cuenta administrativa. |

Todas estas rutas están protegidas mediante los siguientes middlewares:

- `auth:sanctum`
- `usuario.activo`
- `rol.administrativo:dueno`

## 9. Pruebas automatizadas

Las pruebas del módulo se implementan mediante PHPUnit y verifican los escenarios de registro, consulta, actualización, cambio de estado y protección de las reglas de negocio.

### Pruebas de registro de usuarios administrativos

Archivo: `tests/Feature/UsuarioAdministrativo/RegistrarUsuarioAdministrativoTest.php`

Se comprueban los siguientes escenarios:

1. Un dueño puede registrar un usuario administrativo con rol `empleado`.
2. Un dueño puede registrar otro usuario con rol `dueno`.
3. Un empleado no puede registrar usuarios administrativos.
4. Un usuario no autenticado no puede registrar usuarios administrativos.
5. No se permite registrar un nombre de usuario duplicado.
6. Se rechazan contraseñas que incumplen la política de seguridad.
7. Se rechaza el registro cuando la confirmación de contraseña no coincide.
8. No se permite asignar roles diferentes de `dueno` y `empleado`.
9. Se rechazan valores no válidos para el estado de la cuenta.
10. Se comprueba que todos los campos del registro sean obligatorios.
11. Se comprueban los límites de longitud del nombre de usuario.
12. Se verifica que la respuesta no exponga información sensible.
13. Un dueño puede registrar una cuenta desactivada.
14. Se comprueban los valores iniciales de seguridad del usuario registrado.

### Pruebas de consulta de usuarios administrativos

Archivo: `tests/Feature/UsuarioAdministrativo/ConsultarUsuariosAdministrativosTest.php`

Se comprueban los siguientes escenarios:

1. Un dueño puede consultar los usuarios administrativos.
2. Un empleado no puede consultar los usuarios administrativos.
3. Un usuario no autenticado no puede realizar la consulta.
4. Se permite buscar usuarios mediante coincidencias parciales.
5. Una búsqueda sin coincidencias devuelve una colección vacía.
6. Los resultados se paginan de cinco en cinco.
7. La búsqueda se conserva al cambiar de página.
8. No se permiten números de página menores que uno.
9. No se permiten valores no enteros en el número de página.
10. El nombre de usuario debe ser de tipo texto.
11. El nombre de usuario no puede superar los cien caracteres.
12. La respuesta no expone información sensible de los usuarios.

### Pruebas de actualización de usuarios administrativos

Archivo: `tests/Feature/UsuarioAdministrativo/ActualizarUsuarioAdministrativoTest.php`

Se comprueban los siguientes escenarios:

1. Un dueño puede actualizar el nombre de usuario.
2. Un dueño puede convertir un empleado en dueño.
3. Un dueño puede cambiar el rol de otro dueño cuando existen más dueños activos.
4. No se puede cambiar el rol del último dueño activo.
5. Un dueño puede cambiar su propio rol si existe otro dueño activo.
6. Un dueño puede actualizar la contraseña de otro usuario.
7. Se conserva la contraseña actual cuando no se envía una nueva.
8. Se rechazan contraseñas que no cumplen la política.
9. No se permite utilizar un nombre de usuario que ya pertenece a otra cuenta.
10. Un empleado no puede actualizar usuarios administrativos.
11. Un usuario no autenticado no puede actualizar usuarios administrativos.
12. Un dueño puede desactivar a otro usuario administrativo.
13. Un dueño puede activar a otro usuario administrativo.
14. Un dueño puede actualizar el nombre de usuario y el estado simultáneamente.
15. Un dueño puede actualizar el rol y el estado simultáneamente.
16. No se puede desactivar al último dueño activo mediante la actualización general.
17. Un dueño no puede desactivar su propia cuenta aunque existan otros dueños activos.
18. No se permiten valores no booleanos para el estado de activación.
19. No se permite enviar el estado de activación vacío.
20. Se conserva el estado actual cuando no se envía el atributo `activo`.
21. Un dueño puede actualizar todos los atributos simultáneamente, incluyendo nombre de usuario, rol, contraseña y estado de activación.

### Pruebas de cambio de estado

Archivo: `tests/Feature/UsuarioAdministrativo/CambiarEstadoUsuarioAdministrativoTest.php`

Se comprueban los siguientes escenarios:

1. Un dueño puede desactivar la cuenta de un empleado.
2. Un dueño puede activar la cuenta de un empleado.
3. Un dueño puede desactivar a otro dueño cuando existen más dueños activos.
4. No se puede desactivar al último dueño activo.
5. Un dueño no puede desactivar su propia cuenta.
6. Se rechazan valores inválidos para el estado.
7. Un empleado no puede cambiar el estado de usuarios administrativos.
8. Un usuario no autenticado no puede cambiar el estado de usuarios administrativos.
9. Al desactivar un usuario administrativo se conserva su historial de operaciones, incluyendo membresías y registros de auditoría.

### Pruebas de protección del último dueño activo

Archivo: `tests/Unit/CambiarEstadoUsuarioAdministrativoTest.php`

Comprueba que la acción rechace la desactivación del último dueño activo y que su cuenta conserve el estado original.

### Pruebas de concurrencia

Archivo: `tests/Feature/UsuarioAdministrativo/ConcurrenciaUsuariosAdministrativosTest.php`

Comprueba mediante procesos independientes que dos operaciones simultáneas no puedan:

- Desactivar las cuentas de los dos últimos dueños activos.
- Cambiar simultáneamente los roles de los dos últimos dueños activos a `empleado`.

En ambos escenarios se verifica que permanezca exactamente un dueño activo.

### Pruebas de verificación de cuenta activa

Archivo: `tests/Feature/Auth/VerificarUsuarioActivoTest.php`

Comprueba que:

- Una cuenta activa pueda acceder a rutas protegidas.
- Una cuenta inactiva sea rechazada.
- Una sesión previamente autenticada pierda el acceso cuando la cuenta es desactivada.

### Ejecución de las pruebas

Última ejecución completa del módulo de autenticación documentada:

```text
Tests: 61 passed (261 assertions)
```

Para ejecutar exclusivamente las pruebas del módulo de administración de usuarios:

```bash
herd php artisan test tests/Feature/UsuarioAdministrativo
herd php artisan test tests/Unit/CambiarEstadoUsuarioAdministrativoTest.php
```

Para ejecutar toda la suite de pruebas del backend:

```bash
herd php artisan test
```

## 10. Consideraciones técnicas

- Las operaciones de actualización y cambio de estado utilizan transacciones para mantener la consistencia de los datos.
- Los bloqueos `lockForUpdate()` protegen las reglas relacionadas con la cantidad de dueños activos ante operaciones concurrentes.
- La desactivación de un usuario no elimina su información ni su historial de operaciones.
- Las respuestas de la API utilizan `UsuarioAdministrativoResource` para controlar la información expuesta.
- La autorización se aplica en el backend mediante middleware y Requests, independientemente de las restricciones que pueda implementar el frontend.