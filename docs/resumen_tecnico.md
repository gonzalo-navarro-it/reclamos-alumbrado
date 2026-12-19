# Resumen técnico: Sistema de gestión de reclamos de alumbrado

**Tecnología:** PHP 8.2 sin frameworks (acceso a datos con PDO y sentencias preparadas), MySQL/MariaDB 10.4, HTML y CSS. Entorno local: XAMPP (Apache, MySQL y PHP). Base de datos: `reclamos_alumbrado`, en `utf8mb4_spanish_ci`.

---

## 1. Estructura de carpetas y archivos

```
reclamos_prueba/
├── index.php
├── login.php
├── logout.php
├── nuevo_reclamo.php
├── consultar.php
├── mantenimiento.php
├── admin.php
├── admin_usuarios.php
├── admin_calles.php
├── admin_focos.php
├── admin_corregir.php
├── admin_estadisticas.php
├── includes/
│   ├── conexion.php
│   ├── sesion.php
│   ├── funciones.php
│   ├── header.php
│   ├── footer.php
│   └── .htaccess
├── css/
│   └── estilos.css
├── sql/
│   ├── base_reclamos.sql
│   ├── mejora_trabajo_realizado.sql
│   ├── mejora_login.sql
│   ├── mejora_trazabilidad.sql
│   ├── mejora_admin.sql
│   ├── mejora_focos.sql
│   └── .htaccess
└── docs/
    ├── guion_demo.md
    ├── resumen_tecnico.md
    └── .htaccess
```

### Pantallas (raíz)

| Archivo | Acceso | Qué hace |
|---|---|---|
| `index.php` | Cualquier usuario con sesión | Inicio: saluda al usuario y muestra solo los sectores a los que tiene acceso. |
| `login.php` | Público | Inicio de sesión: verifica usuario y contraseña con `password_verify` y redirige según el rol. |
| `logout.php` | Cualquier usuario con sesión | Cierra la sesión y vuelve al login. |
| `nuevo_reclamo.php` | Oficina, administrador | Carga un reclamo. Busca el foco de la dirección; si ese foco ya tiene un ticket abierto, ofrece sumar al vecino a ese ticket. Sin foco cargado, no deja registrar el reclamo. |
| `consultar.php` | Oficina, administrador | Consulta tickets por número de ticket, por número de foco o por dirección (trae todos los tickets del foco): dirección y foco, estado, vecinos, trabajo realizado y seguimiento (quién cargó, tomó, resolvió y corrigió). |
| `mantenimiento.php` | Mantenimiento, administrador | Lista los tickets abiertos ordenados por prioridad, con su número de foco, y avanza su estado. Para resolver, exige registrar el trabajo realizado. |
| `admin.php` | Administrador | Portada del panel de administración. |
| `admin_usuarios.php` | Administrador | Lista y crea usuarios, cambia contraseñas y da de baja o reactiva (baja lógica, nunca borra). |
| `admin_calles.php` | Administrador | Lista las calles, con sus focos y tickets, y agrega nuevas sin duplicados (no distingue mayúsculas ni tildes). |
| `admin_focos.php` | Administrador | Lista los focos de cada calle y agrega focos nuevos. Valida que "desde" no supere a "hasta" y que el tramo no se superponga con otro de la misma calle. Los focos no se borran. |
| `admin_corregir.php` | Administrador | Corrige la dirección de un ticket (recalculando su foco y respetando la regla de duplicados por foco) o los datos de sus vecinos, y registra cada cambio en el historial. |
| `admin_estadisticas.php` | Administrador | Muestra tickets por estado y trabajos realizados por tipo, con barras hechas en CSS. |

### Archivos comunes (`includes/`)

| Archivo | Qué hace |
|---|---|
| `conexion.php` | Crea la conexión PDO (`$pdo`) con excepciones, resultados asociativos y sentencias preparadas reales. |
| `sesion.php` | Inicia la sesión y define la tabla de permisos por pantalla. Incluye `requerirLogin()`, que en cada página vuelve a comprobar en la base que el usuario siga activo, y `requerirPermiso()`. |
| `funciones.php` | Funciones compartidas: colores de estado, formato de fechas, tipos de trabajo, búsqueda del foco de una dirección (`buscarFoco()`) y validaciones de dirección y de vecino. |
| `header.php` | Encabezado común: menú armado según el rol, nombre del usuario y botón para cerrar sesión. |
| `footer.php` | Pie común: el nombre del sistema y la autoría, "Desarrollo: Gonzalo Navarro · 2026 · Proyecto académico de demostración". |
| `.htaccess` | Bloquea el acceso directo desde el navegador (`Require all denied`). Lo mismo hacen los de `sql/` y `docs/`. |

