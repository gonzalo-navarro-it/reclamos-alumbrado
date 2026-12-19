# Documento de Especificación de Requisitos del Sistema (DERS) — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA) · versión 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Fuentes:** análisis del Caso A (Oficina municipal de reclamos), código del sistema (`reclamos_prueba`), estructura de la base (`sql/base_reclamos.sql`) y guion de la demo

---

## 1. Introducción

### 1.1. Propósito

Este documento describe qué tiene que hacer el SRA y bajo qué condiciones: quiénes lo usan, qué funciones ofrece a cada rol, qué reglas tiene que respetar y qué requisitos técnicos y de calidad debe cumplir. Es la referencia para desarrollar, probar y mantener el sistema.

### 1.2. Alcance

El SRA es un sistema web para una oficina municipal que recibe reclamos de alumbrado público de los vecinos y los deriva al sector de mantenimiento. Reemplaza los cuadernos de cada empleado y la lista que se mandaba por mensaje. Cubre:

- usuarios, roles, inicio de sesión y permisos;
- registro de reclamos, con detección de reclamos repetidos por dirección;
- consulta del estado de un reclamo por dirección o por número de ticket;
- gestión de los tickets abiertos por parte de mantenimiento, ordenados por prioridad;
- registro del trabajo realizado al resolver un ticket;
- trazabilidad: quién cargó, quién tomó y quién resolvió cada reclamo;
- panel de administración: usuarios, calles, corrección de reclamos con historial y estadísticas.

**Fuera de alcance en esta versión:** avisos al vecino por SMS o correo, un portal para que el vecino cargue el reclamo por su cuenta, recuperación de contraseña por correo, mapas, filtros por fecha en las estadísticas, cambio de rol de un usuario ya creado, borrado o renombrado de calles y publicación en un hosting (por ahora funciona en un entorno local).

### 1.3. Definiciones y siglas

| Término | Significado |
|---|---|
| SRA | Sistema de Reclamos de Alumbrado |
| DERS | Documento de Especificación de Requisitos del Sistema |
| RF / RNF / RN | Requisito funcional / Requisito no funcional / Regla de negocio |
| Ticket | Registro de un foco con problemas. Tiene un número único y un estado |
| Foco | Punto de alumbrado identificado por calle y altura |
| Vecino | Persona que hace un reclamo. Varios vecinos pueden quedar en el mismo ticket |
| Reclamo duplicado | Reclamo por un foco que ya tiene un ticket abierto |
| Cuadrilla | Equipo de mantenimiento que hace el trabajo en la calle |
| Baja lógica | Marcar un registro como inactivo (`activo = 0`) en vez de borrarlo |
| Trazabilidad | Poder saber quién hizo cada acción y cuándo |
| Hash | Versión cifrada de una contraseña, que no se puede volver atrás |
| Sesión | Forma en que el sistema recuerda quién inició sesión mientras se pasa de una pantalla a otra |

### 1.4. Referencias

- Diccionario de Datos — SRA
- Diagramas de Casos de Uso — SRA
- Modelo Entidad-Relación — SRA
- Arquitectura del Software — SRA
- Manual de Usuario — SRA
- Manual de Estrategias y Pruebas — SRA
- Análisis del Caso A y documento *Solución — Grupo A* (Prácticas Profesionales)

## 2. Descripción general

### 2.1. Perspectiva del producto

Es un sistema nuevo, web y en línea. Nace del análisis del caso: la oficina **no sabe qué reclamos están pendientes y cuáles fueron resueltos**, porque cada empleado anota en su cuaderno, la lista viaja por mensaje y la información de resolución no vuelve a la oficina. Además, una misma dirección aparece varias veces y no queda claro si es el mismo reclamo.

La oficina ya tiene una computadora con conexión a Internet, así que el sistema no requiere comprar equipos. Es web porque mantenimiento tiene que poder actualizar el estado desde su propio dispositivo. Hoy funciona en un entorno local (XAMPP) y está preparado para publicarse en un hosting con PHP y MySQL.

### 2.2. Usuarios (actores)

| Rol | Quién es | Qué hace principalmente |
|---|---|---|
| Oficina | Empleados de la oficina de reclamos | Cargan los reclamos de los vecinos y consultan su estado |
| Mantenimiento | Responsable del sector de mantenimiento | Ve los tickets abiertos por prioridad, los pasa a En proceso y los resuelve registrando el trabajo |
| Administrador | Encargado de la oficina | Tiene todos los permisos. Además administra usuarios y calles, corrige reclamos mal cargados y ve estadísticas |

