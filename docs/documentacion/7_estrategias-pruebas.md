# Manual de Estrategias y Pruebas — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA) · versión 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Relacionado con:** DERS (requisitos RF, RNF y reglas RN), Casos de Uso (CU) y Manual de Usuario

---

## 1. Objetivo

Definir qué se va a probar, cómo, con qué, en cuánto tiempo y quién lo hace, para comprobar que el SRA cumple lo especificado en el DERS antes de usarlo con datos reales.

Una prueba compara lo que el sistema hace con lo que debería hacer. Si no coinciden, se registra un defecto, se corrige y se vuelve a probar.

## 2. Alcance

**Se prueba:**

- Ingreso, sesión y permisos de los 3 roles.
- Las funciones de cada rol (requisitos RF-01 a RF-23).
- Las reglas de negocio (RN-01 a RN-13), sobre todo la detección de duplicados y el orden de los estados.
- El flujo completo entre roles: la oficina carga, mantenimiento resuelve y la oficina consulta.
- Seguridad, usabilidad y diseño en celular.

**No se prueba en esta etapa:**

- Recuperación de contraseña por correo (no está implementada).
- Funcionamiento en un hosting (el sistema todavía no está publicado).
- Rendimiento con muchos usuarios simultáneos.

## 3. Estrategia

### 3.1. Niveles de prueba

| Nivel | Qué se prueba | Ejemplo en el SRA |
|---|---|---|
| Unitaria | Una pieza sola | La validación rechaza un teléfono con letras o una altura de 0 |
| Integración | Que las piezas se comuniquen bien | Al guardar un reclamo se crean juntas la fila de `reclamo` y la de `vecino` |
| Sistema | El sistema completo, de punta a punta | La oficina carga un reclamo, mantenimiento lo resuelve y la oficina lo ve Resuelto |
| Aceptación | Que sirva para el usuario real | El profesor recorre el sistema con el guion de la demo y el Manual de Usuario |

### 3.2. Tipos de prueba

| Tipo | Qué busca | Técnica |
|---|---|---|
| Funcional | Que cada función haga lo que dice el DERS | Caja negra: se usa la pantalla sin mirar el código |
| Permisos | Que cada rol vea y haga solo lo suyo | Entrar con cada rol e intentar abrir pantallas de otros roles escribiendo la dirección, y mandar formularios sin permiso |
| Validación de datos | Que no entren datos inválidos | Valores límite (altura 0, 1 y 99999), campos vacíos, duplicados, "Otro" sin descripción |
| Reglas de negocio | Que se respeten las reglas | Reclamos repetidos, foco que se vuelve a romper, doble clic en un estado |
| Seguridad | Que no se pueda entrar ni ver lo que no corresponde | Contraseña incorrecta, usuario inexistente, usuario dado de baja, acceso a carpetas protegidas |
| Usabilidad | Que se entienda sin ayuda | Un usuario nuevo carga un reclamo siguiendo solo el Manual de Usuario |
| Responsive | Que se vea bien en celular | Modo dispositivo del navegador (F12 → Ctrl+Shift+M) y celular real |
| Regresión | Que lo corregido no rompa otra cosa | Repetir los casos críticos después de cada mejora |

### 3.3. Enfoque

- **Basado en riesgo:** primero lo que más daño hace si falla (acceso, permisos, duplicados y estados), después lo demás.
- **Un caso, un resultado:** cada caso de prueba tiene pasos y un resultado esperado claro.
- **Por etapas:** el sistema se construyó en etapas y cada una se probó antes de pasar a la siguiente. Después de cada mejora se repitieron los casos principales (regresión).

## 4. Entorno de prueba

| Elemento | Detalle |
|---|---|
| Entorno | XAMPP (Apache + PHP 8.2 + MariaDB 10.4) en la PC del desarrollador |
| Datos de prueba | Los de `sql/base_reclamos.sql`: 10 calles, 4 tickets (uno de ellos, el mismo foco que se volvió a romper), 6 vecinos y 1 corrección. Se reimporta antes de cada ronda para empezar siempre igual |
| Usuarios de prueba | `gonzalo` / `Admin2026` (administrador) · `carla` / `Oficina2026` (oficina) · `raul` / `Mante2026` (mantenimiento) |
| Dos usuarios a la vez | Una ventana normal y otra de incógnito, porque las pestañas de una misma ventana comparten la sesión |
| Dispositivos | PC con Windows; celular simulado con el modo dispositivo del navegador |
| Herramientas | Herramientas de desarrollador del navegador, phpMyAdmin para verificar en la base lo que se guardó, y el guion de la demo |

## 5. Roles del equipo de pruebas

