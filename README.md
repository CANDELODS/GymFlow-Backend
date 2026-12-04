# GymFlow

**Sistema web de gestión administrativa para gimnasios.**

GymFlow es una aplicación web orientada a centralizar y optimizar la gestión administrativa de un gimnasio, facilitando el control de clientes, membresías, pagos y operaciones administrativas.

El proyecto está desarrollado con una arquitectura que separa el backend y el frontend, manteniendo una estructura organizada, escalable y fácil de mantener.

> **Estado del proyecto:** Primera versión funcional completada.

---

## Contenido

- [Objetivo del proyecto](#objetivo-del-proyecto)
- [Funcionalidades](#funcionalidades)
- [Tecnologías](#tecnologías)
- [Arquitectura](#arquitectura)
- [Estructura del backend](#estructura-del-backend)
- [Documentación](#documentación)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Pruebas](#pruebas)
- [Estado del desarrollo](#estado-del-desarrollo)

## Objetivo del proyecto

Desarrollar una solución que permita administrar las operaciones de un gimnasio desde una plataforma centralizada, mejorando el control de la información y facilitando el seguimiento de sus actividades.

GymFlow está diseñado para ser utilizado exclusivamente por usuarios administrativos, contemplando dos roles:

- **Dueño:** acceso a funcionalidades administrativas y de gestión.
- **Empleado:** acceso a funcionalidades operativas según sus permisos.

Los clientes del gimnasio no necesitan cuentas de acceso al sistema.

## Funcionalidades

El proyecto se desarrolló mediante requerimientos funcionales (RF), cuya implementación y validación se completaron para el alcance definido en esta versión.

### Implementadas

- [x] **RF1 -- Inicio de sesión:** autenticación de usuarios administrativos, validación de credenciales, control de intentos fallidos y bloqueos temporales.
- [x] **RF2 -- Cierre de sesión:** finalización de la sesión autenticada e invalidación de la sesión.
- [x] **RF3 -- Cambio de contraseña:** verificación de la contraseña actual, validación de la nueva contraseña e invalidación de las sesiones anteriores.
- [x] **Gestión de sesiones:** expiración automática después de 30 minutos de inactividad.
- [x] **RF4 -- Registrar usuario administrativo:** registro de cuentas administrativas y asignación de roles.
- [x] **RF5 -- Consultar usuarios administrativos:** búsqueda por nombre de usuario, coincidencias parciales y paginación. Acceso restringido al rol Dueño.
- [x] **RF6 -- Actualizar y gestionar estado de usuarios administrativos:** actualización de datos, cambio de estado, protección del último dueño activo y restricción de auto-desactivación.
- [x] **RF7 -- Registrar cliente:** registro de datos personales y de contacto, validación de la autorización para el tratamiento de datos personales y posibilidad de registrar la primera membresía en la misma solicitud.
- [x] **RF8 -- Consultar clientes:** búsqueda por nombres, apellidos, documento y teléfono; filtros por estado del cliente y de su última membresía; paginación de resultados.
- [x] **RF9 -- Actualizar y gestionar estado del cliente:** actualización de información personal y de contacto, habilitación y deshabilitación, conservando los registros históricos.
- [x] **RF10 -- Consultar información de membresía del cliente:** consulta de la membresía vigente y del historial de adquisiciones, con clasificación de estados y paginación.
- [x] **RF11 -- Registrar tipo de membresía:** registro de tipos de membresía con nombre, duración y precio.
- [x] **RF12 -- Consultar tipos de membresía:** búsqueda por nombre, filtros por estado y paginación.
- [x] **RF13 -- Actualizar y gestionar el estado de tipos de membresía:** actualización de atributos, activación y desactivación.
- [x] **RF14 -- Registrar membresía adquirida:** registro de adquisiciones, cálculo automático del vencimiento y conservación de snapshots del tipo de membresía.
- [x] **RF15 -- Actualizar membresía adquirida:** actualización de los datos de una adquisición, recálculo del vencimiento cuando corresponde y registro de auditoría de los cambios. Acceso exclusivo para dueños.
- [x] **RF16 -- Consultar resumen general del gimnasio:** indicadores sobre el estado de las membresías y los clientes, ingresos y membresías vendidas durante un período personalizado.

### Alcance completado

Todos los requerimientos funcionales definidos para esta versión de GymFlow han sido implementados y validados.

## Tecnologías

| Área | Tecnologías |
|---|---|
| Backend | PHP, Laravel 13 |
| Frontend | Vue, TypeScript |
| Base de datos | MySQL 8 |
| Autenticación | Laravel Fortify, Laravel Sanctum |
| Comunicación HTTP | Axios |
| Pruebas | PHPUnit |
| Control de versiones | Git |

## Arquitectura

GymFlow está compuesto por dos aplicaciones independientes, mantenidas en repositorios separados:

- **Backend (GymFlow-Backend):** API REST desarrollada con Laravel, responsable de la lógica de negocio, validaciones, autenticación y persistencia de información.
- **Frontend (GymFlow-Frontend):** aplicación SPA desarrollada con Vue y TypeScript, responsable de la interfaz y la interacción con los usuarios.

Ambas aplicaciones se comunican mediante solicitudes HTTP, manteniendo una separación de responsabilidades que permite desarrollar, probar y desplegar cada componente de manera independiente.

En el backend se busca mantener una separación clara de responsabilidades, aplicando principios SOLID y buenas prácticas de desarrollo cuando aporten valor a la solución.

## Estructura del backend

El backend organiza sus componentes por responsabilidad y módulo funcional.

```text
app/
├── Actions/
│   ├── Auth/
│   ├── Cliente/
│   ├── Fortify/
│   ├── MembresiaAdquirida/
│   ├── Resumen/
│   ├── TipoMembresia/
│   └── UsuarioAdministrativo/
│
├── Events/
├── Listeners/
├── Rules/
│
└── Http/
    ├── Controllers/
    ├── Middleware/
    ├── Requests/
    │   ├── Auth/
    │   ├── Cliente/
    │   ├── MembresiaAdquirida/
    │   ├── Resumen/
    │   ├── TipoMembresia/
    │   └── UsuarioAdministrativo/
    └── Resources/

tests/
├── Feature/
│   ├── Auth/
│   ├── Cliente/
│   ├── MembresiaAdquirida/
│   ├── Resumen/
│   ├── TipoMembresia/
│   └── UsuarioAdministrativo/
├── Support/
└── Unit/
```

### Responsabilidades principales

- **Actions:** concentran las operaciones y la lógica de aplicación.
- **Events:** representan acontecimientos relevantes del sistema.
- **Listeners:** ejecutan procesos asociados a los eventos, como el registro de auditoría.
- **Rules:** centralizan reglas de validación reutilizables.
- **Controllers:** reciben solicitudes HTTP y coordinan las operaciones correspondientes.
- **Middleware:** implementa controles transversales, como la verificación del estado de las cuentas y la autorización.
- **Requests:** contienen las reglas de validación y autorización de las solicitudes.
- **Resources:** definen la estructura de los datos expuestos en las respuestas JSON.
- **tests/Feature:** agrupa las pruebas de integración por módulo funcional.
- **tests/Support:** contiene utilidades auxiliares utilizadas por las pruebas.
- **tests/Unit:** contiene pruebas unitarias.

## Documentación

La documentación técnica del proyecto se encuentra en la carpeta [`docs/`](docs/).

| Documento | Descripción |
|---|---|
| [Autenticación](docs/modulos/autenticacion.md) | Componentes, configuración, reglas de seguridad y pruebas del módulo de autenticación. |
| [Administración de usuarios](docs/modulos/administracion-usuarios.md) | Gestión de usuarios administrativos, validaciones, autorización y pruebas. |
| [Clientes](docs/modulos/cliente.md) | Registro, consulta, actualización, gestión del estado y consulta de membresías de clientes. |
| [Tipos de membresía](docs/modulos/tipos-membresia.md) | Registro, consulta, actualización y gestión del estado de los tipos de membresía. |
| [Membresías adquiridas](docs/modulos/membresias-adquiridas.md) | Consulta, registro y actualización de membresías adquiridas, incluyendo auditoría. |
| [Resumen del gimnasio](docs/modulos/resumen-gimnasio.md) | Indicadores generales, reglas de clasificación y consulta de resultados por período. |
| [ADR-001: Autenticación con Sanctum](docs/decisiones/001-autenticacion-sanctum.md) | Decisiones arquitectónicas relacionadas con el mecanismo de autenticación seleccionado. |
| [Colección Postman](docs/postman/README.md) | Guía para importar, configurar y ejecutar la colección de Postman, que permite probar los endpoints de la API REST mediante solicitudes y pruebas automatizadas. |

La documentación se mantendrá actualizada conforme evolucione el proyecto y se incorporen nuevas mejoras o funcionalidades.

## Requisitos

Para ejecutar el proyecto localmente se necesitan:

- PHP 8.4.1 o superior.
- Laravel Herd, para gestionar el entorno local de PHP y ejecutar los comandos del proyecto.
- Composer 2.
- MySQL 8.
- Node.js y npm.
- Git.

**Versión de PHP:** el entorno de desarrollo de GymFlow utiliza PHP 8.4.1 o superior mediante Laravel Herd. Los comandos de Composer, Artisan y demás operaciones relacionadas con PHP deben ejecutarse utilizando el prefijo herd para garantizar que se utilice la versión de PHP configurada en Herd.

También se requiere disponer de una instancia de MySQL y tener configurado el entorno local de Laravel Herd con una versión de PHP compatible.

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/CANDELODS/GymFlow-Backend.git
cd GymFlow-Backend
```

### 2. Crear la base de datos

Crear la base de datos MySQL que utilizará el proyecto.

Por defecto, `.env.example` está configurado para utilizar una base de datos llamada `gymflow`.

Si se utiliza otro nombre, se debe ajustar la variable `DB_DATABASE` en el archivo `.env`.

### 3. Configurar las variables de entorno

Crear el archivo `.env` a partir de `.env.example`:

```bash
copy .env.example .env
```

Configurar las variables de conexión a la base de datos:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gymflow
DB_USERNAME=root
DB_PASSWORD=
```

Ajustar las credenciales según la configuración local de MySQL.

### 4. Instalar y preparar el proyecto

Con la base de datos creada y las variables de entorno configuradas, ejecutar:

```bash
herd composer run setup
```

Este comando ejecuta las operaciones definidas en el script `setup` de `composer.json`:

1. Instala las dependencias de PHP.
2. Crea el archivo `.env` a partir de `.env.example` si todavía no existe.
3. Genera la clave de aplicación de Laravel.
4. Ejecuta las migraciones y los seeders iniciales.
5. Instala las dependencias de JavaScript mediante npm.
6. Compila los recursos con Vite.

### Datos iniciales

El proyecto incluye factories y seeders para generar información ficticia que facilita el desarrollo del frontend, las pruebas manuales y la validación de los distintos escenarios de negocio.

La población inicial contempla las siguientes entidades:

| Entidad | Registros |
|---|---:|
| Usuarios administrativos | 8 |
| Clientes | 50 |
| Tipos de membresía | 6 |
| Membresías adquiridas | Entre 74 y 138 |
| Registros de modificación | 30 |
| Detalles de modificación | Entre 30 y 60 |

#### Escenarios contemplados

**Usuarios administrativos**

Se generan 8 usuarios que representan diferentes condiciones de acceso:

- Un dueño activo.
- Empleados activos.
- Un empleado inactivo.
- Un empleado con intentos fallidos de autenticación.
- Un empleado con bloqueo temporal.

**Clientes**

Se generan 50 clientes con diferentes combinaciones de estado y autorización para el tratamiento de datos personales:

- Clientes activos e inactivos.
- Clientes con y sin autorización para el tratamiento de datos personales.

La distribución de adquisiciones se organiza de la siguiente manera:

- 8 clientes sin membresías adquiridas.
- 10 clientes con una sola adquisición.
- 32 clientes con varias adquisiciones, entre 2 y 4 registros por cliente.

**Tipos de membresía**

Se generan 6 tipos de membresía:

- 4 tipos activos: Mensual, Trimestral, Semestral y Anual.
- 2 tipos inactivos: Semanal y Quincenal.

Algunas adquisiciones históricas están asociadas a tipos inactivos, permitiendo representar la conservación de información histórica cuando un tipo deja de ofrecerse.

**Membresías adquiridas**

La población contempla diferentes estados para las últimas adquisiciones de los clientes:

- 14 vigentes.
- 14 próximas a vencer.
- 14 vencidas.

También se generan adquisiciones históricas cronológicas, sin superposición de períodos, para representar el historial de membresías de los clientes.

**Auditoría**

Se generan 30 registros de modificación asociados a adquisiciones existentes y usuarios administrativos activos.

Cada registro contiene entre uno y dos detalles de modificación, representando cambios en campos como el valor pagado y el método de pago. Los valores registrados mantienen coherencia con el estado actual de la adquisición.

#### Credenciales de acceso

Los usuarios generados por las factories utilizan la siguiente contraseña de demostración:

- **Usuario dueño:** `admin`
- **Contraseña:** `GymFlow2026!`

Los demás usuarios tienen nombres generados aleatoriamente y utilizan la misma contraseña.

> **Importante:** todos los datos y credenciales son ficticios y están destinados exclusivamente al entorno local de desarrollo.

#### Reconstrucción de los datos iniciales

Para reconstruir completamente la base de datos y volver a ejecutar las migraciones y seeders, utilizar:

```bash
herd php artisan migrate:fresh --seed
```

Este comando elimina las tablas existentes antes de ejecutar nuevamente las migraciones y los seeders. Debe utilizarse con precaución, ya que elimina toda la información almacenada en la base de datos.

El comando `setup` está diseñado para preparar la instalación inicial. No debe ejecutarse repetidamente sobre una instalación existente, ya que vuelve a ejecutar los seeders y genera nuevamente la clave de aplicación.

### 5. Ejecutar el backend

El proyecto utiliza Laravel Herd para servir la aplicación localmente.

Una vez configurado el sitio en Herd, el backend estará disponible en el dominio local configurado.

## Pruebas

El backend utiliza PHPUnit para verificar el comportamiento de sus funcionalidades.

Las pruebas están organizadas por módulo dentro de `tests/Feature`, además de las pruebas unitarias y los recursos auxiliares de `tests/Support`.

Para ejecutar todas las pruebas:

```bash
herd php artisan test
```

Para ejecutar las pruebas de un módulo específico, se puede indicar su directorio. Por ejemplo:

```bash
herd php artisan test tests/Feature/Cliente
```

Cada módulo cuenta con sus propias pruebas y documentación sobre los escenarios verificados.

## Estado del desarrollo

GymFlow ha completado la implementación y validación de su primera versión funcional.

Se encuentran implementados y probados los 16 requerimientos funcionales definidos para esta etapa del proyecto, abarcando la autenticación, la gestión de usuarios administrativos, clientes, tipos de membresía, membresías adquiridas y consulta de indicadores generales del gimnasio.

También se completaron las pruebas automatizadas, la documentación técnica de los módulos, el registro de decisiones arquitectónicas y la configuración de una colección de Postman para facilitar la validación de los endpoints de la API REST.

Con esta versión se cumple el alcance funcional establecido para el proyecto. Su arquitectura permite incorporar nuevas funcionalidades y mejoras posteriormente, sin que estas formen parte de los objetivos pendientes de esta etapa.

**GymFlow · Primera versión funcional completada.**

Para cada requerimiento funcional se siguió el siguiente proceso:

1. Análisis del requerimiento.
2. Diseño de la solución.
3. Implementación.
4. Pruebas automatizadas.
5. Documentación técnica.
6. Validación y cierre del requerimiento.

---

**GymFlow** · Proyecto de desarrollo de software.