Fuera del sistema (entorno):

| Actor externo | Relación con el sistema |
|---|---|
| Vecino | Reclama por teléfono o en el mostrador. No usa el sistema: el empleado carga sus datos |
| Cuadrillas | Hacen el trabajo y le informan al responsable de mantenimiento, que lo registra |

### 2.3. Restricciones

- Servidor con PHP 8 o superior y la extensión `pdo_mysql`.
- Base MySQL o MariaDB con juego de caracteres `utf8mb4`.
- PHP sin frameworks ni librerías externas; HTML y CSS sin JavaScript.
- Requiere conexión: es un sistema web.
- Interfaz en español de Argentina.

### 2.4. Supuestos y dependencias

Algunos surgen de suposiciones del análisis del caso y deben confirmarse en el relevamiento:

- Las cuadrillas le informan los trabajos realizados al responsable de mantenimiento.
- El responsable de mantenimiento tiene un dispositivo con Internet (hoy recibe la lista por mensaje).
- Del vecino alcanza con registrar nombre, apellido y teléfono.
- El listado de calles del municipio se carga una sola vez al instalar el sistema.
- Cada usuario tiene un solo rol.

## 3. Requisitos funcionales

La columna **Rol** indica quién puede hacerlo. El administrador puede hacer todo.

### 3.1. Acceso y seguridad

| ID | Requisito | Rol |
|---|---|---|
| RF-01 | Iniciar sesión con usuario y contraseña | Todos |
| RF-02 | Cerrar sesión | Todos |
| RF-03 | Mostrar el menú y la pantalla de inicio según el rol | Todos |
| RF-04 | Impedir el acceso a cualquier pantalla sin sesión o sin permiso | Todos |
| RF-05 | Sacar del sistema, en el próximo clic, a un usuario que fue dado de baja | Todos |

### 3.2. Reclamos

| ID | Requisito | Rol |
|---|---|---|
| RF-06 | Registrar un reclamo eligiendo la calle de una lista, la altura y los datos del vecino | Oficina |
| RF-07 | Asignar automáticamente un número de ticket único a cada reclamo nuevo | Sistema |
| RF-08 | Detectar si la dirección ya tiene un ticket abierto y ofrecer sumar al vecino a ese ticket | Oficina |
| RF-09 | Si el empleado no acepta sumarlo, volver al formulario con los datos cargados, sin crear un ticket | Oficina |
| RF-10 | Consultar el estado por dirección, con todos los tickets de esa dirección (el más reciente primero) | Oficina |
| RF-11 | Consultar un ticket por número, con la lista de vecinos que reclamaron | Oficina |
| RF-12 | Mostrar el seguimiento de cada ticket: quién lo cargó, quién lo pasó a En proceso, quién lo resolvió y si fue corregido | Oficina |
| RF-13 | Mostrar el trabajo realizado y la fecha de resolución de los tickets resueltos | Oficina |

### 3.3. Mantenimiento

| ID | Requisito | Rol |
|---|---|---|
| RF-14 | Listar los tickets abiertos (Pendiente y En proceso) ordenados por prioridad | Mantenimiento |
| RF-15 | Pasar un ticket de Pendiente a En proceso | Mantenimiento |
| RF-16 | Marcar un ticket como Resuelto eligiendo el trabajo realizado de una lista (o "Otro" con una descripción) | Mantenimiento |

### 3.4. Administración

| ID | Requisito | Rol |
|---|---|---|
| RF-17 | Listar y crear usuarios, asignándoles un rol | Administrador |
| RF-18 | Cambiar la contraseña de un usuario | Administrador |
| RF-19 | Dar de baja y reactivar usuarios | Administrador |
| RF-20 | Listar las calles con su cantidad de tickets y agregar calles nuevas | Administrador |
| RF-21 | Corregir la dirección de un ticket o los datos de sus vecinos, indicando el motivo | Administrador |
| RF-22 | Ver el historial de correcciones de cada ticket | Administrador |
| RF-23 | Ver estadísticas: tickets por estado y trabajos realizados por tipo | Administrador |

## 4. Reglas de negocio

