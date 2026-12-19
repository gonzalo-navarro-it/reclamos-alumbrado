# Modelo Entidad-Relación — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA) · versión 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Fuente:** estructura de la base del sistema (`sql/base_reclamos.sql`)

---

## 1. Qué es este documento

El modelo entidad-relación (MER) muestra qué entidades guarda el sistema (reclamos, vecinos, calles…) y cómo se relacionan entre sí. La base es relacional: la información no se repite en cada tabla, sino que una tabla guarda el id de otra (clave foránea) y así se puede cruzar la información.

El detalle de cada campo está en el Diccionario de Datos. Acá importa la estructura: entidades, claves y relaciones.

## 2. Resumen

| Dato | Valor |
|---|---|
| Entidades (tablas) | 5 |
| Relaciones (claves foráneas) | 8 |
| Entidad central | `reclamo` |
| Catálogos | `calle` |
| Tabla de auditoría | `correccion` |

## 3. Cómo leer los diagramas

Los diagramas usan la notación "pata de gallo" (crow's foot):

| Símbolo | Significado |
|---|---|
| `\|\|` | exactamente uno (la clave foránea es obligatoria) |
| `\|o` | cero o uno (la clave foránea puede quedar vacía) |
| `o{` | cero o muchos |
| PK | clave primaria |
| FK | clave foránea |
| UK | valor único |

El texto sobre cada línea es el campo que hace la relación. Por ejemplo, `reclamo ||--o{ vecino : "nro_ticket"` se lee: un reclamo puede tener muchos vecinos, y cada vecino pertenece a exactamente un reclamo (a través de `nro_ticket`).

## 4. Decisiones de diseño (las que hay que saber explicar)

### 4.1. El foco y la persona van en tablas separadas

El problema del caso era que "una misma dirección aparece dos veces y no queda claro si es el mismo reclamo". Por eso se separa:

- **`reclamo`**: el foco roto (dirección y estado).
- **`vecino`**: cada persona que reclamó por ese foco.

Si cinco vecinos reclaman por el mismo foco, hay **un** ticket con **cinco** vecinos. Cuando mantenimiento lo resuelve, el estado cambia una sola vez y todos los vecinos ven "Resuelto".

### 4.2. Se conectan por número de ticket, no por dirección

La dirección no sirve para conectar `vecino` con `reclamo`, porque un mismo foco se puede arreglar y volver a romper: tendría dos tickets con la misma dirección y no se sabría a cuál pertenece cada vecino. El número de ticket, en cambio, es un **identificador único** que nunca se repite.

Por la misma razón, el índice de dirección (`calle_id`, `altura`) **no es único**.

### 4.3. La calle es una tabla, no un texto

Si la dirección se escribiera a mano, "Av. San Martín 123" y "san martin 123" serían dos direcciones distintas y la detección de duplicados fallaría. Con la tabla `calle`, el empleado elige de una lista y escribe solo la altura.

### 4.4. Varias relaciones con la misma entidad

`reclamo` apunta dos veces a `usuario`, cada vez con un significado distinto: `usuario_en_proceso_id` (quién lo tomó) y `usuario_resuelto_id` (quién lo resolvió). `vecino.usuario_id` dice quién cargó cada reclamo y `correccion.usuario_id`, quién hizo cada corrección. Así se logra la **trazabilidad**.

### 4.5. El historial va en una tabla propia

Una columna "corregido por" en `reclamo` se pisaría con cada corrección nueva. La tabla `correccion` guarda una fila por cada dato cambiado, con el valor anterior, el nuevo, quién, cuándo y por qué, y nunca se modifica.

### 4.6. ENUM para listas fijas, tabla para listas que crecen

`estado`, `tipo_trabajo` y `rol` son listas cortas y fijas: se guardan como ENUM y la propia base impide valores inventados. Las calles, en cambio, crecen cuando se abre un barrio nuevo: por eso son una tabla que el administrador puede ampliar.

### 4.7. Baja lógica protegida por las claves foráneas

Como `reclamo`, `vecino` y `correccion` apuntan a `usuario`, la base no deja borrar a un usuario con historial. Para que un empleado que se va deje de entrar, se lo marca `activo = 0` y su historial queda intacto.

## 5. Ejemplo: cómo llega el "Resuelto" de mantenimiento al vecino que llama

Es el recorrido que resuelve el problema central del caso:

```mermaid
flowchart LR
    U["usuario<br/>(mantenimiento)"] -->|usuario_resuelto_id| R["reclamo<br/>#5 · Resuelto"]
    R -->|nro_ticket| V1["vecino<br/>María"]
    R -->|nro_ticket| V2["vecino<br/>Roberto"]
    C["calle<br/>Mitre"] -->|calle_id| R
```

Mantenimiento cambia el estado en **una sola fila** de `reclamo`. Como los dos vecinos apuntan a esa fila por `nro_ticket`, cuando cualquiera de los dos llama, la oficina ve el mismo estado.

## 6. Diagrama general (todas las entidades, sin atributos)

```mermaid
erDiagram
    calle ||--o{ reclamo : "calle_id"
    reclamo ||--o{ vecino : "nro_ticket"
    usuario |o--o{ vecino : "usuario_id"
    usuario |o--o{ reclamo : "usuario_en_proceso_id"
    usuario |o--o{ reclamo : "usuario_resuelto_id"
    reclamo ||--o{ correccion : "nro_ticket"
    vecino |o--o{ correccion : "vecino_id"
    usuario ||--o{ correccion : "usuario_id"
```

## 7. Diagrama con atributos

```mermaid
erDiagram
    direction LR
    calle {
        INT id PK
        VARCHAR nombre UK
    }
    usuario {
        INT id PK
        VARCHAR nombre
        VARCHAR apellido
        VARCHAR usuario UK
        VARCHAR clave "hash"
        ENUM rol
        TINYINT activo
    }
    reclamo {
        INT nro_ticket PK
        INT calle_id FK
        INT altura
        DATETIME fecha
        ENUM estado
        ENUM tipo_trabajo
        VARCHAR detalle_trabajo
        DATETIME fecha_resolucion
        INT usuario_en_proceso_id FK
        INT usuario_resuelto_id FK
    }
    vecino {
        INT id PK
        VARCHAR nombre
        VARCHAR apellido
        VARCHAR telefono
        INT nro_ticket FK
        DATETIME fecha
        INT usuario_id FK
    }
    correccion {
        INT id PK
        DATETIME fecha
        INT usuario_id FK
        INT nro_ticket FK
        INT vecino_id FK
        VARCHAR campo
        VARCHAR valor_anterior
        VARCHAR valor_nuevo
        VARCHAR motivo
    }
    calle ||--o{ reclamo : "calle_id"
    reclamo ||--o{ vecino : "nro_ticket"
    usuario |o--o{ vecino : "usuario_id"
    usuario |o--o{ reclamo : "usuario_en_proceso_id / usuario_resuelto_id"
    reclamo ||--o{ correccion : "nro_ticket"
    vecino |o--o{ correccion : "vecino_id"
    usuario ||--o{ correccion : "usuario_id"
```

## 8. Cardinalidades principales, en palabras

- Una **calle** puede tener muchos reclamos; cada reclamo está en exactamente una calle.
- Un **reclamo** puede tener muchos vecinos; cada vecino pertenece a exactamente un reclamo.
- Un **usuario** puede haber cargado muchos vecinos; cada vecino lo cargó como máximo un usuario (puede faltar en datos anteriores a la trazabilidad).
- Un **usuario** puede haber tomado y resuelto muchos reclamos; cada reclamo tiene como máximo un usuario que lo tomó y uno que lo resolvió (vacíos mientras no ocurra).
- Un **reclamo** puede tener muchas correcciones; cada corrección es de exactamente un reclamo.
- Un **vecino** puede tener muchas correcciones; una corrección puede no ser de un vecino (si se corrigió la dirección).
- Un **usuario** puede haber hecho muchas correcciones; cada corrección la hizo exactamente un usuario.
