# Diccionario de Datos — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA) · versión 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Fuente:** estructura de la base del sistema (`sql/base_reclamos.sql`)

---

## 1. Qué es este documento

Describe todas las tablas de la base de datos: qué campos tiene cada una, de qué tipo es cada campo, si es obligatorio, qué valores acepta y con qué otra tabla se relaciona. Sirve para que cualquiera que trabaje en el sistema use los nombres y valores que ya existen, sin inventar campos ni claves nuevas.

## 2. Datos generales de la base

| Dato | Valor |
|---|---|
| Nombre de la base | `reclamos_alumbrado` |
| Motor | MySQL o MariaDB (en el entorno local, MariaDB 10.4 de XAMPP), motor de tablas InnoDB |
| Juego de caracteres | `utf8mb4` (acepta tildes y ñ) |
| Intercalación | `utf8mb4_spanish_ci`: al comparar textos no distingue mayúsculas ni tildes |
| Cantidad de tablas | 5 |
| Cantidad de campos | 35 |
| Claves foráneas (FK) | 8 |
| Índices adicionales | 1 (`idx_direccion`) |

## 3. Cómo leer las tablas

| Abreviatura | Significado |
|---|---|
| PK | Clave primaria: identifica cada fila, no se repite |
| FK → tabla | Clave foránea: apunta al id de otra tabla |
| UQ | Único: el valor no se puede repetir en la tabla |
| AI | Autoincremental: la base lo numera sola |
| Obligatorio = Sí | `NOT NULL`: el campo no puede quedar vacío |
| ENUM | Lista cerrada: solo acepta los valores indicados, escritos exactamente igual (mayúsculas, tildes y espacios incluidos) |
| TINYINT(1) | Se usa como sí/no: 1 = sí, 0 = no |
| VARCHAR(n) | Texto de hasta n caracteres |
| INT UNSIGNED | Número entero sin signo (no acepta negativos) |
| DATETIME | Fecha y hora (`AAAA-MM-DD HH:MM:SS`) |

## 4. Índice de tablas por módulo

| Módulo | Tablas |
|---|---|
| Seguridad y usuarios | `usuario` |
| Catálogos | `calle` |
| Reclamos | `reclamo`, `vecino` |
| Auditoría | `correccion` |

## 5. Tablas

### Módulo: Catálogos

#### 5.1. calle

Calles del municipio. Alimentan el menú desplegable, así nadie escribe la dirección a mano.

| Campo | Tipo | Obligatorio | Clave | Por defecto | Descripción / valores |
|---|---|---|---|---|---|
| `id` | INT | Sí | PK · AI | | Identificador único (se genera solo) |
| `nombre` | VARCHAR(100) | Sí | UQ | | Nombre de la calle, por ejemplo `Av. San Martín` |

**Reglas:**
- Gracias al UQ y a la intercalación `utf8mb4_spanish_ci`, "Mitre", "MITRE" y "mitre" cuentan como la misma calle.
- Las calles no se borran ni se renombran, porque los tickets apuntan a ellas.

### Módulo: Seguridad y usuarios

#### 5.2. usuario

Personas que pueden entrar al sistema, con su rol. Hay un usuario por persona, para saber quién hizo cada acción.

| Campo | Tipo | Obligatorio | Clave | Por defecto | Descripción / valores |
|---|---|---|---|---|---|
| `id` | INT | Sí | PK · AI | | Identificador único (se genera solo) |
| `nombre` | VARCHAR(50) | Sí | | | Nombre de la persona |
| `apellido` | VARCHAR(50) | Sí | | | Apellido |
| `usuario` | VARCHAR(30) | Sí | UQ | | Nombre para iniciar sesión. Se guarda en minúsculas, sin espacios ni tildes |
| `clave` | VARCHAR(255) | Sí | | | Hash de la contraseña generado con `password_hash`. Nunca la contraseña en texto |
| `rol` | ENUM | Sí | | | `oficina`, `mantenimiento`, `administrador` |
| `activo` | TINYINT(1) | Sí | | 1 | 1 = puede entrar, 0 = dado de baja (baja lógica) |