| ID | Regla |
|---|---|
| RN-01 | Un foco tiene un solo ticket abierto: no puede haber dos tickets en Pendiente o En proceso con la misma calle y altura |
| RN-02 | Si el último ticket de una dirección está Resuelto, un reclamo nuevo crea otro ticket (el foco se volvió a romper) |
| RN-03 | Los estados avanzan en orden: Pendiente → En proceso → Resuelto. No se saltean ni retroceden, y el estado siguiente lo calcula el servidor |
| RN-04 | Para resolver un ticket es obligatorio elegir el trabajo realizado. Si es "Otro", la descripción es obligatoria (hasta 100 caracteres) |
| RN-05 | Prioridad: primero los tickets con más vecinos; si empatan, el más antiguo |
| RN-06 | Los vecinos se conectan con su reclamo por el número de ticket, no por la dirección |
| RN-07 | Cada usuario tiene un solo rol. El administrador entra a todas las pantallas. El permiso se controla en el servidor en cada pantalla |
| RN-08 | Los usuarios no se borran: se dan de baja lógica. El administrador no puede darse de baja a sí mismo |
| RN-09 | El usuario que queda registrado en cada acción sale de la sesión, nunca de un dato del formulario |
| RN-10 | Toda corrección exige un motivo (de 5 a 200 caracteres) y registra cada dato cambiado con su valor anterior y el nuevo. El historial nunca se modifica ni se borra. Si no cambió ningún dato, no se guarda nada |
| RN-11 | Una corrección no puede mover un ticket abierto a una dirección que ya tiene otro ticket abierto |
| RN-12 | Las calles no se repiten, aunque se escriban con otras mayúsculas o sin tilde. No se borran ni se renombran, porque los tickets apuntan a ellas |
| RN-13 | Validaciones de datos: altura de 1 a 99999; nombre y apellido obligatorios (hasta 50 caracteres); teléfono de 6 a 20 caracteres (números, espacios, guiones, paréntesis o +); usuario de 3 a 30 caracteres sin tildes; contraseña de al menos 8 caracteres |

## 5. Requisitos no funcionales

| ID | Tipo | Requisito |
|---|---|---|
| RNF-01 | Seguridad | Las contraseñas se guardan con `password_hash` y se comprueban con `password_verify`. Nunca se guardan en texto |
| RNF-02 | Seguridad | Todas las consultas que usan datos del usuario son sentencias preparadas (PDO), para evitar la inyección SQL |
| RNF-03 | Seguridad | El login muestra el mismo mensaje si el usuario no existe o si la contraseña está mal, para no revelar qué usuarios existen |
| RNF-04 | Seguridad | Al iniciar sesión se genera un identificador de sesión nuevo. La cookie de sesión es HttpOnly y SameSite Lax |
| RNF-05 | Seguridad | Las carpetas `includes/`, `sql/` y `docs/` no son accesibles desde el navegador |
| RNF-06 | Seguridad | Todo dato que se muestra en pantalla se escapa con `htmlspecialchars` |
| RNF-07 | Integridad | Motor InnoDB con claves foráneas. Crear un ticket y guardar una corrección se hacen en una transacción: se guarda todo o nada |
| RNF-08 | Integridad | Después de guardar, la página redirige (Post/Redirect/Get): recargar no duplica el reclamo |
| RNF-09 | Integridad | Los datos se validan en el navegador (para comodidad) y en el servidor (para seguridad) |
| RNF-10 | Auditoría | Cada reclamo registra quién lo cargó, quién lo tomó y quién lo resolvió; cada corrección queda en un historial |
| RNF-11 | Usabilidad | Interfaz en español de Argentina, con botones grandes y pocos clics por tarea |
| RNF-12 | Usabilidad | Cada estado tiene un color (rojo, amarillo, verde) y además su nombre escrito, para no depender solo del color |
| RNF-13 | Usabilidad | Diseño responsive: la pantalla de mantenimiento se usa cómodamente en el celular |
| RNF-14 | Usabilidad | Fechas en formato dd/mm/aaaa hh:mm |
| RNF-15 | Mantenibilidad | Encabezado, pie, sesión, funciones, validaciones y estilos están en archivos compartidos: un cambio se hace en un solo lugar |
| RNF-16 | Compatibilidad | PHP 8+, MySQL o MariaDB con `utf8mb4`, navegadores actuales |
| RNF-17 | Disponibilidad | Si la base no responde, el sistema muestra un mensaje claro en lugar de un error técnico |

## 6. Estado actual (21/10/2026)

| Tema | Estado |
|---|---|
| Funciones de los tres roles | Desarrolladas y probadas en el entorno local |
| Login, permisos y trazabilidad | Desarrollados y probados |
| Panel de administración | Desarrollado y probado |
| Publicación en un hosting | Pendiente |
| Contraseñas | Son de demostración y deben cambiarse antes de un uso real |
| Datos de la base local | Incluyen datos de prueba. Antes de una demostración se reimporta `base_reclamos.sql` |
