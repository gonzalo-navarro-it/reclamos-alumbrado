# Diagramas de Casos de Uso — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA) · versión 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Fuentes:** código del sistema (menú y permisos por rol), estructura de la base y análisis del Caso A

---

## 1. Qué es este documento

Un caso de uso es algo concreto que un usuario hace con el sistema para lograr un objetivo ("cargar un reclamo", "resolver un ticket"). Un actor es quien lo hace: en el SRA, cada rol. Este documento muestra qué puede hacer cada rol y cómo se relacionan los actores con las funciones del sistema.

## 2. Actores

| Actor | Descripción | Pantallas a las que entra |
|---|---|---|
| Oficina | Empleados de la oficina de reclamos | Inicio, Nuevo reclamo, Consultar estado |
| Mantenimiento | Responsable del sector de mantenimiento | Inicio, Tickets abiertos |
| Administrador | Encargado de la oficina | Todas, incluida Administración |

**Usuario** es el actor general: todos los roles heredan de él los casos de uso comunes (iniciar y cerrar sesión). Es una generalización: cada rol "es un" usuario. El **administrador**, además, puede hacer todo lo que hacen oficina y mantenimiento.

**Actores externos (entorno):** el **vecino** y las **cuadrillas** no usan el sistema. El vecino reclama por teléfono o en el mostrador y el empleado carga sus datos. Las cuadrillas le informan su trabajo al responsable de mantenimiento, que lo registra.

## 3. Relaciones entre casos de uso

- **«include» (incluye):** un caso de uso usa siempre a otro. Todos los casos de uso incluyen **Iniciar sesión**, porque no se puede hacer nada sin estar autenticado y con el permiso correspondiente. **Marcar resuelto** incluye **Registrar trabajo realizado**, y **Corregir reclamo** incluye **Registrar en el historial**.
- **«extend» (extiende):** un caso de uso agrega algo opcional a otro. **Sumar vecino a un ticket existente** extiende a **Registrar reclamo**: solo ocurre cuando la dirección ya tiene un ticket abierto.

## 4. Lista de casos de uso

| ID | Caso de uso | Actores |
|---|---|---|
| CU-01 | Iniciar sesión | Todos |
| CU-02 | Cerrar sesión | Todos |
| CU-03 | Registrar reclamo | Oficina, Administrador |
| CU-04 | Sumar vecino a un ticket existente | Oficina, Administrador |
| CU-05 | Consultar estado por dirección | Oficina, Administrador |
| CU-06 | Consultar ticket por número | Oficina, Administrador |
| CU-07 | Ver tickets abiertos por prioridad | Mantenimiento, Administrador |
| CU-08 | Pasar ticket a En proceso | Mantenimiento, Administrador |
| CU-09 | Marcar ticket como Resuelto | Mantenimiento, Administrador |
| CU-10 | Gestionar usuarios (crear, cambiar contraseña, dar de baja, reactivar) | Administrador |
| CU-11 | Gestionar calles | Administrador |
| CU-12 | Corregir reclamo | Administrador |
| CU-13 | Ver estadísticas | Administrador |

## 5. Diagramas

Se dibujan con un diagrama de flujo: el actor es el círculo, los casos de uso son las cápsulas y el rectángulo es el límite del sistema.

### 5.1. Diagrama general: generalización de actores

```mermaid
flowchart LR
    U((Usuario))
    O((Oficina)) -. es un .-> U
    M((Mantenimiento)) -. es un .-> U
    A((Administrador)) -. es un .-> U
    subgraph SRA["Sistema de Reclamos de Alumbrado"]
        CU01([CU-01 Iniciar sesión])
        CU02([CU-02 Cerrar sesión])
    end
    U --- CU01
    U --- CU02
```

### 5.2. Oficina

```mermaid
flowchart LR
    O((Oficina))
    subgraph SRA["Sistema de Reclamos de Alumbrado"]
        CU03([CU-03 Registrar reclamo])
        CU04([CU-04 Sumar vecino a ticket existente])
        CU05([CU-05 Consultar estado por dirección])
        CU06([CU-06 Consultar ticket por número])
        CU01([CU-01 Iniciar sesión])
    end
    O --- CU03
    O --- CU05
    O --- CU06
    CU04 -. extend .-> CU03
    CU03 -. include .-> CU01
    CU05 -. include .-> CU01
    CU06 -. include .-> CU01
```

### 5.3. Mantenimiento

```mermaid
flowchart LR
    M((Mantenimiento))
    subgraph SRA["Sistema de Reclamos de Alumbrado"]
        CU07([CU-07 Ver tickets abiertos])
        CU08([CU-08 Pasar a En proceso])
        CU09([CU-09 Marcar Resuelto])
        TR([Registrar trabajo realizado])
        CU01([CU-01 Iniciar sesión])
    end
    M --- CU07
    M --- CU08
    M --- CU09
    CU09 -. include .-> TR
    CU07 -. include .-> CU01
```

### 5.4. Administrador

```mermaid
flowchart LR
    A((Administrador))
    subgraph SRA["Sistema de Reclamos de Alumbrado"]
        CU10([CU-10 Gestionar usuarios])
        CU11([CU-11 Gestionar calles])
        CU12([CU-12 Corregir reclamo])
        HI([Registrar en el historial])
        CU13([CU-13 Ver estadísticas])
        TODO([Todos los casos de Oficina y Mantenimiento])
    end
    A --- CU10
    A --- CU11
    A --- CU12
    A --- CU13
    A --- TODO
    CU12 -. include .-> HI
```