**Reglas:**
- La columna se llama `clave` y no "contraseña" para evitar la ñ en los nombres de columnas.
- Un usuario con historial no se puede borrar, porque lo impiden las claves foráneas de `reclamo`, `vecino` y `correccion`. Por eso existe `activo`.

### Módulo: Reclamos

#### 5.3. reclamo

Un ticket por foco con problemas. Es la tabla central del sistema.

| Campo | Tipo | Obligatorio | Clave | Por defecto | Descripción / valores |
|---|---|---|---|---|---|
| `nro_ticket` | INT | Sí | PK · AI | | Número de ticket, único. Es el que se le dice al vecino |
| `calle_id` | INT | Sí | FK → `calle` | | Calle del foco |
| `altura` | INT UNSIGNED | Sí | | | Altura (número) de la dirección, de 1 a 99999 |
| `fecha` | DATETIME | Sí | | fecha actual | Cuándo se creó el ticket |
| `estado` | ENUM | Sí | | `Pendiente` | `Pendiente`, `En proceso`, `Resuelto` |
| `tipo_trabajo` | ENUM | No | | NULL | `Cambio de lámpara quemada`, `Recambio a luz LED`, `Reparación de cableado`, `Poda de ramas que tapan la luz`, `Otro`. Se completa al resolver |
| `detalle_trabajo` | VARCHAR(100) | No | | NULL | Descripción corta. Solo cuando `tipo_trabajo` es `Otro` |
| `fecha_resolucion` | DATETIME | No | | NULL | Cuándo se marcó Resuelto. La pone el servidor con `NOW()` |
| `usuario_en_proceso_id` | INT | No | FK → `usuario` | NULL | Quién lo pasó a En proceso |
| `usuario_resuelto_id` | INT | No | FK → `usuario` | NULL | Quién lo marcó Resuelto |

**Reglas:**
- Índice `idx_direccion (calle_id, altura)`: acelera la búsqueda por dirección. **No es único**, porque un mismo foco puede tener varios tickets a lo largo del tiempo (se arregla y se vuelve a romper).
- Mientras el ticket está abierto, los campos del trabajo y de quién lo resolvió quedan vacíos (NULL).
- Los valores de `tipo_trabajo` tienen que coincidir con la constante `TIPOS_TRABAJO` del código (`includes/funciones.php`).

#### 5.4. vecino

Cada persona que reclamó, asociada a un ticket. Si cinco vecinos reclaman por el mismo foco, hay cinco filas con el mismo `nro_ticket`.

| Campo | Tipo | Obligatorio | Clave | Por defecto | Descripción / valores |
|---|---|---|---|---|---|
| `id` | INT | Sí | PK · AI | | Identificador único (se genera solo) |
| `nombre` | VARCHAR(50) | Sí | | | Nombre del vecino |
| `apellido` | VARCHAR(50) | Sí | | | Apellido |
| `telefono` | VARCHAR(20) | Sí | | | Teléfono de contacto (6 a 20 caracteres) |
| `nro_ticket` | INT | Sí | FK → `reclamo` | | Ticket al que pertenece el reclamo |
| `fecha` | DATETIME | Sí | | fecha actual | Cuándo reclamó este vecino |
| `usuario_id` | INT | No | FK → `usuario` | NULL | Qué empleado cargó este reclamo |

**Reglas:**
- El teléfono es texto y no número, porque puede llevar espacios, guiones o paréntesis, y porque no se hacen cuentas con él.
- `usuario_id` puede quedar vacío solo en los datos cargados antes de que existiera la trazabilidad.

### Módulo: Auditoría

#### 5.5. correccion

Historial de correcciones que hace el administrador. Funciona como un libro de actas: una fila por cada dato corregido.

