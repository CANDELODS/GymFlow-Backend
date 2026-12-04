# GymFlow - Colección Postman

Esta carpeta contiene la colección de Postman para probar los endpoints de la API REST de **GymFlow**, el sistema de gestión de gimnasios desarrollado con Laravel 13.

La colección permite realizar pruebas sobre los módulos de autenticación, usuarios administrativos, tipos de membresía, clientes, membresías adquiridas y resumen general del gimnasio. Incluye scripts de pre-solicitud y pruebas automatizadas para validar las respuestas de la API y facilitar la reutilización de los datos generados durante la ejecución.

## Contenido

| Archivo | Descripción |
|---|---|
| `GymFlow.postman_collection.json` | Colección de Postman con las solicitudes, variables y scripts para probar la API. |
| `README.md` | Documentación para configurar y utilizar la colección. |

## Módulos incluidos

La colección está organizada en seis módulos:

### 00 - Autenticación

Contiene las solicitudes relacionadas con la autenticación y la gestión de sesiones:

- Obtener cookie CSRF.
- Iniciar sesión.
- Verificar sesión.
- Cerrar sesión.
- Cambiar contraseña.

Utiliza autenticación basada en sesiones y cookies, con protección CSRF mediante Laravel Sanctum.

### 01 - Usuarios administrativos

Permite administrar las cuentas de los usuarios administrativos:

- Registrar usuario administrativo.
- Obtener usuarios administrativos.
- Buscar usuarios administrativos.
- Actualizar usuario administrativo.
- Cambiar estado de usuario administrativo.

Las operaciones requieren una sesión autenticada con permisos de propietario (`dueno`).

### 02 - Tipos de membresía

Contiene las operaciones para administrar los tipos de membresía disponibles:

- Registrar tipo de membresía.
- Obtener tipos de membresía.
- Buscar tipo de membresía.
- Actualizar tipo de membresía.
- Cambiar estado de tipo de membresía.

Las operaciones requieren una sesión autenticada con rol de propietario (`dueno`) o empleado (`empleado`).

### 03 - Clientes

Permite administrar los clientes registrados en el sistema:

- Registrar cliente.
- Registrar cliente con membresía.
- Obtener clientes.
- Consultar membresías de un cliente.
- Actualizar cliente.
- Cambiar estado de cliente.

Las operaciones requieren una sesión autenticada con rol de propietario (`dueno`) o empleado (`empleado`).

### 04 - Membresías adquiridas

Contiene las operaciones para administrar las membresías adquiridas por los clientes:

- Registrar membresía adquirida.
- Actualizar membresía adquirida.

El registro está permitido para los roles `dueno` y `empleado`, mientras que la actualización está restringida al propietario (`dueno`).

La consulta de las membresías de un cliente se encuentra en el módulo **03 - Clientes**.

### 05 - Resumen

Permite consultar los indicadores generales del gimnasio durante un período determinado:

- Obtener resumen general.

La consulta requiere una sesión autenticada con rol de propietario (`dueno`) o empleado (`empleado`).

## Configuración

### 1. Importar la colección

1. Abrir Postman.
2. Seleccionar la opción **Import**.
3. Seleccionar el archivo `GymFlow.postman_collection.json`.
4. Verificar que la colección aparezca en el panel lateral.

### 2. Configurar las variables de colección

Seleccionar la colección, ingresar a la pestaña **Variables** y configurar los siguientes valores:

| Variable | Descripción |
|---|---|
| `base_url` | URL base del backend. Ejemplo: `http://gymflow.test`. |
| `origin_url` | Origen permitido por Sanctum, según la configuración CORS del proyecto. |
| `referer_url` | URL de referencia permitida por Sanctum. Normalmente termina en `/`. |
| `usuario_dueno` | Nombre de usuario de un propietario existente. |
| `password_dueno` | Contraseña del propietario. |
| `password2_dueno` | Nueva contraseña que se utilizará en la solicitud de cambio de contraseña. |
| `password_empleado_nuevo` | Contraseña que se asignará al usuario empleado de prueba. |

Las demás variables son administradas automáticamente por los scripts de la colección.

**Importante:** las credenciales deben corresponder a un usuario propietario existente en la base de datos.

## Automatización de la colección

La colección utiliza variables y scripts de Postman para reducir la configuración manual y permitir que las solicitudes reutilicen información generada por operaciones anteriores.

### Variables generadas automáticamente

Entre las variables administradas por los scripts se encuentran:

| Variable | Propósito |
|---|---|
| `sufijo_prueba` | Identificador único utilizado para generar datos de prueba. |
| `fecha_hoy` | Fecha actual. |
| `fecha_inicio_resumen` | Primer día del mes actual. |
| `fecha_fin_resumen` | Fecha actual. |
| `usuario_empleado_nuevo` | Nombre de usuario generado para el empleado de prueba. |
| `usuario_empleado_actualizado` | Nombre utilizado al actualizar el usuario de prueba. |
| `documento_cliente_demo` | Documento generado para el cliente de prueba. |
| `telefono_cliente_demo` | Teléfono generado para el cliente de prueba. |
| `documento_cliente_membresia_demo` | Documento generado para el cliente registrado con membresía. |
| `telefono_cliente_membresia_demo` | Teléfono generado para el cliente registrado con membresía. |
| `nombre_tipo_membresia_demo` | Nombre generado para el tipo de membresía de prueba. |
| `nombre_tipo_membresia_actualizado` | Nombre utilizado al actualizar el tipo de membresía. |