| Rol | Responsabilidad |
|---|---|
| Coordinador de pruebas | Arma el plan, ejecuta o reparte los casos y decide si se pasa a la etapa siguiente (Gonzalo Navarro) |
| Desarrollador | Corrige los defectos y avisa cuando están listos para volver a probar (Gonzalo Navarro, con asistencia de IA) |
| Tester independiente | Prueba sin conocer el código, como un usuario real. Lo ideal es un compañero que no hizo las pantallas |
| Usuario de aceptación | Prueba el sistema como lo usaría de verdad y da el visto bueno (el profesor) |

Conviene que el tester no sea quien hizo la pantalla: alguien que no conoce el código prueba como un usuario real.

## 6. Cronograma: tiempos y acciones

| # | Etapa | Acciones | Fecha | Estado |
|---|---|---|---|---|
| 1 | Base y estructura | Script SQL, conexión, encabezado y pie | 17/10/2026 | Hecho |
| 2 | Funciones de oficina | Nuevo reclamo (duplicados) y Consultar estado | 17/10/2026 | Hecho |
| 3 | Funciones de mantenimiento | Tickets abiertos, estados y prioridad | 17/10/2026 | Hecho |
| 4 | Mejoras | Búsqueda por ticket y trabajo realizado | 18/10/2026 | Hecho |
| 5 | Acceso y seguridad | Login, roles, permisos y carpetas protegidas | 19/10/2026 | Hecho |
| 6 | Trazabilidad | Quién cargó, tomó y resolvió | 19/10/2026 | Hecho |
| 7 | Administración | Usuarios, calles, correcciones y estadísticas | 20/10/2026 | Hecho |
| 8 | Regresión final | Reimportar la base y recorrer el guion completo | Antes de la presentación | Pendiente |
| 9 | Aceptación | Recorrido con el profesor | Día de la presentación | Pendiente |

```mermaid
gantt
    title Plan de pruebas SRA v1.0
    dateFormat YYYY-MM-DD
    section Construcción y pruebas por etapa
    Base, oficina y mantenimiento      :done, e1, 2026-10-17, 1d
    Mejoras                            :done, e2, 2026-10-18, 1d
    Acceso, seguridad y trazabilidad   :done, e3, 2026-10-19, 1d
    Administración                     :done, e4, 2026-10-20, 1d
    section Cierre
    Regresión final con el guion       :e5, 2026-10-22, 1d
    Aceptación con el profesor         :e6, after e5, 1d
```

## 7. Casos de prueba

**Prioridad:** Alta (bloquea el uso o expone datos), Media (afecta una función), Baja (detalle visual o de texto).
**Resultado:** ✅ aprobado · ❌ fallido (con el número de defecto) · ⏳ pendiente. Los resultados son de la ejecución en el entorno local durante el desarrollo (20/10/2026).

### 7.1. Acceso y seguridad

| ID | Caso | Pasos | Resultado esperado | Prior. | Req. | Resultado |
|---|---|---|---|---|---|---|
| P-01 | Ingreso correcto | Entrar con cada usuario de prueba | Va a su pantalla, con el menú de su rol y su nombre arriba | Alta | RF-01, RF-03 | ✅ |
| P-02 | Contraseña incorrecta | `carla` con la contraseña `123` | "Usuario o contraseña incorrectos." y no entra | Alta | RF-01 | ✅ |
| P-03 | Usuario inexistente | Un usuario que no existe | El mismo mensaje que en P-02 | Media | RNF-03 | ✅ |
| P-04 | Sin sesión | Abrir `mantenimiento.php` sin haber iniciado sesión | Lleva al login | Alta | RF-04 | ✅ |
| P-05 | Pantalla de otro rol | Con Carla, escribir `mantenimiento.php` | Vuelve al inicio con "No tenés permiso para entrar a esa pantalla." | Alta | RF-04, RN-07 | ✅ |
| P-06 | Administración sin permiso | Con Carla o Raúl, escribir `admin.php` | Mismo aviso; no ven "Administración" en el menú | Alta | RN-07 | ✅ |
| P-07 | Formulario sin permiso | Mandar como Carla el formulario de crear usuario | No se crea nada | Alta | RN-07 | ✅ |
| P-08 | Usuario dado de baja | Poner `activo = 0` a un usuario con la sesión abierta y hacer clic | Lo saca: "Tu usuario está desactivado" | Alta | RF-05 | ✅ |
| P-09 | Carpeta protegida | Abrir `sql/base_reclamos.sql` en el navegador | 403 Forbidden | Alta | RNF-05 | ✅ |
| P-10 | Cerrar sesión | Tocar Cerrar sesión | Vuelve al login con "Cerraste sesión correctamente" | Media | RF-02 | ✅ |

### 7.2. Funcionales por rol

**Oficina**

