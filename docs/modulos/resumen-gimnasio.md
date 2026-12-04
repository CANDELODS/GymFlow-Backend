# Módulo de consulta del resumen general del gimnasio -- GymFlow

## 1. Objetivo y alcance

El módulo de consulta del resumen general del gimnasio permite obtener indicadores administrativos relacionados con el estado de las membresías de los clientes y el comportamiento comercial del negocio durante un período determinado.

La consulta proporciona información sobre la cantidad de membresías activas, próximas a vencer y vencidas, así como la cantidad de clientes que no cuentan con una membresía vigente.

Para los indicadores relacionados con el estado de las membresías, el sistema considera únicamente la última membresía adquirida de cada cliente. Esta regla evita contabilizar varias veces a un mismo cliente y garantiza que su clasificación corresponda a su adquisición más reciente.

La consulta también incluye a los clientes deshabilitados, ya que su estado administrativo no los excluye de los indicadores generales del gimnasio.

Adicionalmente, el módulo permite consultar los ingresos generados por las membresías y la cantidad de adquisiciones realizadas durante un período personalizado. Estos indicadores utilizan la fecha de inicio de cada membresía adquirida como referencia temporal, de manera que las correcciones realizadas mediante el módulo de actualización de membresías adquiridas (RF15) se reflejen en el período correspondiente.

Cuando no se proporcionan fechas, el sistema utiliza automáticamente el mes actual como período de consulta. También permite consultar períodos personalizados mediante una fecha inicial y una fecha final.

El acceso al módulo está disponible para usuarios administrativos con rol Dueño o Empleado.

### Funcionalidades implementadas

- Consulta general de indicadores administrativos del gimnasio.
- Consulta de la cantidad de membresías activas.
- Consulta de la cantidad de membresías próximas a vencer.
- Consulta de la cantidad de membresías vencidas.
- Consulta de la cantidad de clientes sin membresía vigente.
- Clasificación de los clientes utilizando únicamente su última membresía adquirida.
- Inclusión de clientes deshabilitados en los indicadores generales.
- Consulta de los ingresos generados por las membresías durante un período.
- Consulta de la cantidad de membresías vendidas durante un período.
- Consideración individual de cada adquisición, incluyendo las renovaciones de un mismo cliente.
- Utilización de `fecha_inicio` como referencia para determinar el período al que pertenece cada adquisición.
- Actualización de los indicadores comerciales cuando se corrige la fecha de inicio de una membresía adquirida.
- Utilización automática del mes actual cuando no se especifica un período.
- Consulta mediante períodos personalizados.
- Validación de las fechas recibidas y del orden cronológico del período.
- Protección de la consulta mediante autenticación y verificación del estado de la cuenta.
- Acceso permitido a usuarios administrativos con rol `dueno` o `empleado`.

## 2. Tecnologías utilizadas

| Tecnología | Responsabilidad |
|---|---|
| Laravel 13 | Backend y gestión de solicitudes. |
| Laravel Sanctum | Autenticación de solicitudes API. |
| MySQL 8 | Almacenamiento y consulta de la información utilizada para calcular los indicadores. |
| PHPUnit | Pruebas automatizadas. |
| Carbon | Manipulación de fechas y determinación de períodos. |

## 3. Componentes y responsabilidades

### Cliente

Archivo: `app/Models/Cliente.php`

Representa el modelo asociado a la tabla `cliente`.

Para el módulo de resumen, proporciona la relación `ultimaMembresiaAdquirida()`, que permite obtener la adquisición más reciente de cada cliente.

La relación utiliza los siguientes criterios:

- `fecha_inicio`: criterio principal para determinar la última adquisición.
- `created_at`: criterio secundario para resolver adquisiciones con la misma fecha de inicio.
- `id_membresia_adquirida`: criterio adicional para resolver posibles coincidencias.

La utilización de esta relación permite clasificar a cada cliente según su última adquisición, evitando que las membresías anteriores alteren los indicadores de estado.

El estado de activación del cliente no se utiliza como criterio de exclusión para esta consulta. Por lo tanto, los clientes activos y deshabilitados participan en los indicadores generales.

### ConsultarResumenRequest

Archivo: `app/Http/Requests/Resumen/ConsultarResumenRequest.php`

Valida y autoriza las solicitudes de consulta del resumen general del gimnasio.

**Autorización:**

