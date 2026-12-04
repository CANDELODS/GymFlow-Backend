# Módulo de autenticación -- GymFlow

## 1. Objetivo y alcance

El módulo de autenticación permite controlar el acceso al sistema administrativo de GymFlow, garantizando que únicamente los usuarios administrativos autorizados puedan ingresar a la aplicación.

El sistema contempla dos roles administrativos:

- **Dueño (`dueno`):** usuario con permisos administrativos superiores.
- **Empleado (`empleado`):** usuario con permisos operativos según las restricciones del sistema.

Los clientes del gimnasio no tienen cuentas de acceso a la aplicación.

### Funcionalidades implementadas

- Inicio de sesión mediante usuario y contraseña.
- Validación de los datos enviados durante el inicio de sesión.
- Rechazo de credenciales incorrectas, usuarios inexistentes y cuentas desactivadas.
- Bloqueo temporal después de intentos fallidos consecutivos.
- Limitación de solicitudes de autenticación por dirección IP y por combinación de usuario e IP.
- Autenticación SPA mediante sesiones y cookies.
- Cierre de sesión e invalidación de la sesión autenticada.
- Regeneración del token CSRF después del cierre de sesión.
- Expiración automática de sesiones por inactividad.
- Cambio de contraseña del usuario administrativo autenticado.
- Validación de la contraseña actual y de la política de seguridad de la nueva contraseña.
- Invalidación de las demás sesiones autenticadas después de cambiar la contraseña.
- Protección de rutas mediante autenticación y verificación del estado de la cuenta.

## 2. Tecnologías utilizadas

| Tecnología | Responsabilidad |
|---|---|
| Laravel 13 | Backend y gestión de solicitudes. |
| Laravel Fortify | Gestión del proceso de autenticación. |
| Laravel Sanctum | Autenticación SPA mediante sesiones y cookies. |
| MySQL 8 | Almacenamiento de usuarios y sesiones. |
| Vue CLI | Entorno de desarrollo del frontend. |
| TypeScript | Desarrollo del frontend. |
| Vue Router | Gestión de la navegación entre vistas. |
| Axios | Comunicación HTTP entre Vue y Laravel. |

## 3. Componentes y responsabilidades

### Modelo UsuarioAdministrativo

Archivo: `app/Models/UsuarioAdministrativo.php`

Representa los usuarios administrativos del sistema.

Características principales:

- Utiliza la tabla `usuario_administrativo`.
- Define `id_usuario` como clave primaria.
- Oculta la contraseña en las serializaciones.
- Utiliza el cast `hashed` para almacenar las contraseñas mediante hashing.
- Convierte los atributos correspondientes a sus tipos de datos.

### UsuarioAdministrativoLoginRequest

Archivo: `app/Http/Requests/Auth/UsuarioAdministrativoLoginRequest.php`

Personaliza la validación de los datos enviados durante el inicio de sesión.

Validaciones principales:

| Campo | Reglas |
|---|---|
| `usuario` | Obligatorio, texto, mínimo 5 y máximo 100 caracteres. |
| `password` | Obligatorio, texto, mínimo 8 y máximo 255 caracteres. |
| `remember` | Opcional. |

También proporciona mensajes personalizados en español para los errores de validación de los campos.

Los errores de autenticación por credenciales incorrectas se gestionan mediante el archivo `lang/es/auth.php`, utilizado por Laravel Fortify. Tanto cuando el usuario no existe como cuando la contraseña es incorrecta, se devuelve el mismo mensaje para evitar revelar información sobre las cuentas registradas.

### Traducciones de autenticación

Archivo: `lang/es/auth.php`

Define los mensajes utilizados por Laravel durante el proceso de autenticación:

- `failed`: mensaje mostrado cuando las credenciales no son correctas.
- `password`: mensaje relacionado con una contraseña incorrecta.
- `throttle`: mensaje mostrado cuando se supera el límite de solicitudes de autenticación.

El mensaje `failed` permite mantener una respuesta uniforme ante credenciales incorrectas, independientemente de si el usuario existe o no.

### AutenticarUsuarioAdministrativo

Archivo: `app/Actions/Auth/AutenticarUsuarioAdministrativo.php`

Centraliza la lógica de autenticación de los usuarios administrativos.

Responsabilidades:

1. Buscar el usuario administrativo mediante el nombre de usuario recibido.
2. Comprobar que el usuario exista y esté activo.
3. Verificar si tiene un bloqueo temporal vigente.
4. Reiniciar el contador cuando un bloqueo haya expirado.
5. Comprobar la contraseña recibida contra el hash almacenado.
6. Registrar los intentos fallidos cuando la contraseña es incorrecta.
7. Reiniciar el contador después de una autenticación exitosa.

La acción utiliza transacciones de base de datos y `lockForUpdate()` para coordinar las actualizaciones del contador de intentos y reducir problemas de concurrencia.

Los usuarios inexistentes, desactivados o bloqueados no pueden completar la autenticación.

### GestionarIntentosFallidos

Archivo: `app/Actions/Auth/GestionarIntentosFallidos.php`

Centraliza la lógica relacionada con los intentos fallidos y los bloqueos temporales.

Políticas implementadas:

- Cinco intentos fallidos consecutivos.
- Bloqueo temporal de 15 minutos.
- Reinicio del contador después de una autenticación exitosa.
- Posibilidad de realizar nuevos intentos cuando el bloqueo ha expirado.

### FortifyServiceProvider

Archivo: `app/Providers/FortifyServiceProvider.php`

Configura el comportamiento de Laravel Fortify.

Responsabilidades:

- Registrar `UsuarioAdministrativoLoginRequest` como implementación personalizada de `LoginRequest`.
- Configurar los límites de solicitudes de autenticación.
- Delegar el proceso de autenticación a `AutenticarUsuarioAdministrativo`.

Se aplican dos límites independientes:

- 15 solicitudes por minuto desde una misma dirección IP.
- 5 solicitudes por minuto por combinación de usuario e IP.

### Cierre de sesión mediante Laravel Fortify

Archivos de referencia:

- `vendor/laravel/fortify/src/Http/Controllers/AuthenticatedSessionController.php`
- `vendor/laravel/fortify/src/Http/Responses/LogoutResponse.php`

GymFlow utiliza el mecanismo de cierre de sesión proporcionado por Laravel Fortify, sin implementar un controlador personalizado para esta operación.

La ruta `POST /logout` utiliza el middleware `auth:web`, por lo que requiere una sesión autenticada.

El controlador de Fortify realiza las siguientes operaciones:

1. Cierra la autenticación mediante el guard correspondiente.
2. Invalida la sesión actual mediante `invalidate()`.
3. Regenera el token CSRF mediante `regenerateToken()`.
4. Devuelve la respuesta correspondiente a la solicitud.

Cuando la solicitud espera JSON, Fortify responde con HTTP `204 No Content`.

La navegación posterior hacia `/login` es responsabilidad del frontend mediante Vue Router.

### CambiarContrasenaRequest

Archivo: `app/Http/Requests/Auth/CambiarContrasenaRequest.php`

Valida los datos enviados para cambiar la contraseña del usuario autenticado.

Campos validados:

| Campo | Reglas |
|---|---|
| `contrasena_actual` | Obligatoria, de tipo texto y máximo 255 caracteres. |
| `contrasena_nueva` | Obligatoria, de tipo texto, máximo 255 caracteres y sujeta a la política de seguridad. Debe ser diferente de la contraseña actual. |
| `contrasena_nueva_confirmacion` | Obligatoria, de tipo texto y debe coincidir con la nueva contraseña. |

También proporciona mensajes personalizados en español para los errores de validación.

### PoliticaContrasena

Archivo: `app/Rules/PoliticaContrasena.php`

Implementa las condiciones de seguridad definidas para las nuevas contraseñas:

- Mínimo 8 caracteres.
- Al menos un número.
- Al menos un carácter especial distinto de un espacio en blanco.

La política se aplica a la nueva contraseña. La contraseña actual se verifica contra el hash almacenado y no se somete nuevamente a estas reglas.

### CambiarContrasenaUsuarioAdministrativo

Archivo: `app/Actions/UsuarioAdministrativo/CambiarContrasenaUsuarioAdministrativo.php`

Centraliza la operación de cambio de contraseña.

Responsabilidades:

1. Verificar que la contraseña actual coincida con la almacenada mediante el contrato `Hasher`.
2. Asignar la nueva contraseña al modelo.
3. Persistir el cambio mediante Eloquent. El cast `hashed` del modelo se encarga de aplicar el hashing.
4. Ejecutar `logoutOtherDevices()` para invalidar las demás sesiones autenticadas cuando vuelvan a realizar solicitudes.