| ID | Caso | Pasos | Resultado esperado | Prior. | Req. | Resultado |
|---|---|---|---|---|---|---|
| P-11 | Reclamo nuevo | Cargar Belgrano 300 con un vecino | Ticket nuevo en Pendiente, con 1 vecino | Alta | RF-06, RF-07 | ✅ |
| P-12 | Reclamo repetido | Cargar Sarmiento 800 → "Sí, sumar" | Avisa del ticket #3 y el vecino se suma; el #3 pasa a 4 vecinos | Alta | RF-08, RN-01 | ✅ |
| P-13 | No sumar | En un aviso de duplicado, "No, volver al formulario" | Vuelve con los datos cargados, sin crear ticket | Media | RF-09 | ✅ |
| P-14 | Foco que se volvió a romper | Cargar Av. San Martín 1200 | Avisa del #4 (Pendiente) y no del #1 (Resuelto) | Alta | RN-02 | ✅ |
| P-15 | Datos inválidos | Guardar con teléfono `abc` | Error en rojo; los demás datos siguen cargados | Media | RN-13 | ✅ |
| P-16 | Recargar después de guardar | Guardar y apretar F5 | No se carga dos veces | Media | RNF-08 | ✅ |
| P-17 | Consulta por dirección | Buscar Av. San Martín 1200 | Aparecen el #4 Pendiente y debajo el #1 Resuelto | Alta | RF-10 | ✅ |
| P-18 | Consulta por número | Buscar el ticket 4 | Datos del ticket, vecinos y seguimiento | Alta | RF-11, RF-12 | ✅ |
| P-19 | Ticket inexistente | Buscar el ticket 999 | "No existe el ticket #999. Revisá el número." | Baja | RF-11 | ✅ |

**Mantenimiento**

| ID | Caso | Pasos | Resultado esperado | Prior. | Req. | Resultado |
|---|---|---|---|---|---|---|
| P-20 | Orden por prioridad | Entrar como Raúl con los datos de ejemplo | Primero el #3 (3 vecinos); los empatados, del más antiguo al más nuevo | Alta | RF-14, RN-05 | ✅ |
| P-21 | Tomar un ticket | "Pasar a En proceso" en un Pendiente | Chip amarillo y botón "Marcar Resuelto" | Alta | RF-15, RN-03 | ✅ |
| P-22 | Resolver sin trabajo | "Marcar Resuelto" sin elegir nada | El navegador pide elegir una opción | Media | RN-04 | ✅ |
| P-23 | "Otro" vacío | Elegir "Otro", dejar la descripción vacía y resolver | Error en rojo; el ticket sigue En proceso | Media | RN-04 | ✅ |
| P-24 | Resolver | Elegir "Recambio a luz LED" y resolver | Sale de la lista; en Consultar figura Resuelto con el trabajo y la fecha | Alta | RF-16 | ✅ |
| P-25 | Doble envío | Después de cambiar un estado, volver atrás y apretar el mismo botón | Aviso rojo; el ticket no avanza otro estado | Alta | RN-03 | ✅ |

**Administrador**

| ID | Caso | Pasos | Resultado esperado | Prior. | Req. | Resultado |
|---|---|---|---|---|---|---|
| P-26 | Contraseñas distintas | Crear un usuario con dos contraseñas diferentes | "Las dos contraseñas no coinciden." | Media | RF-17 | ✅ |
| P-27 | Usuario repetido | Crear el usuario `CARLA` | Lo rechaza porque ya existe | Media | RF-17 | ✅ |
| P-28 | Baja y reactivación | Crear `ana`, darla de baja, intentar entrar, reactivar | Dada de baja no entra; reactivada vuelve a entrar | Alta | RF-19, RN-08 | ✅ |
| P-29 | Baja propia | Buscar el botón en la propia fila | No aparece; si se fuerza, el servidor lo rechaza | Media | RN-08 | ✅ |
| P-30 | Calle repetida | Agregar `mitre` | "La calle "Mitre" ya está cargada." | Media | RN-12 | ✅ |
| P-31 | Calle nueva | Agregar Av. Pellegrini | Aparece en la lista y en el desplegable de Nuevo reclamo | Media | RF-20 | ✅ |
| P-32 | Corrección | Cambiar un teléfono con motivo | "Corrección guardada" y una fila nueva en el historial | Alta | RF-21, RN-10 | ✅ |
| P-33 | Corrección sin cambios | Guardar sin modificar nada | "No cambiaste ningún dato" | Baja | RN-10 | ✅ |
| P-34 | Corrección a dirección ocupada | Mover el ticket 4 a Sarmiento 800 | "En esa dirección ya está abierto el ticket #3…" | Alta | RN-11 | ✅ |
| P-35 | Estadísticas | Comparar los números con Mantenimiento y Consultar | Coinciden | Media | RF-23 | ✅ |

### 7.3. Integración entre roles (flujos completos)