Permite realizar la operación a usuarios autenticados con rol `dueno` o `empleado`.

**Campos validados:**

| Campo | Reglas |
|---|---|
| `fecha_inicio` | Opcional; cuando se envía, debe cumplir el formato `Y-m-d` y no puede ser posterior a `fecha_fin`. |
| `fecha_fin` | Opcional; cuando se envía, debe cumplir el formato `Y-m-d` y no puede ser anterior a `fecha_inicio`. |

El Request permite omitir ambas fechas para utilizar el período predeterminado. Sin embargo, cuando se envía una de ellas, la otra también es obligatoria.

También proporciona mensajes de validación personalizados en español y nombres descriptivos para los atributos.

### ConsultarResumenGimnasio

Archivo: `app/Actions/Resumen/ConsultarResumenGimnasio.php`

Centraliza la lógica de consulta y cálculo de los indicadores generales del gimnasio.

Recibe los filtros de período previamente validados y ejecuta las consultas necesarias para obtener los resultados.

**Responsabilidades principales:**

1. Recibir las fechas del período previamente validadas.
2. Determinar el período de consulta. Cuando no se proporcionan fechas, utiliza el primer y último día del mes actual.
3. Obtener las fechas de referencia para clasificar las membresías.
4. Consultar la última membresía adquirida de cada cliente para determinar los indicadores de estado.
5. Calcular la cantidad de membresías activas.
6. Calcular la cantidad de membresías próximas a vencer.
7. Calcular la cantidad de membresías vencidas.
8. Calcular la cantidad de clientes sin membresía vigente, incluyendo aquellos que nunca han adquirido una membresía.
9. Incluir a los clientes deshabilitados en los indicadores de estado.
10. Consultar las adquisiciones cuya fecha de inicio pertenece al período solicitado.
11. Calcular los ingresos mediante la suma de los valores pagados de las adquisiciones correspondientes al período.
12. Calcular la cantidad de membresías vendidas mediante el conteo de las adquisiciones del período.
13. Devolver los indicadores calculados junto con las fechas del período consultado.

La clasificación de los indicadores de estado se realiza considerando únicamente la última adquisición de cada cliente. En cambio, los indicadores comerciales utilizan todas las adquisiciones del período, independientemente de que pertenezcan a un mismo cliente.

La Action utiliza `fecha_inicio` como referencia temporal para los ingresos y las membresías vendidas. Por esta razón, una modificación de esta fecha mediante RF15 cambia el período al que pertenece la adquisición.

Los cálculos económicos utilizan los valores almacenados en la base de datos y presentan los ingresos con dos posiciones decimales.

Cuando no existen adquisiciones dentro del período, los indicadores de ingresos y membresías vendidas devuelven cero.

### ResumenController

Archivo: `app/Http/Controllers/ResumenController.php`

Coordina las solicitudes HTTP relacionadas con la consulta del resumen general del gimnasio.

Implementa el método `index()`.

**Responsabilidades:**

1. Recibir la solicitud mediante `ConsultarResumenRequest`.
2. Obtener los parámetros de consulta previamente validados.
3. Ejecutar la acción `ConsultarResumenGimnasio`.
4. Transformar el resultado mediante `ResumenGimnasioResource`.
5. Devolver una respuesta JSON con HTTP `200 OK`, un mensaje de confirmación y los indicadores del resumen.

### ResumenGimnasioResource

Archivo: `app/Http/Resources/ResumenGimnasioResource.php`

Transforma los resultados obtenidos por `ConsultarResumenGimnasio` en una respuesta JSON controlada.

Expone los siguientes indicadores:

- `membresias_activas`
- `membresias_por_vencer`
- `membresias_vencidas`
- `clientes_sin_membresia_vigente`
- `ingresos_membresias`
- `membresias_vendidas`
- `periodo`

El objeto `periodo` contiene las fechas inicial y final utilizadas para realizar la consulta.

Los ingresos se presentan como un valor decimal con dos posiciones decimales.

## 4. Flujo de operación

La consulta del resumen general del gimnasio se realiza mediante una solicitud HTTP `GET`.

### Endpoint de consulta

`GET /api/resumen`

**Nombre de ruta:** `resumen.index`

**Middlewares aplicados:**

- `auth:sanctum`: requiere autenticación.
- `usuario.activo`: impide el acceso a cuentas desactivadas.