### Estilos, scripts SQL y documentación

| Archivo | Qué hace |
|---|---|
| `css/estilos.css` | Hoja de estilos única: colores como variables, chips de estado, formularios, tablas, tarjetas y diseño responsive. |
| `sql/base_reclamos.sql` | Crea la base completa desde cero, con todas las tablas y los datos de ejemplo. |
| `sql/mejora_trabajo_realizado.sql` | Migración: agrega a `reclamo` el tipo de trabajo, el detalle y la fecha de resolución. |
| `sql/mejora_login.sql` | Migración: crea la tabla `usuario` y carga los usuarios de prueba. |
| `sql/mejora_trazabilidad.sql` | Migración: agrega en `vecino` y `reclamo` qué usuario hizo cada acción. |
| `sql/mejora_admin.sql` | Migración: crea la tabla `correccion` (historial de correcciones). |
| `sql/mejora_focos.sql` | Migración: crea la tabla `foco` con los tramos de ejemplo, agrega `reclamo.foco_id` y asigna el foco a los tickets existentes. |
| `docs/guion_demo.md` | Guion paso a paso de la demostración. |
| `docs/resumen_tecnico.md` | Este documento. |

Las migraciones agregan o modifican tablas sin borrar datos y se aplican en el orden de la tabla. Para una instalación nueva alcanza con `base_reclamos.sql`.

---

## 2. Estructura de la base de datos

### Relaciones

```
calle   1 ──< N  foco                   (foco.calle_id: tramos de alturas de la calle)
foco    1 ──< N  reclamo                (reclamo.foco_id: un foco puede tener varios tickets en el tiempo)
calle   1 ──< N  reclamo                (reclamo.calle_id: dirección que dio el vecino)
reclamo 1 ──< N  vecino                 (vecino.nro_ticket)
usuario 1 ──< N  vecino                 (vecino.usuario_id: quién lo cargó)
usuario 1 ──< N  reclamo                (usuario_en_proceso_id / usuario_resuelto_id)
reclamo 1 ──< N  correccion             (correccion.nro_ticket)
vecino  1 ──< N  correccion             (correccion.vecino_id)
usuario 1 ──< N  correccion             (correccion.usuario_id: quién corrigió)
```

### Tabla `calle`

Calles del menú desplegable.

| Columna | Tipo | Nulo | Clave / restricción |
|---|---|---|---|
| `id` | INT, autoincremental | No | **PK** |
| `nombre` | VARCHAR(100) | No | **UNIQUE** |

### Tabla `foco`

Cada foco (luminaria), identificado por su número. Cubre un tramo de alturas de una calle.

| Columna | Tipo | Nulo | Clave / restricción |
|---|---|---|---|
| `id` | INT, autoincremental | No | **PK** (n° de foco) |
| `calle_id` | INT | No | **FK** → `calle.id` |
| `altura_desde` | INT UNSIGNED | No | |
| `altura_hasta` | INT UNSIGNED | No | `CHECK (altura_desde <= altura_hasta)` |

Índice `idx_foco_tramo (calle_id, altura_desde, altura_hasta)`: acelera la búsqueda del foco de una dirección. Que los tramos de una calle no se superpongan lo controla la aplicación al agregar un foco, porque un `CHECK` no puede comparar una fila con otras. Datos de ejemplo: 40 tramos de 50 números por calle (1-49, 50-99, …, 1950-2000), es decir, 400 focos.

### Tabla `usuario`

Usuarios del sistema y su rol.

| Columna | Tipo | Nulo | Clave / restricción |
|---|---|---|---|
| `id` | INT, autoincremental | No | **PK** |
| `nombre` | VARCHAR(50) | No | |
| `apellido` | VARCHAR(50) | No | |
| `usuario` | VARCHAR(30) | No | **UNIQUE** |
| `clave` | VARCHAR(255) | No | Hash generado con `password_hash` |
| `rol` | ENUM('oficina', 'mantenimiento', 'administrador') | No | |
| `activo` | TINYINT(1) | No | Por defecto 1. Baja lógica: 0 |