### 5.5. Interacción entre roles: el recorrido de un reclamo

Es el flujo que resuelve el problema central del caso: la información de resolución vuelve a la oficina.

```mermaid
sequenceDiagram
    actor V as Vecino
    actor O as Oficina
    participant S as SRA
    actor M as Mantenimiento
    V->>O: Reclama por teléfono o en el mostrador
    O->>S: Registra el reclamo (calle + altura + datos)
    S-->>O: Ticket #5 Pendiente (o aviso de ticket abierto)
    O-->>V: Le da el número de ticket
    M->>S: Ve los tickets abiertos por prioridad
    M->>S: Pasa el #5 a En proceso
    Note over M: La cuadrilla hace el trabajo e informa al responsable
    M->>S: Marca Resuelto y registra el trabajo
    V->>O: Consulta cómo va su reclamo
    O->>S: Busca por número o dirección
    S-->>O: Resuelto, con trabajo, fecha y quién lo resolvió
    O-->>V: Le informa el estado sin llamar a nadie
```

## 6. Especificación de los casos de uso principales

### CU-01 Iniciar sesión

| | |
|---|---|
| **Actor** | Cualquier usuario |
| **Objetivo** | Entrar al sistema con su rol |
| **Precondición** | El usuario existe y está activo |
| **Flujo principal** | 1. El usuario ingresa usuario y contraseña. 2. El sistema busca el usuario y compara la contraseña con el hash guardado (`password_verify`). 3. Genera un identificador de sesión nuevo y guarda los datos del usuario en la sesión. 4. Lo lleva a su pantalla: oficina a Nuevo reclamo, mantenimiento a Tickets abiertos, administrador al Inicio |
| **Flujo alternativo** | 2a. Usuario inexistente o contraseña incorrecta: muestra "Usuario o contraseña incorrectos." (el mismo mensaje en los dos casos) y no entra. 2b. Usuario dado de baja: muestra "Tu usuario está desactivado. Consultá con el administrador." |
| **Postcondición** | Sesión abierta, con el menú según el rol |
| **Tablas** | `usuario` |

### CU-03 Registrar reclamo (y CU-04 Sumar vecino)

| | |
|---|---|
| **Actor** | Oficina (también Administrador) |
| **Objetivo** | Registrar el reclamo de un vecino sin duplicar tickets |
| **Precondición** | Sesión iniciada con permiso. La calle está cargada en el sistema |
| **Flujo principal** | 1. El empleado elige la calle, escribe la altura y los datos del vecino. 2. El sistema valida los datos. 3. Busca un ticket abierto (Pendiente o En proceso) en esa calle y altura. 4. Si no hay, crea un ticket nuevo en Pendiente y guarda al vecino, en una transacción. 5. Muestra el número de ticket, que el empleado le comunica al vecino |
| **Flujo alternativo** | 2a. Datos inválidos: muestra los errores y conserva lo escrito. 3a. Hay un ticket abierto: muestra "Ya existe el ticket #N (estado). ¿Sumar este vecino al reclamo?". Si acepta (CU-04), el vecino se guarda en ese ticket; si no, vuelve al formulario sin crear nada |
| **Postcondición** | El vecino queda asociado a un ticket y registrado quién lo cargó |
| **Tablas** | `calle`, `reclamo`, `vecino` |

### CU-09 Marcar ticket como Resuelto

| | |
|---|---|
| **Actor** | Mantenimiento (también Administrador) |
| **Objetivo** | Cerrar un ticket dejando registrado qué se hizo |
| **Precondición** | El ticket está En proceso |
| **Flujo principal** | 1. El responsable elige el trabajo realizado de la lista. 2. Aprieta "Marcar Resuelto". 3. El sistema valida el tipo de trabajo y que el ticket siga En proceso. 4. Guarda el estado Resuelto, el trabajo, la fecha de resolución (del servidor) y el usuario de la sesión |
| **Flujo alternativo** | 1a. Elige "Otro": tiene que describir qué se hizo; si lo deja vacío, el ticket no cambia y aparece un error. 3a. El ticket ya no está En proceso (por ejemplo, doble clic): no se modifica y se avisa |
| **Postcondición** | El ticket sale de la lista de abiertos y la oficina lo ve Resuelto |
| **Tablas** | `reclamo`, `usuario` |

### CU-12 Corregir reclamo

| | |
|---|---|
| **Actor** | Administrador |
| **Objetivo** | Corregir un dato mal cargado sin perder el rastro del cambio |
| **Precondición** | El ticket existe |
| **Flujo principal** | 1. Busca el ticket por número. 2. El sistema muestra la dirección y los vecinos con sus datos actuales. 3. El administrador cambia lo que está mal y escribe el motivo. 4. El sistema valida, compara campo por campo y, en una transacción, guarda los cambios y una fila de historial por cada dato modificado |
| **Flujo alternativo** | 3a. Sin motivo: no deja guardar. 4a. No cambió ningún dato: avisa y no guarda. 4b. El ticket está abierto y la nueva dirección ya tiene otro ticket abierto: se rechaza |
| **Postcondición** | Los datos quedan corregidos y en Consultar estado aparece "Corregido por…" |
| **Tablas** | `reclamo`, `vecino`, `correccion`, `usuario` |