### Identificadores reutilizables

Las solicitudes de creación almacenan automáticamente los identificadores devueltos por la API en variables de colección:

| Variable | Se genera al ejecutar |
|---|---|
| `id_usuario_administrativo_registrado` | Registrar Usuario Administrativo. |
| `id_tipo_membresia_registrado` | Registrar Tipo de Membresía. |
| `id_cliente_registrado` | Registrar Cliente o Registrar Cliente con Membresía. |
| `id_membresia_adquirida_registrada` | Registrar Membresía Adquirida. |

Estos identificadores se utilizan en las solicitudes posteriores para consultar, actualizar o cambiar el estado de los registros, evitando tener que ingresar manualmente sus valores.

Algunas solicitudes incluyen validaciones previas que impiden su ejecución cuando no se ha generado el identificador requerido.

## Flujo recomendado de ejecución

Para garantizar que las solicitudes cuenten con los datos y la sesión necesarios, se recomienda seguir este orden:

### 1. Autenticación

1. Obtener Cookie CSRF.
2. Iniciar Sesión.
3. Verificar Sesión.

### 2. Usuarios administrativos

Ejecutar las solicitudes del módulo según la necesidad de las pruebas. Para las operaciones de actualización y cambio de estado, primero debe registrarse el usuario administrativo.

### 3. Tipos de membresía

1. Registrar Tipo de Membresía.
2. Obtener Tipos de Membresía.
3. Buscar Tipo de Membresía.
4. Actualizar Tipo de Membresía.
5. Cambiar Estado de Tipo de Membresía.

El registro genera el identificador que utilizan las demás solicitudes del módulo y las operaciones que requieren un tipo de membresía existente.

### 4. Clientes

Se pueden probar los dos flujos de registro:

- **Registrar Cliente:** crea un cliente sin registrar una membresía en la misma operación.
- **Registrar Cliente con Membresía:** crea el cliente y registra su primera membresía utilizando un tipo de membresía previamente registrado.

Después del registro, se pueden ejecutar las solicitudes de consulta, búsqueda de membresías, actualización y cambio de estado.

### 5. Membresías adquiridas

1. Registrar Membresía Adquirida.
2. Actualizar Membresía Adquirida.

Para registrar una membresía adquirida de forma independiente, deben existir previamente un cliente y un tipo de membresía. La actualización requiere el identificador generado durante el registro.

### 6. Resumen

Ejecutar **Obtener Resumen General** para consultar los indicadores del gimnasio correspondientes al período generado automáticamente.

### 7. Cerrar sesión

Al finalizar las pruebas, ejecutar **Cerrar Sesión** para finalizar la sesión autenticada.

**Consideración:** no se recomienda ejecutar toda la colección de una sola vez mediante Collection Runner, ya que las operaciones de cierre de sesión y cambio de contraseña requieren un manejo particular. Es preferible ejecutar las solicitudes de forma secuencial y controlar manualmente estas operaciones.

## Cambio de contraseña

La solicitud **Cambiar Contraseña** permite actualizar la contraseña del usuario autenticado.

Para utilizarla:

1. Iniciar sesión con las credenciales actuales.
2. Configurar `password2_dueno` con la nueva contraseña.
3. Ejecutar la solicitud **Cambiar Contraseña**.
4. Si la actualización fue exitosa, copiar el valor de `password2_dueno` en `password_dueno`.
5. Utilizar la nueva contraseña en los siguientes inicios de sesión.

Esto evita que la colección intente autenticarse posteriormente con una contraseña desactualizada.

## Pruebas automatizadas

Las solicitudes incluyen scripts de prueba que permiten validar automáticamente aspectos como:

- Códigos de estado HTTP.
- Estructura y atributos de las respuestas JSON.
- Mensajes de confirmación.
- Integridad de los datos devueltos.
- Información de paginación.
- Relaciones cargadas en las respuestas.
- Ausencia de información sensible, como contraseñas.
- Correspondencia entre los datos enviados y los datos registrados.

Los resultados se pueden consultar en la sección **Test Results** de cada solicitud después de ejecutarla.

## Consideraciones

- La API debe estar ejecutándose y disponible en la URL configurada en `base_url`.
- La base de datos debe contar con un usuario propietario válido para iniciar sesión.
- Las operaciones protegidas requieren una sesión autenticada.
- Las solicitudes que dependen de registros anteriores deben ejecutarse después de sus respectivas operaciones de creación.
- Los datos de prueba se generan automáticamente utilizando un sufijo único para reducir conflictos entre ejecuciones.
- Las variables de colección contienen información temporal de las pruebas y pueden cambiar durante su ejecución.
- Se recomienda utilizar un entorno de desarrollo o pruebas, no producción, para ejecutar esta colección.

---

**GymFlow - API REST**

Colección de Postman para la validación y prueba de los servicios del sistema de gestión de gimnasios.