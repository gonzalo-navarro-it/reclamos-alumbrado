# Manual de Usuario — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA) · versión 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Destinatarios:** empleados de la oficina de reclamos, responsable de mantenimiento y encargado de la oficina

---

## 1. Qué es el SRA

El SRA es un sistema web para manejar los reclamos de alumbrado público. Reemplaza los cuadernos y la lista que se mandaba por mensaje: la oficina carga cada reclamo, mantenimiento actualiza su estado y todos ven la misma información al instante.

Cada persona entra con su usuario y ve solo lo que le corresponde según su rol. Por ejemplo, la oficina carga y consulta reclamos, pero no puede cambiar el estado de un ticket.

## 2. Qué necesitás

- Una computadora, tablet o celular con conexión a Internet.
- Un navegador actualizado (Chrome, Edge, Firefox o Safari).
- Tu usuario y tu contraseña, que te da el encargado de la oficina.

No hay que instalar nada.

## 3. Ingresar al sistema

1. Entrá a la dirección del sistema (en el entorno de prueba: `http://localhost/reclamos_prueba`).
2. Escribí tu **Usuario**.
3. Escribí tu **Contraseña**.
4. Tocá **Ingresar**.

Si los datos son correctos, entrás directo a tu pantalla de trabajo: la oficina va a **Nuevo reclamo**, mantenimiento a **Tickets abiertos** y el administrador al **Inicio**.

Si aparece *"Usuario o contraseña incorrectos."*, revisá mayúsculas y minúsculas y volvé a intentar. Si aparece *"Tu usuario está desactivado"*, hablá con el encargado de la oficina.

**¿Te olvidaste la contraseña?** El sistema no la recupera por correo. Pedile al encargado que te asigne una nueva.

## 4. Cómo está organizada la pantalla

| Parte | Dónde está | Para qué sirve |
|---|---|---|
| Barra superior | Arriba | El título del sistema (te lleva al Inicio), el menú, tu nombre con tu rol y el botón **Cerrar sesión** |
| Menú | En la barra superior | Las pantallas que podés usar. La opción en la que estás aparece resaltada |
| Contenido | En el centro | La pantalla que elegiste |
| Pie | Abajo | Nombre del sistema y autoría |

El menú cambia según tu rol: solo aparecen las pantallas que tenés permitidas. Si intentás entrar a otra escribiendo la dirección, el sistema te lleva al inicio con el aviso *"No tenés permiso para entrar a esa pantalla."*

## 5. Mensajes y colores

| Color | Qué significa |
|---|---|
| Verde | La operación salió bien |
| Amarillo | Aviso: el sistema te pide que decidas algo (por ejemplo, un reclamo repetido) |
| Rojo | Hubo un error. El mensaje explica qué falta o qué está mal, y lo que escribiste no se borra |

Los estados de los tickets también tienen color, siempre con su nombre escrito:

| Estado | Color | Qué significa |
|---|---|---|
| Pendiente | Rojo | El reclamo está cargado y nadie lo tomó todavía |
| En proceso | Amarillo | Mantenimiento ya lo tomó y una cuadrilla está trabajando |
| Resuelto | Verde | El trabajo está hecho |

## 6. Guía por rol

### 6.1. Oficina

**Cargar un reclamo**

1. Entrá a **Nuevo reclamo**.
2. En **Dirección del foco**, elegí la **Calle** de la lista y escribí la **Altura**.
3. En **Datos del vecino**, completá **Nombre**, **Apellido** y **Teléfono**.
4. Tocá **Guardar reclamo**.
5. Aparece el mensaje verde con el **número de ticket**. **Decíselo al vecino**: por teléfono, o anotado en un papel si vino al mostrador. Con ese número puede consultar más rápido.

**Si el foco ya tiene un reclamo abierto**

Si otro vecino ya reclamó por la misma dirección, aparece un aviso amarillo: *"Ya existe el ticket #N (estado). ¿Sumar este vecino al reclamo?"*

- **Sí, sumar al ticket #N:** el vecino queda en ese ticket. No se crea uno nuevo, y cuando mantenimiento lo resuelva, quedará resuelto para todos.
- **No, volver al formulario:** volvés con los datos cargados, por ejemplo para corregir la dirección si te equivocaste.

**Consultar el estado de un reclamo**

1. Entrá a **Consultar estado**.
2. Elegí cómo buscar:
   - **Por n° de ticket:** escribí el número y tocá **Buscar ticket**. Vas a ver los datos del ticket y la lista de vecinos que reclamaron.
   - **Por dirección:** elegí la calle, escribí la altura y tocá **Buscar dirección**. Vas a ver todos los tickets de esa dirección, del más reciente al más antiguo.
3. En el resultado ves el **estado**, la **cantidad de vecinos**, el **trabajo realizado** (si está resuelto) y el **seguimiento**: quién lo cargó, quién lo tomó, quién lo resolvió y si alguien lo corrigió.