La autorización por rol se realiza mediante `ConsultarResumenRequest`, que permite únicamente a usuarios con rol `dueno` o `empleado`.

### Parámetros de consulta

La consulta permite utilizar dos parámetros opcionales:

| Parámetro | Descripción | Formato |
|---|---|---|
| `fecha_inicio` | Fecha inicial del período que se desea consultar. | `Y-m-d` |
| `fecha_fin` | Fecha final del período que se desea consultar. | `Y-m-d` |

Los dos parámetros deben enviarse conjuntamente cuando se desea consultar un período personalizado.

Si no se proporciona ninguno, se utiliza automáticamente el mes actual.

**Ejemplos de solicitudes:**

Consulta del mes actual:

```http
GET /api/resumen
```

Consulta de un período personalizado:

```http
GET /api/resumen?fecha_inicio=2026-11-01&fecha_fin=2026-11-30
```

Consulta de un único día:

```http
GET /api/resumen?fecha_inicio=2026-11-15&fecha_fin=2026-11-15
```

### Proceso de consulta

El proceso sigue este orden:

1. El usuario administrativo accede a la funcionalidad de resumen general del gimnasio.
2. El frontend envía una solicitud `GET /api/resumen`, incluyendo opcionalmente las fechas del período.
3. Laravel comprueba la autenticación mediante `auth:sanctum`.
4. El middleware `VerificarUsuarioActivo` comprueba que la cuenta del usuario continúe activa.
5. `ConsultarResumenRequest` autoriza la operación y valida los parámetros recibidos.
6. `ResumenController` obtiene los parámetros previamente validados.
7. El controlador ejecuta la acción `ConsultarResumenGimnasio`.
8. La acción determina el período de consulta. Si no se enviaron fechas, utiliza el mes actual.
9. Se consultan las últimas membresías adquiridas de los clientes para calcular los indicadores de estado.
10. Se clasifican las membresías según su fecha de vencimiento.
11. Se calcula la cantidad de clientes sin membresía vigente, incluyendo clientes sin adquisiciones y clientes cuya última adquisición se encuentra vencida.
12. Se consultan las adquisiciones cuya fecha de inicio pertenece al período solicitado.
13. Se calculan los ingresos y la cantidad de membresías vendidas.
14. La acción devuelve los indicadores calculados junto con el período utilizado.
15. `ResumenGimnasioResource` transforma los resultados.
16. El backend devuelve HTTP `200 OK` con un mensaje de confirmación y los datos del resumen.

### Criterio de clasificación de membresías

Para determinar el estado de los clientes se considera únicamente su última membresía adquirida.

La clasificación se realiza utilizando la fecha de vencimiento y la fecha actual:

- **Activa:** la fecha de vencimiento es posterior al límite de los próximos diez días.
- **Por vencer:** la fecha de vencimiento se encuentra entre el día actual y los diez días siguientes, incluyendo ambos límites.
- **Vencida:** la fecha de vencimiento es anterior al día actual.
- **Sin membresía vigente:** el cliente nunca ha adquirido una membresía o su última adquisición se encuentra vencida.

Los indicadores de estado representan clientes clasificados según su última adquisición, no la cantidad total de registros históricos de membresías.

### Cálculo de ingresos y membresías vendidas

Los indicadores comerciales se calculan utilizando todas las adquisiciones cuya `fecha_inicio` pertenece al período solicitado.

**Ingresos por membresías:**

Corresponden a la suma de los valores almacenados en `valor_pagado` para las adquisiciones del período.

**Membresías vendidas:**

Corresponden a la cantidad de registros de membresías adquiridas cuya fecha de inicio pertenece al período.

Cada adquisición se contabiliza individualmente. Por lo tanto, las renovaciones realizadas por un mismo cliente también se consideran nuevas membresías vendidas.

La fecha de inicio es la referencia temporal utilizada para estos cálculos. La fecha de vencimiento no determina el período de contabilización de los ingresos ni de las ventas.

### Relación con la actualización de membresías adquiridas

El módulo de resumen depende de la información almacenada en `membresia_adquirida`.

Cuando se modifica una membresía mediante RF15, la fecha de inicio puede cambiar para corregir un error en su información.

Como RF16 utiliza `fecha_inicio` para determinar el período de contabilización, la modificación produce los siguientes efectos:

- La adquisición deja de contabilizarse en el período correspondiente a la fecha anterior.
- La adquisición pasa a contabilizarse en el período correspondiente a la nueva fecha de inicio.
- El valor pagado se conserva, por lo que los ingresos se trasladan junto con la adquisición.
- La cantidad de membresías vendidas se actualiza en ambos períodos.

Esta relación permite consultar el comportamiento histórico del negocio utilizando la información corregida de las adquisiciones, sin utilizar `created_at` como sustituto de la fecha de inicio de la membresía.

### Respuesta exitosa

La consulta devuelve HTTP `200 OK` y una respuesta JSON que contiene un mensaje de confirmación y los indicadores generales del gimnasio.

La estructura de la respuesta es:

```json
{
    "mensaje": "Resumen del gimnasio consultado correctamente.",
    "resumen": {
        "membresias_activas": 0,
        "membresias_por_vencer": 0,
        "membresias_vencidas": 0,
        "clientes_sin_membresia_vigente": 0,
        "ingresos_membresias": "0.00",
        "membresias_vendidas": 0,
        "periodo": {
            "fecha_inicio": "2026-11-01",
            "fecha_fin": "2026-11-30"
        }
    }
}
```

Los valores son ilustrativos y dependen de la información almacenada y del período solicitado.

### Respuestas de error

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta del usuario está desactivada o no tiene autorización para realizar la operación. |
| `422 Unprocessable Entity` | Las fechas enviadas incumplen las reglas de validación. |

## 5. Reglas de validación y negocio

### Autorización por roles

La consulta del resumen general del gimnasio está permitida a usuarios administrativos con rol `dueno` y `empleado`.

La autorización se comprueba mediante `ConsultarResumenRequest`.

Los usuarios no autenticados no pueden acceder al endpoint y las cuentas desactivadas son rechazadas mediante el middleware `usuario.activo`.

### Período de consulta

El sistema permite consultar el resumen utilizando un período predeterminado o uno personalizado.

Cuando no se envían fechas, se utiliza el primer y último día del mes actual.

Cuando se envía un período personalizado, ambas fechas deben estar presentes.

### Formato de las fechas

Las fechas deben cumplir el formato `Y-m-d`.

No se permiten formatos alternativos ni valores que no representen fechas válidas.

### Orden cronológico

La fecha inicial debe ser anterior o igual a la fecha final.

No se permiten períodos en los que `fecha_inicio` sea posterior a `fecha_fin`.

Se permite consultar un único día cuando ambas fechas son iguales.

### Clasificación de membresías

Los indicadores de estado utilizan únicamente la última membresía adquirida de cada cliente.

La fecha de vencimiento determina la clasificación:

- Una membresía con vencimiento anterior al día actual se considera vencida.
- Una membresía cuyo vencimiento se encuentra entre hoy y los próximos diez días se considera próxima a vencer.
- Una membresía cuyo vencimiento supera el límite de diez días se considera activa.

### Última membresía adquirida

Para determinar la última adquisición se utiliza la relación `ultimaMembresiaAdquirida()` del modelo `Cliente`.

La relación establece los siguientes criterios:

1. Mayor `fecha_inicio`.
2. Mayor `created_at` cuando existe coincidencia en la fecha de inicio.
3. Mayor `id_membresia_adquirida` como criterio adicional de desempate.

Esta relación permite obtener una única adquisición representativa por cliente para los indicadores de estado.

Las adquisiciones anteriores no intervienen en la clasificación cuando existe una adquisición posterior.

### Clientes deshabilitados

Los clientes deshabilitados no se excluyen de los indicadores generales.

El estado administrativo del cliente no determina si debe participar en la clasificación de membresías.

Por lo tanto, un cliente deshabilitado puede contabilizarse como activo, próximo a vencer, vencido o sin membresía vigente, según la información de su última adquisición.

### Clientes sin membresía vigente

Un cliente se considera sin membresía vigente cuando:

- Nunca ha registrado una membresía adquirida.
- Su última membresía adquirida se encuentra vencida.

Los clientes con una última membresía activa o próxima a vencer no se incluyen en este indicador.

### Ingresos por membresías

Los ingresos se calculan mediante la suma de `valor_pagado` de todas las adquisiciones cuya `fecha_inicio` pertenece al período consultado.

No se utiliza la fecha de vencimiento ni la fecha de creación del registro para determinar el período de contabilización.

El cálculo conserva la precisión decimal de los valores almacenados en MySQL.