La acción utiliza una transacción de base de datos para agrupar la actualización de la contraseña y la operación de invalidación de sesiones.

El método `logoutOtherDevices()` recibe la contraseña nueva porque, después de guardar el cambio, esta es la que coincide con el hash actualmente almacenado.

### CambiarContrasenaController

Archivo: `app/Http/Controllers/CambiarContrasenaController.php`

Gestiona la solicitud HTTP para cambiar la contraseña del usuario autenticado.

Responsabilidades:

1. Obtener el usuario autenticado desde la solicitud.
2. Ejecutar la acción `CambiarContrasenaUsuarioAdministrativo`.
3. Cerrar la sesión actual mediante el guard `web`.
4. Invalidar la sesión actual y regenerar el token CSRF cuando la solicitud dispone de una sesión.
5. Devolver una respuesta JSON indicando que la contraseña se actualizó correctamente.

La operación devuelve HTTP `200 OK` cuando el cambio se realiza correctamente.

### VerificarExpiracionSesion

Archivo: `app/Http/Middleware/VerificarExpiracionSesion.php`

Controla la expiración de las sesiones por inactividad.

Funcionamiento:

1. Comprueba si existe un usuario autenticado mediante el guard `web` y si la solicitud dispone de una sesión.
2. Recupera el valor `ultima_actividad` de la sesión.
3. Obtiene el tiempo máximo de inactividad permitido a partir de `config('session.lifetime')`.
4. Comprueba si han transcurrido 30 minutos o más desde la última actividad registrada.
5. Si la sesión expiró, cierra la autenticación, invalida la sesión y regenera el token CSRF.
6. Rechaza la solicitud con HTTP `401 Unauthorized`.
7. Si la sesión continúa vigente, actualiza `ultima_actividad`.

La comprobación de disponibilidad de sesión evita intentar acceder al almacén de sesiones en solicitudes que no lo tienen asociado.

### AuthenticateSession

Middleware nativo de Laravel, habilitado mediante `authenticateSessions()` en `bootstrap/app.php`.

Verifica que el hash de contraseña asociado a una sesión autenticada coincida con el hash actual del usuario. Si detecta una diferencia, invalida la autenticación de esa sesión.

GymFlow utiliza este mecanismo junto con `logoutOtherDevices()` para que las sesiones anteriores detecten el cambio de contraseña cuando vuelvan a realizar solicitudes.

## 4. Flujo de autenticación

GymFlow utiliza autenticación SPA mediante sesiones y cookies, integrando Laravel Fortify y Laravel Sanctum.

### Inicio de sesión

El proceso sigue este orden:

1. Vue solicita `GET /sanctum/csrf-cookie`.
2. Laravel genera las cookies necesarias para la sesión y la protección CSRF.
3. Vue envía `POST /login` con el usuario y la contraseña.
4. Laravel Fortify recibe la solicitud y utiliza `UsuarioAdministrativoLoginRequest` para validar los datos.
5. Fortify delega la autenticación a `AutenticarUsuarioAdministrativo`.
6. La acción comprueba la existencia, el estado, el bloqueo temporal y la contraseña del usuario.
7. Si las credenciales son correctas, Laravel establece la sesión autenticada.
8. Vue puede consultar `GET /api/user` para recuperar los datos del usuario autenticado.

Cuando las credenciales no son correctas, Fortify devuelve el error de autenticación definido en `lang/es/auth.php`.

### Rutas de autenticación

Las rutas utilizadas en el proceso de autenticación se identifican mediante los siguientes nombres:

| Método | Endpoint | Nombre de ruta | Descripción |
|---|---|---|---|
| GET | `/sanctum/csrf-cookie` | Ruta de Sanctum | Obtención de la cookie CSRF. |
| POST | `/login` | `login.store` | Inicio de sesión. |
| POST | `/logout` | `logout` | Cierre de sesión. |
| GET | `/api/user` | `user.show` | Consulta del usuario autenticado. |
| PUT | `/api/usuario/contrasena` | `usuario.contrasena.update` | Cambio de contraseña. |
| GET | `/panel` | `panel.index` | Acceso al panel administrativo de prueba. |

Las rutas de inicio y cierre de sesión son proporcionadas por Laravel Fortify. La obtención de la cookie CSRF corresponde a Laravel Sanctum.

Las rutas API `user.show` y `usuario.contrasena.update` están protegidas mediante `auth:sanctum` y `usuario.activo`.