Con eso le podés responder al vecino en el momento, sin llamar a mantenimiento.

### 6.2. Mantenimiento

**Ver los tickets abiertos**

Al entrar vas directo a **Tickets abiertos**: una tarjeta por cada ticket en Pendiente o En proceso. Están ordenados por **prioridad**: primero los que reclamaron más vecinos y, si empatan, el más antiguo. Cada tarjeta muestra el número, el estado, la dirección, la cantidad de vecinos y la fecha.

La pantalla está pensada para usarla desde el celular.

**Tomar un ticket**

Cuando una cuadrilla sale a trabajar, tocá **Pasar a En proceso** en la tarjeta. El estado se pone amarillo y la oficina ya lo ve.

**Resolver un ticket**

1. En la tarjeta del ticket En proceso, elegí en **Trabajo realizado** lo que se hizo: *Cambio de lámpara quemada*, *Recambio a luz LED*, *Reparación de cableado*, *Poda de ramas que tapan la luz* u *Otro*.
2. Si elegís **Otro**, escribí en **¿Qué se hizo?** una descripción corta. Es obligatoria.
3. Tocá **Marcar Resuelto**. El ticket sale de la lista y la oficina lo ve en verde, con el trabajo y la fecha.

Los estados avanzan siempre en orden: no se puede pasar de Pendiente a Resuelto sin pasar por En proceso.

### 6.3. Administrador (encargado de la oficina)

Puede usar todas las pantallas de oficina y de mantenimiento. Además tiene la opción **Administración**, con cuatro secciones:

**Usuarios**

- **Crear usuario:** completá nombre, apellido, usuario (para iniciar sesión), rol y la contraseña dos veces (mínimo 8 caracteres). Tocá **Crear usuario**.
- **Cambiar contraseña:** en la fila del usuario, tocá **Cambiar contraseña**, escribí la nueva y tocá **Guardar contraseña**.
- **Dar de baja:** cuando alguien deja de trabajar, tocá **Dar de baja**. No se borra: queda en gris, no puede entrar más y su historial se conserva. Con **Reactivar** vuelve a tener acceso.
- No podés darte de baja a vos mismo (tu fila dice *(vos)*), para que el sistema nunca se quede sin administrador.

**Calles**

Muestra las calles con su cantidad de tickets. Para sumar una calle nueva, escribí el **Nombre de la calle** y tocá **Agregar calle**. Si ya existe, aunque esté escrita con otras mayúsculas o sin tilde, el sistema avisa. La calle nueva aparece enseguida en la lista de Nuevo reclamo.

**Corregir reclamo**

1. Escribí el **N° de ticket a corregir** y tocá **Buscar ticket**.
2. Cambiá la dirección o los datos de los vecinos que estén mal.
3. Escribí el **Motivo de la corrección** (obligatorio). Por ejemplo: *"El vecino avisó que la altura estaba mal anotada"*.
4. Tocá **Guardar corrección**.

Cada dato que cambia queda en el **Historial de correcciones**, con la fecha, quién lo cambió, qué decía antes, qué quedó y el motivo. En Consultar estado aparece *"Corregido por…"*.

No se puede mover un ticket abierto a una dirección que ya tiene otro ticket abierto.

**Estadísticas**

Muestra el total de tickets, los abiertos y la cantidad de reclamos de vecinos; los **tickets por estado** y los **trabajos realizados por tipo**, con barras y números.

## 7. Problemas frecuentes

| Problema | Qué hacer |
|---|---|
| "Usuario o contraseña incorrectos." | Revisá mayúsculas y minúsculas. Si no te acordás, pedile al encargado una contraseña nueva |
| "Tu usuario está desactivado." | Hablá con el encargado de la oficina |
| "No tenés permiso para entrar a esa pantalla." | Esa pantalla es de otro rol. Usá las opciones de tu menú |
| No encuentro la calle en la lista | Pedile al encargado que la agregue en Administración → Calles |
| Cargué un dato mal | Pedile al encargado que lo corrija en Administración → Corregir reclamo |
| No veo el cambio que hizo otra persona | Recargá la página (F5): la pantalla no se actualiza sola |
| "No se pudo conectar a la base de datos." | El servidor de la base no está disponible. Avisá al encargado |

## 8. Glosario

| Término | Significado |
|---|---|
| Ticket | El registro de un foco con problemas, con un número único |
| Número de ticket | El número que identifica el reclamo y que se le da al vecino |
| Vecino | La persona que hizo el reclamo. Un ticket puede tener varios |
| Estado | Pendiente, En proceso o Resuelto |
| Prioridad | Orden de los tickets abiertos: más vecinos primero |
| Trabajo realizado | Lo que hizo la cuadrilla para resolver el ticket |
| Seguimiento | Quién cargó, tomó, resolvió y corrigió cada ticket |
| Dar de baja | Desactivar un usuario sin borrarlo |
