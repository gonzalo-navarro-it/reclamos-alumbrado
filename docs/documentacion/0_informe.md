# Informe del proyecto — Sistema de Reclamos de Alumbrado (SRA)

**Alumno:** Gonzalo Navarro
**Materia:** Prácticas Profesionales
**Caso:** A — Oficina municipal de reclamos (análisis en grupo con Axel y Valen)
**Fecha:** 21/10/2026

---

## 1. Punto de partida

El caso describe una oficina municipal que recibe reclamos de alumbrado por teléfono y en el mostrador. Cada empleado anota en su propio cuaderno, al final de la mañana la lista se manda por mensaje a mantenimiento y las cuadrillas informan lo realizado al regresar.

El **problema central** que definimos en el análisis es que **la oficina no sabe qué reclamos están pendientes y cuáles fueron resueltos**: cuando un vecino consulta, los empleados tienen que buscar mensajes o llamar a mantenimiento. Además, una misma dirección aparece repetida y no se sabe si es el mismo reclamo.

## 2. La solución

En la clase se habilitó desarrollar un software como propuesta. Desarrollé un **sistema web de gestión de reclamos que funciona con tickets**:

- La oficina carga cada reclamo eligiendo la calle de una lista y la altura. Si esa dirección ya tiene un ticket abierto, el sistema lo detecta y suma al vecino a ese ticket en lugar de duplicarlo.
- Mantenimiento ve los tickets abiertos ordenados por prioridad (los que reclamaron más vecinos primero) y cambia su estado desde el celular: Pendiente → En proceso → Resuelto, registrando el trabajo realizado.
- Así **la información de resolución vuelve a la oficina**: el empleado busca por número o por dirección y le responde al vecino en el momento.

**Por qué es adecuada a los recursos:** la oficina ya tiene una computadora con Internet, así que no hay que comprar equipos. Tiene que ser web porque, si fuera local, la información quedaría solo en la computadora de la oficina y mantenimiento no podría actualizar los estados.

## 3. Cómo lo trabajé

1. **Análisis del caso:** organización, actores, proceso, hechos y suposiciones, y problema central.
2. **Diseño:** requerimientos atados a hechos del caso, estados del ticket, modelo de datos y pantallas.
3. **Desarrollo por etapas**, probando cada una antes de pasar a la siguiente: base de datos, pantallas de oficina, pantalla de mantenimiento, mejoras (búsqueda por número y trabajo realizado), login y roles, trazabilidad y panel de administración.

El código lo desarrollé con asistencia de IA (Claude Code), a partir del análisis y el diseño propios: le pedía cada etapa por separado, revisaba qué hacía cada archivo y por qué, y lo probaba antes de confirmar.

## 4. Qué hace el sistema

| Rol | Funciones |
|---|---|
| Oficina | Cargar reclamos con detección de duplicados; consultar por número o dirección, con el seguimiento de cada ticket |
| Mantenimiento | Ver los tickets abiertos por prioridad; tomarlos y resolverlos registrando el trabajo realizado |
| Administrador | Todo lo anterior, más usuarios, calles, corrección de reclamos con historial y estadísticas |

Además:

- **Seguridad:** un usuario por persona, contraseñas cifradas, permisos controlados en el servidor y carpetas internas bloqueadas.
- **Trazabilidad:** de cada ticket se sabe quién lo cargó, quién lo tomó, quién lo resolvió y si alguien lo corrigió (y por qué).
- **Baja lógica:** los usuarios no se borran, se desactivan, para no perder el historial.

**Tecnología:** PHP y MySQL, HTML y CSS, probado en XAMPP.

## 5. Cómo se comprobó

Definí 41 casos de prueba, entre acceso, permisos, funciones de cada rol, reglas de negocio y flujos completos entre roles. En el entorno local se ejecutaron y aprobaron 37; quedan 4 pendientes: el recorrido final del guion, la prueba en un celular real, otros navegadores y la prueba con un usuario nuevo. Están detallados en el Manual de Estrategias y Pruebas. El guion de la demo (`docs/guion_demo.md`) recorre el caso de punta a punta: dos vecinos reclaman por el mismo foco, mantenimiento lo resuelve y los dos ven "Resuelto".

Para medir si la mejora funciona en la oficina real, propusimos comparar una semana con cuadernos y una semana con el sistema: reclamos duplicados, consultas que requieren llamar a mantenimiento y reclamos sin estado actualizado.

## 6. Cambio en el procedimiento

El software solo no alcanza: también cambia cómo trabaja la gente. Al cargar un reclamo, **el empleado le da al vecino su número de ticket** (por teléfono o anotado en un papel), para que pueda consultar más rápido. Como dice el material de la materia, un sistema de información son personas, procedimientos y recursos.

## 7. Limitaciones y próximos pasos

- Publicarlo en un hosting y cambiar las contraseñas de demostración.
- Agregar un token de seguridad (CSRF) en los formularios.
- Confirmar con la oficina las suposiciones del análisis (por ejemplo, a quién le informan las cuadrillas).
- Posibles mejoras: avisos al vecino por SMS, filtros por fecha en las estadísticas y una tabla de personas para no repetir datos de un mismo vecino.

## 8. Lo que aprendí

- Antes de proponer un software hay que entender cómo trabaja la organización, qué necesita y con qué recursos cuenta. Al principio pensé que el problema era "falta un software", y el problema real era que la oficina no sabía el estado de los reclamos.
- A diferenciar hechos de suposiciones, y a validar las suposiciones con preguntas al actor correcto.
- A diseñar los datos según el problema: separar el foco del vecino y conectarlos por un identificador único, no por la dirección.
- Conceptos de backend que no conocía: sesiones, contraseñas con hash, validar en el servidor y no solo en el navegador, transacciones, trazabilidad y baja lógica.
- A trabajar con IA por etapas, entendiendo y probando cada parte para poder defenderla.

## 9. Documentación adjunta

1. DERS — Especificación de requisitos
2. Diccionario de datos
3. Diagramas de casos de uso
4. Modelo entidad-relación
5. Arquitectura del software
6. Manual de usuario
7. Manual de estrategias y pruebas