Cuando no existen adquisiciones dentro del período, el resultado es `0.00`.

### Membresías vendidas

La cantidad de membresías vendidas corresponde al número de adquisiciones cuya `fecha_inicio` pertenece al período consultado.

Cada registro se cuenta individualmente, incluso cuando varias adquisiciones pertenecen al mismo cliente.

Por lo tanto, las renovaciones se contabilizan como nuevas membresías vendidas.

### Límites del período

Las fechas inicial y final forman parte del período de consulta.

Las adquisiciones cuya fecha de inicio coincide exactamente con cualquiera de los dos límites deben incluirse en los indicadores comerciales.

Las adquisiciones anteriores o posteriores al rango no deben contabilizarse.

### Corrección de fechas

La fecha de inicio de una membresía adquirida puede modificarse mediante RF15, exclusivamente por usuarios con rol Dueño.

RF16 utiliza la fecha de inicio almacenada después de la actualización para determinar el período de contabilización.

La corrección de una fecha de inicio no duplica la adquisición ni altera el valor pagado. Únicamente cambia el período en el que se contabiliza.

### Períodos sin adquisiciones

Cuando no existen adquisiciones dentro del período solicitado:

- `ingresos_membresias` devuelve `0.00`.
- `membresias_vendidas` devuelve `0`.

La ausencia de adquisiciones no impide que se devuelvan los demás indicadores generales del gimnasio.

## 6. Rutas API

La ruta relacionada con la consulta del resumen general del gimnasio se encuentra en:

`routes/api.php`

| Método | Endpoint | Nombre | Operación |
|---|---|---|---|
| GET | `/api/resumen` | `resumen.index` | Consultar el resumen general del gimnasio. |

La ruta está protegida mediante `auth:sanctum` y `usuario.activo`.

La autorización por rol se realiza mediante `ConsultarResumenRequest`, que permite el acceso a usuarios con rol `dueno` o `empleado`.

## 7. Pruebas automatizadas

### Pruebas de consulta del resumen general del gimnasio

Archivo: `tests/Feature/Resumen/ConsultarResumenGimnasioTest.php`

Se implementaron 22 pruebas mediante PHPUnit para verificar el comportamiento del módulo.

**Escenarios comprobados:**

1. Un dueño puede consultar el resumen general del gimnasio.
2. Un empleado puede consultar el resumen general del gimnasio.
3. Un usuario no autenticado no puede consultar el resumen.
4. Un usuario inactivo no puede consultar el resumen.
5. Se utiliza el mes actual cuando no se envía un período.
6. Se puede consultar el resumen mediante un período personalizado.
7. No se puede consultar un período sin fecha final.
8. No se puede consultar un período sin fecha inicial.
9. No se puede consultar un período con formatos de fecha inválidos.
10. No se puede consultar un período cuya fecha inicial sea posterior a la fecha final.
11. Se puede consultar un período con fechas inicial y final iguales.
12. Se clasifican correctamente las membresías según su fecha de vencimiento.
13. Solamente se considera la última membresía de cada cliente para los indicadores de estado.
14. Se cuentan los clientes que nunca han adquirido una membresía.
15. Se cuentan los clientes cuya última membresía está vencida como clientes sin membresía vigente.
16. Se incluyen los clientes deshabilitados en el resumen.
17. Se calculan correctamente los ingresos por membresías del período.
18. Se cuenta correctamente la cantidad de membresías vendidas en el período.
19. Se incluyen las adquisiciones registradas exactamente en los límites del período.
20. Las renovaciones se cuentan como nuevas membresías vendidas.
21. La corrección de la fecha de inicio cambia el período de contabilización de la adquisición.
22. Un período sin adquisiciones devuelve los ingresos y las membresías vendidas en cero.

La prueba de corrección de fecha de inicio utiliza el endpoint de actualización de RF15 para comprobar la integración entre ambos módulos.

De esta manera se verifica que la modificación de una adquisición se refleje correctamente en los indicadores comerciales del período anterior y del nuevo período.

### Ejecución de las pruebas

Para ejecutar las pruebas específicas del módulo:

```bash
herd php artisan test --filter=ConsultarResumenGimnasioTest
```

Para ejecutar toda la suite del proyecto:

```bash
herd php artisan test
```

### Resultado de las pruebas

Última ejecución registrada:

```text
Tests: 22 passed (66 assertions)
```

## 8. Estado del módulo