La ruta `panel.index` utiliza el middleware `auth:web`.

### Protección de rutas

Las rutas que requieren autenticación utilizan los mecanismos de Laravel correspondientes.

Para las rutas API se utiliza:

`auth:sanctum`

Además, las rutas API del grupo administrativo utilizan el middleware `usuario.activo`, que impide el acceso cuando la cuenta ha sido desactivada.

La ruta `GET /api/user` permite consultar los datos del usuario autenticado.

### Cierre de sesión

El proceso de cierre de sesión sigue este orden:

1. El usuario selecciona la opción de cerrar sesión en GymFlow.
2. Vue envía una solicitud `POST /logout` mediante Axios.
3. Laravel verifica la autenticación mediante el middleware `auth:web`.
4. Fortify cierra la autenticación del usuario.
5. Laravel invalida la sesión actual y regenera el token CSRF.
6. Fortify devuelve una respuesta HTTP `204 No Content` cuando la solicitud espera JSON.
7. Vue recibe la respuesta satisfactoria y utiliza Vue Router para redirigir al usuario a `/login`.

Después del cierre de sesión, las solicitudes a rutas protegidas deben ser rechazadas mientras no exista una nueva autenticación.

### Cambio de contraseña

La ruta `PUT /api/usuario/contrasena` está protegida mediante `auth:sanctum` y `usuario.activo`. Permite al usuario administrativo autenticado cambiar su propia contraseña, independientemente de si tiene el rol `dueno` o `empleado`.

El proceso sigue este orden:

1. El usuario accede a la opción de cambio de contraseña.
2. El frontend presenta los campos de contraseña actual, nueva contraseña y confirmación.
3. Vue envía la solicitud `PUT /api/usuario/contrasena`.
4. `CambiarContrasenaRequest` valida los campos y aplica la política de seguridad a la nueva contraseña.
5. `CambiarContrasenaUsuarioAdministrativo` verifica la contraseña actual.
6. La acción actualiza la contraseña mediante Eloquent; el cast `hashed` almacena el hash.
7. Se ejecuta `logoutOtherDevices()` para provocar la invalidación de las demás sesiones cuando vuelvan a realizar solicitudes.
8. El controlador cierra la sesión actual, invalida sus datos y regenera el token CSRF cuando existe una sesión disponible.
9. El backend devuelve HTTP `200 OK` con un mensaje de confirmación.
10. El frontend debe redirigir al usuario a `/login` para que se autentique nuevamente.

Si la contraseña actual es incorrecta, la nueva contraseña incumple la política o la confirmación no coincide, la solicitud se rechaza y la contraseña almacenada permanece sin cambios.

La invalidación de las sesiones y la exigencia de una nueva autenticación después del cambio de contraseña constituyen una decisión adicional de seguridad adoptada para GymFlow; no se presentan como una condición explícita del requerimiento funcional original.

#### Ejemplo de solicitud API

**Método:** `PUT`

**Endpoint:** `/api/usuario/contrasena`

**Autorización:** requiere una sesión autenticada mediante Laravel Sanctum y una cuenta administrativa activa.

**Encabezados relevantes:**

```http
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: {token_csrf}
```

**Body:**

```json
{
    "contrasena_actual": "ContraseñaActual123!",
    "contrasena_nueva": "NuevaContraseña456!",
    "contrasena_nueva_confirmacion": "NuevaContraseña456!"
}
```

**Respuesta exitosa — HTTP 200 OK:**

```json
{
    "mensaje": "La contraseña se ha actualizado correctamente."
}
```

**Respuesta de validación — HTTP 422 Unprocessable Content:**

Se devuelve cuando la contraseña actual es incorrecta, la nueva contraseña incumple la política de seguridad o la confirmación no coincide.

La respuesta contiene los errores asociados a los campos que no superaron la validación.

**Importante:** después de una actualización exitosa, la sesión actual queda invalidada. El usuario debe solicitar una nueva cookie CSRF e iniciar sesión nuevamente con la nueva contraseña.

Los valores del ejemplo son ilustrativos y no deben utilizarse como credenciales reales.

## 5. Reglas de seguridad

### Intentos fallidos

| Parámetro | Política |
|---|---|
| Intentos permitidos | 5 |
| Duración del bloqueo | 15 minutos |
| Reinicio del contador | Después de una autenticación exitosa |
| Usuario desactivado | No puede autenticarse |
| Usuario bloqueado | No puede autenticarse mientras el bloqueo esté vigente |