### Tabla `reclamo`

Un ticket por foco roto.

| Columna | Tipo | Nulo | Clave / restricción |
|---|---|---|---|
| `nro_ticket` | INT, autoincremental | No | **PK** |
| `calle_id` | INT | No | **FK** → `calle.id` (dirección que dio el vecino) |
| `altura` | INT UNSIGNED | No | |
| `foco_id` | INT | Sí | **FK** → `foco.id`. Siempre se completa en los tickets nuevos; NULL solo en tickets anteriores cuya dirección no cae en ningún foco |
| `fecha` | DATETIME | No | Por defecto `CURRENT_TIMESTAMP` |
| `estado` | ENUM('Pendiente', 'En proceso', 'Resuelto') | No | Por defecto 'Pendiente' |
| `tipo_trabajo` | ENUM('Cambio de lámpara quemada', 'Recambio a luz LED', 'Reparación de cableado', 'Poda de ramas que tapan la luz', 'Otro') | Sí | Se completa al resolver |
| `detalle_trabajo` | VARCHAR(100) | Sí | Solo cuando el tipo es 'Otro' |
| `fecha_resolucion` | DATETIME | Sí | Se completa al resolver |
| `usuario_en_proceso_id` | INT | Sí | **FK** → `usuario.id` |
| `usuario_resuelto_id` | INT | Sí | **FK** → `usuario.id` |

Índice `idx_direccion (calle_id, altura)`: acelera la búsqueda por dirección. No es único, porque una misma dirección puede tener varios tickets a lo largo del tiempo.

**Regla de duplicados:** un foco no puede tener más de un ticket abierto (Pendiente o En proceso). La controlan Nuevo reclamo, que ofrece sumar al vecino al ticket abierto del foco, y Corregir reclamo, que impide mover un ticket abierto a un foco que ya tiene otro.

### Tabla `vecino`

Cada persona que reclamó, asociada a un ticket.

| Columna | Tipo | Nulo | Clave / restricción |
|---|---|---|---|
| `id` | INT, autoincremental | No | **PK** |
| `nombre` | VARCHAR(50) | No | |
| `apellido` | VARCHAR(50) | No | |
| `telefono` | VARCHAR(20) | No | |
| `nro_ticket` | INT | No | **FK** → `reclamo.nro_ticket` |
| `fecha` | DATETIME | No | Por defecto `CURRENT_TIMESTAMP` |
| `usuario_id` | INT | Sí | **FK** → `usuario.id` (quién lo cargó) |

### Tabla `correccion`

Historial de correcciones: una fila por cada dato corregido. Las filas nunca se modifican ni se borran.

| Columna | Tipo | Nulo | Clave / restricción |
|---|---|---|---|
| `id` | INT, autoincremental | No | **PK** |
| `fecha` | DATETIME | No | Por defecto `CURRENT_TIMESTAMP` |
| `usuario_id` | INT | No | **FK** → `usuario.id` (quién corrigió) |
| `nro_ticket` | INT | No | **FK** → `reclamo.nro_ticket` |
| `vecino_id` | INT | Sí | **FK** → `vecino.id` (NULL si se corrigió la dirección) |
| `campo` | VARCHAR(30) | No | 'Dirección', 'Nombre', 'Apellido' o 'Teléfono' |
| `valor_anterior` | VARCHAR(150) | No | |
| `valor_nuevo` | VARCHAR(150) | No | |
| `motivo` | VARCHAR(200) | No | Obligatorio |

Todas las tablas usan el motor InnoDB, que es el que hace cumplir las claves foráneas. Esas claves impiden borrar un usuario que tiene historial; por eso los usuarios se dan de baja con `activo = 0` en lugar de borrarse.

---

## 3. Usuarios de prueba

| Usuario | Contraseña | Nombre | Rol | Acceso |
|---|---|---|---|---|
| `gonzalo` | `Admin2026` | Gonzalo Navarro | Administrador | Todas las pantallas y el panel de administración |
| `carla` | `Oficina2026` | Carla Medina | Oficina | Nuevo reclamo y Consultar estado |
| `raul` | `Mante2026` | Raúl Sosa | Mantenimiento | Tickets abiertos |

Las contraseñas se guardan cifradas con `password_hash` y nunca en texto plano. Son credenciales de demostración y no deben usarse en un entorno real.