El módulo de consulta del resumen general del gimnasio correspondiente al RF16 se encuentra implementado y cuenta con sus respectivas pruebas automatizadas.

Actualmente permite consultar los indicadores generales del estado de las membresías y los clientes, así como los ingresos y la cantidad de membresías vendidas durante un período personalizado.

Los indicadores de estado consideran únicamente la última membresía adquirida de cada cliente, mientras que los indicadores comerciales contabilizan todas las adquisiciones cuya fecha de inicio pertenece al período consultado.

También se encuentra validada la integración con RF15, garantizando que las correcciones de la fecha de inicio de una membresía adquirida se reflejen en el período correspondiente.

La implementación cuenta con 22 pruebas específicas aprobadas y 66 aserciones.

## 9. Consumo de la API

Esta sección describe cómo consumir el endpoint del módulo de resumen general del gimnasio desde el frontend o herramientas de pruebas como Postman.

### Configuración general

**URL base:**

```text
{{base_url}}
```

**Autenticación:**

La solicitud utiliza autenticación basada en sesiones mediante Laravel Sanctum.

El usuario debe contar con una sesión autenticada, una cuenta activa y alguno de los siguientes roles:

- `dueno`
- `empleado`

**Encabezados:**

| Encabezado | Valor |
|---|---|
| `Accept` | `application/json` |
| `Content-Type` | `application/json` |
| `Origin` | URL del frontend. |
| `Referer` | URL de referencia del frontend. |

Cuando se utiliza autenticación basada en cookies, se debe conservar la configuración de sesión y protección CSRF establecida por Laravel Sanctum.

### 9.1. Obtener resumen general

**Método:** `GET`

**Endpoint:** `/api/resumen`

**Nombre de ruta:** `resumen.index`

**RF16**

Permite consultar los indicadores generales del gimnasio relacionados con el estado de las membresías de los clientes y el comportamiento comercial durante un período determinado.

**Autorización:** Sesión autenticada con rol `dueno` o `empleado`.

**Parámetros de consulta:**

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `fecha_inicio` | Date | No | Fecha inicial del período. Formato `Y-m-d`. |
| `fecha_fin` | Date | No | Fecha final del período. Formato `Y-m-d`. |

**Consideraciones:**

- Los parámetros son opcionales y pueden omitirse para consultar automáticamente el mes actual.
- Si se proporciona una de las fechas, la otra también es obligatoria.
- La fecha inicial debe ser anterior o igual a la fecha final.
- Los indicadores de estado consideran únicamente la última membresía adquirida de cada cliente.
- Los ingresos y las membresías vendidas se calculan utilizando todas las adquisiciones cuya fecha de inicio pertenece al período consultado.
- Las renovaciones de un mismo cliente se contabilizan individualmente.
- Los clientes deshabilitados también se incluyen en los indicadores generales.
- La respuesta incluye las fechas del período utilizado para realizar la consulta.

**Ejemplos de consulta:**

Consultar el mes actual:

```http
GET /api/resumen
```

Consultar un período personalizado:

```http
GET /api/resumen?fecha_inicio=2026-10-01&fecha_fin=2026-11-30
```

Consultar un único día:

```http
GET /api/resumen?fecha_inicio=2026-11-15&fecha_fin=2026-11-15
```

**Body (JSON):**

No requiere body. Los filtros se envían mediante parámetros de consulta.

**Respuesta exitosa: `200 OK`**

```json
{
    "mensaje": "Resumen del gimnasio consultado correctamente.",
    "resumen": {
        "membresias_activas": 15,
        "membresias_por_vencer": 14,
        "membresias_vencidas": 15,
        "clientes_sin_membresia_vigente": 23,
        "ingresos_membresias": "1495000.00",
        "membresias_vendidas": 22,
        "periodo": {
            "fecha_inicio": "2026-10-01",
            "fecha_fin": "2026-11-30"
        }
    }
}
```

Los valores son ilustrativos y dependen de la información almacenada y del período solicitado.

**Respuestas de error:**

| Código HTTP | Situación |
|---|---|
| `401 Unauthorized` | El usuario no está autenticado. |
| `403 Forbidden` | La cuenta está desactivada o el usuario no tiene permisos suficientes. |
| `422 Unprocessable Entity` | Las fechas incumplen las reglas de validación, falta una de ellas o el período tiene un orden cronológico inválido. |