### Limitación de solicitudes

Se implementaron dos límites complementarios:

| Alcance | Límite |
|---|---|
| Por dirección IP | 15 solicitudes por minuto |
| Por usuario e IP | 5 solicitudes por minuto |

Ambos límites se aplican al proceso de autenticación y son independientes del bloqueo temporal por intentos fallidos.

### Política de contraseñas

La política se aplica a las nuevas contraseñas:

| Condición | Requisito |
|---|---|
| Longitud mínima | 8 caracteres |
| Número | Al menos uno |
| Carácter especial | Al menos uno, distinto de un espacio en blanco |
| Longitud máxima | 255 caracteres |
| Diferencia respecto a la actual | La nueva contraseña debe ser diferente |
| Confirmación | Debe coincidir con la nueva contraseña |
| Almacenamiento | Mediante hashing; nunca en texto plano |

No se exige una combinación específica de letras mayúsculas y minúsculas.

### Protección CSRF

Las solicitudes del frontend utilizan cookies y el encabezado `X-XSRF-TOKEN`.

Axios se configura para enviar credenciales y gestionar automáticamente el token CSRF.

Después del cierre de sesión y del cambio de contraseña, Laravel regenera el token CSRF cuando invalida la sesión actual.

### Expiración de sesiones

- Duración máxima de inactividad: 30 minutos, de acuerdo con la configuración `SESSION_LIFETIME=30`.
- Cada solicitud procesada con una sesión autenticada válida actualiza `ultima_actividad`.
- La expiración se comprueba en los grupos de middleware `web` y `api`.
- Al alcanzar el tiempo máximo de inactividad, Laravel cierra la autenticación, invalida la sesión y regenera el token CSRF.
- La solicitud que detecta la expiración se rechaza con HTTP `401 Unauthorized`.

### Cierre e invalidación de sesiones

- La ruta de cierre de sesión utiliza el método HTTP `POST`.
- Requiere autenticación mediante el guard `web`.
- La sesión autenticada se invalida al cerrar sesión.
- Se regenera el token CSRF.
- El backend responde con HTTP `204 No Content` para solicitudes JSON.
- El frontend redirige al usuario a `/login` después de recibir una respuesta satisfactoria.
- Las rutas protegidas rechazan solicitudes posteriores sin autenticación.

Después de cambiar la contraseña:

- Se utiliza `logoutOtherDevices()` para invalidar las demás sesiones autenticadas.
- `AuthenticateSession` detecta el hash desactualizado cuando una sesión anterior realiza una nueva solicitud.
- La sesión actual se cierra e invalida desde el controlador.
- El usuario debe autenticarse nuevamente con la nueva contraseña.

La invalidación de otras sesiones no implica necesariamente la eliminación inmediata de sus registros del almacén de sesiones. El middleware detecta la discrepancia cuando esas sesiones vuelven a realizar solicitudes.

## 6. Configuración de la integración

### Laravel Sanctum

Se utiliza `statefulApi()` en `bootstrap/app.php` para permitir la autenticación mediante cookies y sesiones en solicitudes API provenientes del frontend.

También se habilita `authenticateSessions()` para incorporar la verificación de sesiones autenticadas.

Se configuró el dominio del frontend en `SANCTUM_STATEFUL_DOMAINS`.

### CORS

Archivo: `config/cors.php`

La configuración permite solicitudes desde el origen del frontend:

`http://gymflow.test:8080`

Se habilitó `supports_credentials` para permitir el intercambio de cookies.

Las rutas contempladas incluyen:

- `api/*`
- `sanctum/csrf-cookie`
- `login`
- `logout`

### Variables de entorno

Configuración relevante de desarrollo:

```env
SESSION_DRIVER=database
SESSION_LIFETIME=30
SANCTUM_STATEFUL_DOMAINS=gymflow.test:8080
```

En el entorno de pruebas:

```env
SESSION_DRIVER=array
SESSION_LIFETIME=30
SANCTUM_STATEFUL_DOMAINS=gymflow.test:8080
```

No se deben incluir secretos, contraseñas ni claves privadas en este documento.

### Frontend

El frontend utiliza Axios mediante una instancia centralizada en `src/services/api.ts`.

Configuración de la dirección del backend:

```env
VUE_APP_API_URL=http://gymflow.test
```

El servidor de desarrollo Vue CLI utiliza:

`http://gymflow.test:8080`

El backend Laravel utiliza:

`http://gymflow.test`

Ambos comparten hostname para facilitar el manejo de cookies durante el desarrollo local.

### Vue Router

El frontend utiliza Vue Router para gestionar la navegación entre las vistas de la aplicación.

La instancia del enrutador se registra en `main.ts` y las rutas se definen en `src/router/index.ts`.

Después de cerrar sesión correctamente, el frontend utiliza `router.push('/login')` para navegar hacia la vista de inicio de sesión sin recargar toda la aplicación.

Después de cambiar la contraseña, debe realizar la misma navegación porque la sesión actual se cierra y el usuario debe autenticarse nuevamente.

## 7. Pruebas automatizadas

Se implementaron pruebas de autenticación y sesiones mediante PHPUnit.

### Pruebas de autenticación

Archivo: `tests/Feature/Auth/UsuarioAdministrativoLoginTest.php`

Se comprueban los siguientes escenarios:

- Rechazo de credenciales vacías.
- Validación de longitud del usuario y contraseña.
- Autenticación exitosa con credenciales correctas.
- Incremento de intentos fallidos cuando la contraseña es incorrecta.
- Bloqueo después de cinco intentos fallidos.
- Rechazo de usuarios bloqueados, incluso cuando utilizan la contraseña correcta.
- Reintento después de expirar el bloqueo.
- Rechazo de usuarios desactivados e inexistentes.
- Uso del mismo mensaje de error para credenciales incorrectas y usuarios inexistentes.
- Limitación de solicitudes por IP.
- Limitación de solicitudes por usuario e IP.
- Duración exacta del bloqueo.

### Pruebas de cierre de sesión

Archivo: `tests/Feature/Auth/UsuarioAdministrativoLogoutTest.php`

Se comprueban los siguientes escenarios:

- Cierre de sesión exitoso de un usuario autenticado.
- Rechazo del acceso a rutas protegidas después del cierre de sesión.
- Rechazo de solicitudes de cierre de sesión sin autenticación.
- Invalidación del identificador de la sesión anterior.

### Pruebas de sesiones

Archivo: `tests/Feature/Auth/UsuarioAdministrativoSesionTest.php`

Se comprueban:

- Duración configurada de 30 minutos.
- Expiración después de 30 minutos de inactividad.
- Renovación del tiempo mediante actividad.
- Expiración en el límite exacto.
- Invalidación de la sesión.
- Actualización de actividad mediante solicitudes API.
- Renovación mediante solicitudes API.
- Expiración mediante solicitudes API.

### Pruebas de cambio de contraseña

Archivo: `tests/Feature/Auth/CambiarContrasenaTest.php`

Se comprueban los siguientes escenarios:

1. Un usuario autenticado puede cambiar su contraseña.
2. Un usuario con rol `empleado` también puede cambiar su contraseña.
3. No se permite el cambio cuando la contraseña actual es incorrecta.
4. Se rechazan nuevas contraseñas que incumplen la política de seguridad.
5. Se rechaza el cambio cuando la confirmación no coincide.
6. Un usuario no autenticado no puede cambiar su contraseña.
7. La nueva contraseña se almacena mediante hashing.
8. La nueva contraseña permite autenticarse y la anterior deja de funcionar.
9. Una sesión que conserva un hash de contraseña anterior es rechazada por `AuthenticateSession`.

La prueba de invalidación de sesiones anteriores comprueba el comportamiento del middleware ante un hash desactualizado mediante una sesión simulada; no representa una prueba de integración con dos navegadores independientes.

### Pruebas de verificación del estado del usuario

Archivo: `tests/Feature/Auth/VerificarUsuarioActivoTest.php`

Se comprueban los siguientes escenarios:

- Un usuario activo puede acceder a rutas protegidas.
- Un usuario inactivo no puede acceder a rutas protegidas.
- Una sesión autenticada pierde el acceso cuando la cuenta es desactivada.

### Resultado de las pruebas

Última ejecución completa del módulo de autenticación documentada:

```text
Tests: 38 passed (171 assertions)
```

Para ejecutar exclusivamente las pruebas del módulo Auth:

```bash
herd php artisan test tests/Feature/Auth
```

Para ejecutar toda la suite de pruebas del backend:

```bash
herd php artisan test
```

Cada nuevo requerimiento funcional deberá contar con sus respectivas pruebas antes de considerarse terminado.