| Campo | Tipo | Obligatorio | Clave | Por defecto | Descripción / valores |
|---|---|---|---|---|---|
| `id` | INT | Sí | PK · AI | | Identificador único (se genera solo) |
| `fecha` | DATETIME | Sí | | fecha actual | Cuándo se hizo la corrección |
| `usuario_id` | INT | Sí | FK → `usuario` | | Quién corrigió |
| `nro_ticket` | INT | Sí | FK → `reclamo` | | Ticket corregido |
| `vecino_id` | INT | No | FK → `vecino` | NULL | Vecino corregido. Queda vacío si se corrigió la dirección |
| `campo` | VARCHAR(30) | Sí | | | `Dirección`, `Nombre`, `Apellido` o `Teléfono` |
| `valor_anterior` | VARCHAR(150) | Sí | | | Lo que decía antes |
| `valor_nuevo` | VARCHAR(150) | Sí | | | Lo que quedó |
| `motivo` | VARCHAR(200) | Sí | | | Por qué se corrigió (de 5 a 200 caracteres) |

**Reglas:**
- Las filas de esta tabla nunca se modifican ni se borran.
- Se registran solo los campos que realmente cambiaron.

## 6. Datos iniciales que carga el script

`sql/base_reclamos.sql` crea la base desde cero y carga datos de ejemplo para la demostración:

| Tabla | Datos |
|---|---|
| `calle` | 10 calles: Av. San Martín, Belgrano, Rivadavia, Mitre, Sarmiento, Moreno, Av. Libertad, 9 de Julio, 25 de Mayo y Urquiza |
| `usuario` | 3 usuarios: `gonzalo` (administrador), `carla` (oficina) y `raul` (mantenimiento) |
| `reclamo` | 4 tickets: #1 Av. San Martín 1200 (Resuelto), #2 Rivadavia 450 (En proceso), #3 Sarmiento 800 (Pendiente) y #4 Av. San Martín 1200 (Pendiente: el mismo foco del #1, que se volvió a romper) |
| `vecino` | 6 vecinos. El ticket #3 tiene 3, para que se vea la prioridad |
| `correccion` | 1 corrección de ejemplo: el teléfono de un vecino del ticket #3 |

Las contraseñas de los usuarios de ejemplo están en el Manual de Usuario y en el Manual de Estrategias y Pruebas. Son solo para la demostración.

Además del script completo, la carpeta `sql/` tiene cuatro **migraciones**: scripts que agregan tablas o columnas a una base que ya está en uso, sin borrar datos (`mejora_trabajo_realizado.sql`, `mejora_login.sql`, `mejora_trazabilidad.sql` y `mejora_admin.sql`). Para una instalación nueva alcanza con `base_reclamos.sql`.

## 7. Permisos por rol

Los permisos no están en la base: los define la constante `PERMISOS` en `includes/sesion.php`, en un solo lugar.

| Pantalla | Oficina | Mantenimiento | Administrador |
|---|---|---|---|
| Inicio (`index.php`) | Sí | Sí | Sí |
| Nuevo reclamo (`nuevo_reclamo.php`) | Sí | No | Sí |
| Consultar estado (`consultar.php`) | Sí | No | Sí |
| Tickets abiertos (`mantenimiento.php`) | No | Sí | Sí |
| Administración (`admin*.php`) | No | No | Sí |

## 8. Observaciones

- Los valores de los campos ENUM se usan exactamente como están en la base, con sus mayúsculas y tildes (por ejemplo `En proceso`, `Cambio de lámpara quemada`).
- Los tickets y vecinos cargados antes de las mejoras de trabajo realizado y trazabilidad muestran "No registrado" en esos datos. Al reimportar `base_reclamos.sql` todos los datos de ejemplo quedan completos.
- Si la misma persona reclama por dos focos distintos, sus datos se repiten en dos filas de `vecino`. Es una simplificación aceptable para esta versión; una mejora futura sería separar una tabla de personas.