| ID | Caso | Pasos | Resultado esperado | Prior. | Req. | Resultado |
|---|---|---|---|---|---|---|
| P-36 | Trazabilidad completa | Carla carga Moreno 100, Gonzalo suma otro vecino, Raúl lo toma y lo resuelve, Carla consulta el ticket | Seguimiento: "Cargado por Carla Medina · En proceso por Raúl Sosa · Resuelto por Raúl Sosa"; un vecino cargado por Carla y otro por Gonzalo | Alta | RF-12, RN-09 | ✅ |
| P-37 | Guion de la demo | Reimportar la base y seguir `docs/guion_demo.md` de principio a fin | Todos los resultados del guion coinciden | Alta | Todos | ⏳ |

### 7.4. Usabilidad y celular

| ID | Caso | Pasos | Resultado esperado | Prior. | Req. | Resultado |
|---|---|---|---|---|---|---|
| P-38 | Vista celular | Mantenimiento en modo dispositivo (F12 → Ctrl+Shift+M) | Una tarjeta por fila y botones a todo el ancho | Media | RNF-13 | ✅ |
| P-39 | Celular real | Entrar desde un celular | Se ve y se usa bien | Media | RNF-13 | ⏳ (requiere publicar el sistema) |
| P-40 | Otros navegadores | Recorrer las pantallas en Firefox y Safari | Se ven igual | Baja | RNF-16 | ⏳ |
| P-41 | Usuario nuevo | Alguien que no conoce el sistema carga un reclamo con el Manual de Usuario | Lo logra sin ayuda | Media | RNF-11 | ⏳ |

## 8. Criterios

**Para empezar (entrada):**

- XAMPP con Apache y MySQL iniciados.
- La base reimportada con `base_reclamos.sql`.
- Los usuarios de prueba disponibles.

**Para terminar (salida):**

- Se ejecutaron todos los casos.
- Ningún defecto Crítico ni Alto abierto.
- Los casos de prioridad Alta aprobados en la regresión final.
- Visto bueno en la prueba de aceptación.

**Para suspender:** si falla el acceso (P-01) o la conexión a la base, se frena todo hasta resolverlo, porque ningún otro caso se puede ejecutar.

## 9. Gestión de defectos

### 9.1. Severidad

| Severidad | Qué significa | Ejemplo | Tiempo para corregir |
|---|---|---|---|
| Crítica | El sistema no se puede usar o expone datos | No conecta a la base; un rol entra a pantallas de otro | Inmediato, antes de seguir |
| Alta | Una función principal no anda | No detecta un reclamo repetido | 1 día |
| Media | Una función anda mal pero hay forma de seguir | Un mensaje de error sale vacío | 2 días |
| Baja | Detalle visual o de texto | Un título mal escrito | Cuando haya tiempo |

### 9.2. Ciclo de un defecto

Nuevo → Asignado al desarrollador → Corregido → Re-probado → Cerrado (o Reabierto si sigue fallando).

### 9.3. Plantilla de reporte

| Campo | Ejemplo |
|---|---|
| N.º | D-001 |
| Caso | P-30 |
| Título | Al agregar una calle con caracteres inválidos, el mensaje de error sale vacío |
| Rol / navegador | Administrador / Chrome |
| Pasos para reproducir | 1. Entrar como administrador. 2. Calles. 3. Agregar un nombre con caracteres inválidos |
| Resultado esperado | Un mensaje que pida ingresar el nombre |
| Resultado obtenido | Mensaje vacío |
| Severidad | Media |
| Evidencia | Captura de pantalla |
| Estado | Cerrado (corregido durante el desarrollo) |

## 10. Observaciones de la revisión previa

Al revisar el código para armar la documentación aparecieron estos puntos:

| Punto | Caso que lo verifica | Severidad estimada |
|---|---|---|
| Las contraseñas de demostración están en el script de la base | Antes de un uso real | Alta (solo para producción) |
| Los formularios no usan un token CSRF; la cookie SameSite Lax reduce el riesgo | Prueba de seguridad adicional | Media |
| Si una misma persona reclama por dos focos, sus datos se repiten en `vecino` | Observación de diseño | Baja |
| Las pantallas no se actualizan solas; hay que recargar para ver cambios de otro usuario | P-37 | Baja |
| La base local tiene datos de pruebas (por ejemplo, usuarios creados al probar) | Requisito de entrada: reimportar | — |
| No hay recuperación de contraseña por correo | Fuera de alcance (documentado) | — |

## 11. Entregables de las pruebas

1. Este plan.
2. La planilla de casos con el resultado de cada ejecución (sección 7).
3. El registro de defectos.
4. El guion de la demo (`docs/guion_demo.md`), que sirve como prueba de aceptación.
5. Un informe final: casos ejecutados, aprobados y fallidos, defectos por severidad y pendientes.