## 8. Problemas encontrados y soluciones

### Error 419 -- CSRF Token Mismatch

**Problema:** Laravel rechazaba la solicitud `POST /login` porque el navegador no enviaba correctamente las cookies y el encabezado CSRF.

**Causa identificada:** Vue y Laravel utilizaban hostnames diferentes (`localhost` y `gymflow.test`), lo que dificultaba el manejo de las cookies desde Axios.

**Solución:** se configuró Vue CLI para utilizar `gymflow.test` en el puerto 8080, conservando Laravel en el mismo hostname y puerto predeterminado.

También se ajustaron CORS y los dominios stateful de Sanctum.

### Error al acceder a la sesión desde solicitudes API

**Problema:** el middleware de expiración generaba `Session store not set on request`.

**Causa:** el middleware intentaba acceder a la sesión en solicitudes donde no había un almacén de sesión asociado.

**Solución:** se agregó la comprobación `$request->hasSession()` junto con la verificación de autenticación antes de acceder a los datos de sesión.

También se configuró `SANCTUM_STATEFUL_DOMAINS=gymflow.test:8080` en `.env.testing` para que las pruebas de solicitudes API provenientes del frontend se procesaran como solicitudes stateful.

### Diferencias entre Vue CLI y Vite

**Problema:** TypeScript no reconocía `import.meta.env`.

**Causa:** el proyecto creado utiliza Vue CLI y no Vite.

**Solución:** se utilizó `process.env.VUE_APP_API_URL`, que corresponde al mecanismo de variables de entorno de Vue CLI.

### Guard predeterminado en pruebas de autenticación

**Problema:** durante solicitudes consecutivas de una prueba, `AuthenticateSession` intentaba utilizar `viaRemember()` sobre un `RequestGuard`, que no implementa ese método.

**Causa:** Sanctum podía establecer su guard como predeterminado durante una solicitud API, afectando la siguiente solicitud ejecutada dentro de la misma prueba.

**Solución:** se utilizó `Auth::shouldUse('web')` en la prueba correspondiente para restablecer el guard predeterminado antes de realizar las siguientes solicitudes.

## 9. Consideraciones para producción

La configuración de desarrollo local no debe trasladarse directamente a producción.

Antes del despliegue se deben revisar:

- Uso de HTTPS.
- Dominios stateful de Sanctum.
- Orígenes permitidos en CORS.
- Configuración de cookies seguras y de dominio.
- Almacenamiento compartido y persistente para los limitadores de solicitudes.
- Configuración de proxies de confianza.
- Variables de entorno y credenciales de producción.

## 10. Pruebas manuales con Postman

El módulo de autenticación cuenta con una colección de Postman que permite ejecutar manualmente las operaciones de autenticación y verificar el comportamiento de las sesiones.

La colección se organiza dentro de la carpeta `00 - Autenticación` e incluye las siguientes solicitudes:

| Método | Endpoint | Operación |
|---|---|---|
| GET | `/sanctum/csrf-cookie` | Obtener cookie CSRF. |
| POST | `/login` | Iniciar sesión. |
| GET | `/panel` | Verificar sesión. |
| POST | `/logout` | Cerrar sesión. |
| PUT | `/api/usuario/contrasena` | Cambiar contraseña. |

### Flujo recomendado de pruebas

1. Obtener la cookie CSRF.
2. Iniciar sesión con las credenciales de un usuario administrativo.
3. Verificar el acceso al panel administrativo.
4. Ejecutar las operaciones que requieren autenticación.
5. Cerrar sesión y comprobar que el acceso al panel sea rechazado.

### Prueba de cambio de contraseña

Para verificar el cambio de contraseña:

1. Iniciar sesión con un usuario administrativo.
2. Ejecutar `PUT /api/usuario/contrasena` con la contraseña actual, la nueva contraseña y su confirmación.
3. Comprobar que el backend responda con HTTP `200 OK`.
4. Verificar que la respuesta contenga el mensaje de confirmación.
5. Comprobar que la sesión anterior ya no permita acceder al panel.
6. Obtener una nueva cookie CSRF.
7. Iniciar sesión utilizando la nueva contraseña.
8. Comprobar que la autenticación sea exitosa.

La colección incluye pruebas automáticas en la pestaña `After response` para verificar los códigos HTTP y la estructura de las respuestas.

### Configuración de Postman

La colección de Postman se encuentra en el directorio `postman/` del repositorio.