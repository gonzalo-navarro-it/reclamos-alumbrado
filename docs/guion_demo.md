# Guion de la demo: Sistema de reclamos de alumbrado

Cada paso dice **qué hacer**, **qué tiene que aparecer** (✅) y una frase para **explicarlo** al público (💬).

---

## Antes de empezar (5 minutos antes)

1. Abrí el **XAMPP Control Panel** y verificá que **Apache** y **MySQL** estén en verde.
2. **Restaurá los datos de ejemplo** para que los números de ticket y de foco coincidan con este guion. En `http://localhost/phpmyadmin`, andá a **Importar**, elegí `sql/base_reclamos.sql` y apretá **Importar**. Esto borra los datos de prueba y deja los 4 tickets de ejemplo y los 400 focos (40 por calle, de a 50 números, hasta el 2000). El próximo ticket nuevo va a ser el **#5** y el próximo foco, el **#401**.
3. Prepará **dos ventanas** del navegador. Tienen que ser ventanas distintas porque las pestañas de una misma ventana comparten la sesión, y acá van dos usuarios diferentes:
   - **Ventana 1, Oficina (ventana normal):** `http://localhost/reclamos_prueba`. Todavía no inicies sesión.
   - **Ventana 2, Mantenimiento (ventana de incógnito, Ctrl+Shift+N):** `http://localhost/reclamos_prueba`. Iniciá sesión con **raul / Mante2026**. Después apretá **F12**, luego **Ctrl+Shift+M** y elegí un celular (por ejemplo "iPhone 12 Pro"), para simular el dispositivo de la cuadrilla.

Usuarios de prueba:

| Usuario | Contraseña | Rol |
|---|---|---|
| gonzalo | Admin2026 | Administrador (ve todo) |
| carla | Oficina2026 | Oficina |
| raul | Mante2026 | Mantenimiento |

El caso de la demo es este: **se quemó el foco de Mitre entre el 450 y el 499 (foco #130). Una vecina llama y dice "Mitre 455"; otro vecino llama y dice "Mitre 470".** Hablan del mismo foco, aunque den alturas distintas.

---

## Acto 0: Entrar al sistema

**Paso 0.** En la ventana 1, intentá entrar directo a `localhost/reclamos_prueba/nuevo_reclamo.php`.

✅ El sistema te manda a la pantalla de **Iniciar sesión**.
> 💬 *"Sin iniciar sesión no se puede ver ninguna pantalla, ni siquiera escribiendo la dirección a mano."*

**Paso 0 b.** Probá **carla** con una contraseña cualquiera: aparece *"Usuario o contraseña incorrectos."* Después entrá con **carla / Oficina2026**.

✅ Entra directo a **Nuevo reclamo**. Arriba se ve **Carla Medina · Oficina**, y el menú muestra solo *Nuevo reclamo* y *Consultar estado*.
> 💬 *"Cada empleado tiene su usuario y ve solo lo que le corresponde. La contraseña no se guarda tal cual en la base: se guarda cifrada con password_hash."*

**Paso 0 c (opcional).** Con la sesión de Carla, escribí `localhost/reclamos_prueba/mantenimiento.php`.

✅ Vuelve al inicio con el aviso *"No tenés permiso para entrar a esa pantalla."*

---

## Acto 1: Llega el primer reclamo

**Paso 1.** En la ventana 1 ya estás en **Nuevo reclamo**, con la sesión de Carla.
> 💬 *"Hoy cada empleado anota en su cuaderno. Ahora los dos cargan en el mismo sistema."*

**Paso 2.** Cargá la primera vecina:
- Calle: **Mitre**, altura: **455**
- Nombre: **María**, apellido: **González**, teléfono: **3415557001**
- Apretá **Guardar reclamo**.

✅ Tiene que aparecer un mensaje verde: *"Reclamo registrado. Se creó un ticket nuevo."*, con el **Ticket #5**, **Foco #130 (450 a 499)**, el estado **Pendiente** en rojo y **1 vecino**.
> 💬 *"La calle se elige de una lista, así nadie escribe la dirección de distintas formas. Con la calle y la altura, el sistema encuentra solo el número de foco: el #130 es la luminaria que cubre Mitre del 450 al 499."*

---

## Acto 2: Otro vecino reclama por el mismo foco, con otra altura

**Paso 3.** Cargá el segundo vecino en el mismo formulario:
- Calle: **Mitre**, altura: **470**
- Nombre: **Roberto**, apellido: **Acosta**, teléfono: **3415557002**
- Apretá **Guardar reclamo**.

✅ Aparece el aviso amarillo: ***"Ya existe el ticket #5 (Pendiente). ¿Sumar este vecino al reclamo?"***, con *"Es el mismo foco: Foco #130 (450 a 499)"*, *"Dirección del ticket: Mitre 455 · Dirección que da este vecino: Mitre 470"* y *"Ya reclamaron 1 vecino(s)"*.
> 💬 *"Este era el problema que planteó el profesor: antes el duplicado se detectaba solo si la altura era exactamente igual, así que Mitre 455 y Mitre 470 generaban dos tickets. Ahora cada foco tiene su propio número y el sistema compara por foco, no por altura."*

**Paso 4.** Apretá **"Sí, sumar al ticket #5"**.

✅ Mensaje verde: *"Vecino sumado al ticket existente."* El ticket sigue siendo el **#5**, foco **#130**, y ahora tiene **2 vecinos**.
> 💬 *"No se creó un ticket nuevo: los dos vecinos quedaron en el mismo ticket."*

**Paso 5 (opcional).** Cargá **Rivadavia 450**. El aviso que aparece es el del **ticket #2** (foco #90), no el del #5. Apretá **"No, volver al formulario"**.
> 💬 *"Cada calle tiene sus propios focos: que dos direcciones tengan el mismo número no las convierte en el mismo foco."*

**Paso 5 b (opcional).** Cargá **Mitre 2500**.

✅ Error: *"No hay un foco cargado para esa dirección. Pedile al administrador que lo agregue."*
> 💬 *"Un reclamo siempre queda asociado a un foco real. Si la dirección no tiene foco cargado, no se puede registrar a ciegas: lo tiene que agregar el administrador."*

---

## Acto 3: La oficina consulta

**Paso 6.** En el menú, entrá a **Consultar estado** y buscá por dirección **Mitre 470**.

✅ El título dice *"Mitre 470 · Foco #130 (450 a 499) · 1 ticket(s)"* y aparece el **#5**, cargado con la dirección **Mitre 455**, con la fecha de hoy, **Pendiente** en rojo y **2 vecinos**. En **Seguimiento** dice *"Cargado por Carla Medina"*.
> 💬 *"Aunque busque con otra altura, la oficina encuentra el ticket, porque la búsqueda por dirección trae todos los tickets del foco."*

**Paso 6 b.** Buscá **Por n° de foco** el **130**: aparece el mismo ticket.

---

## Acto 4: Mantenimiento trabaja desde el celular

**Paso 7.** Pasá a la ventana 2 (la vista de celular) y recargá con **F5**.

✅ Las tarjetas aparecen en este orden, cada una con su n° de foco debajo de la dirección:
1. **#3** Sarmiento 800 · Foco #177, con 3 vecinos
2. **#5** Mitre 455 · Foco #130, con 2 vecinos ← el nuevo
3. **#2** Rivadavia 450 · Foco #90, con 1 vecino (del 13/10)
4. **#4** Av. San Martín 1200 · Foco #25, con 1 vecino (del 15/10)

> 💬 *"La lista está ordenada por prioridad: primero los focos que afectan a más vecinos. El #5 es el más nuevo, pero quedó segundo porque lo reclamaron dos personas. Cuando hay empate, va primero el más antiguo: por eso el #2 está antes que el #4. Y con el n° de foco, la cuadrilla sabe exactamente qué luminaria revisar."*

**Paso 8.** En la tarjeta del **#5**, apretá **"Pasar a En proceso"**.

✅ Aparece el mensaje *"El ticket #5 pasó a En proceso"*. El chip se pone amarillo y el botón cambia a **"Marcar Resuelto"** en verde.
> 💬 *"La cuadrilla ya salió. El estado avanza en orden y no se puede saltear un paso."*

**Paso 9.** Volvé a la ventana 1 y repetí la búsqueda de **Mitre 470** (con F5 alcanza).

✅ El #5 aparece **En proceso**, en amarillo. En **Seguimiento** se agrega *"En proceso por Raúl Sosa"*.
> 💬 *"La oficina ve el cambio al instante, sin llamar a nadie, y sabe quién de mantenimiento lo tomó."*

**Paso 10.** Volvé a la ventana 2. En la tarjeta del #5, primero apretá **"Marcar Resuelto"** sin elegir nada.

✅ El navegador no deja enviar: pide elegir el trabajo realizado.
> 💬 *"Antes la cuadrilla informaba lo realizado de palabra al regresar. Ahora tiene que registrarlo para poder cerrar el ticket."*

**Paso 10 b.** En "Trabajo realizado" elegí **Otro**. Aparece el campo *"¿Qué se hizo?"*: escribí **Cambio de fotocélula** y apretá **"Marcar Resuelto"**.

✅ Aparece el mensaje *"El ticket #5 pasó a Resuelto. Se registró el trabajo realizado…"* Ahora quedan 3 tarjetas.
> 💬 *"Si el trabajo no está en la lista, se elige 'Otro' y hay que describirlo: el sistema no acepta un 'Otro' vacío."*

---

## Acto 5: El cierre (lo que pide el caso)

**Paso 11.** En la ventana 1, buscá de nuevo **Mitre 470**.

✅ Aparece el **#5 Resuelto** en verde, con **2 vecinos**. En la columna **Trabajo realizado** dice *"Otro: Cambio de fotocélula"* y abajo, *"Resuelto el …"* con la fecha y hora de hoy. En **Seguimiento** se ve el recorrido completo:
- *Cargado por Carla Medina*
- *En proceso por Raúl Sosa*
- *Resuelto por Raúl Sosa*

**Paso 11 b.** Buscá por n° de ticket el **5**.

✅ El título dice *"Ticket #5 · Mitre 455 · Foco #130 (450 a 499)"*. Abajo aparece la tabla **Vecinos que reclamaron**: María González y Roberto Acosta, cada uno con su teléfono, su fecha y *"Cargado por Carla Medina"*.
> 💬 *"Esto es la trazabilidad: de cada ticket se sabe quién lo cargó, quién lo tomó y quién lo cerró. El usuario sale de la sesión, no de un campo del formulario, así que nadie puede registrar algo a nombre de otro."*

**Paso 11 c (opcional).** Buscá por n° de ticket el **3**: hay 3 vecinos, dos cargados por Carla y uno (Silvia Romero) por Gonzalo, el administrador.

> 💬 *"Si llama María o si llama Roberto, la respuesta es la misma: resuelto, y además la oficina puede decirle qué se hizo y cuándo. Mantenimiento cerró un solo ticket y el estado se actualizó para los dos vecinos, porque los dos están asociados a ese ticket. Esto resuelve el problema central: la oficina sabe qué está pendiente y qué está resuelto."*

---

## Bonus: el foco se vuelve a romper

**Paso 12.** Andá a **Nuevo reclamo** y cargá **Mitre 460** con otra vecina (por ejemplo Lucía Benítez, 3415557003).

✅ **No** aparece el aviso de duplicado, porque el único ticket del foco #130 ya está Resuelto. Se crea directamente el **ticket #6**, Pendiente, **Foco #130**.

**Paso 13.** En **Consultar estado**, buscá **Por n° de foco** el **130**.

✅ Aparecen los dos tickets del foco: primero el **#6 Pendiente** (Mitre 460) y abajo el **#5 Resuelto** (Mitre 455).
> 💬 *"Las tablas se conectan por el número de ticket y cada ticket apunta a su foco. El mismo foco se puede romper de nuevo, y cada vez es un ticket distinto, con su propia historia. Buscando por foco se ve todo el historial de esa luminaria."*

---

## Acto 6 (opcional): el panel del administrador

**Paso 14.** En la ventana 1, apretá **Cerrar sesión** y entrá con **gonzalo / Admin2026**.

✅ El menú muestra todas las opciones, incluida **Administración**, que solo ve el administrador.

**Paso 15.** Andá a **Administración → Calles** e intentá agregar **mitre** (en minúscula).

✅ Aparece el error *"La calle "Mitre" ya está cargada."*
> 💬 *"No se pueden duplicar calles aunque se escriban con otras mayúsculas o sin tilde: la base compara sin distinguirlas."*

**Paso 16.** Agregá **Av. Pellegrini**.

✅ Aparece el mensaje verde y la calle queda resaltada en la lista, con **0 focos**. El mensaje avisa que todavía no tiene focos y ofrece un enlace para agregarlos.

**Paso 16 b.** Hacé clic en ese enlace. En **Agregar foco**, la calle ya viene elegida: poné desde **1** hasta **100** y apretá **Agregar foco**.

✅ *"Se agregó el foco #401."* En la lista de **Focos por calle** aparece resaltado. Ahora sí se le pueden cargar reclamos a Av. Pellegrini (del 1 al 100).

**Paso 16 c.** Intentá agregar en **Mitre** un foco desde **470** hasta **480**.

✅ Error: *"Ese tramo se superpone con el Foco #130 (450 a 499) de Mitre."*
> 💬 *"Cada altura de una calle corresponde a un solo foco: el sistema no deja cargar tramos que se pisen, ni tramos al revés (desde mayor que hasta). Los focos tampoco se borran, porque los tickets apuntan a ellos."*

**Paso 17.** Andá a **Administración → Usuarios** y creá un usuario de oficina:
- Nombre **Ana**, apellido **Ruiz**, usuario **ana**, rol **Oficina**, contraseña **Clave1234** (dos veces).

✅ Aparece *"Se creó el usuario Ana Ruiz (ana)"* y Ana figura en la lista como **Activo**.

**Paso 18.** En la fila de Ana, apretá **Dar de baja**.

✅ Ana pasa a **Dado de baja** (en gris) y el botón cambia a **Reactivar**. En la ventana 2, cerrá la sesión de Raúl e intentá entrar con **ana / Clave1234**: aparece *"Tu usuario está desactivado"*.
> 💬 *"Los usuarios nunca se borran, se dan de baja. Así el historial queda completo: si Ana hubiera cargado reclamos, seguirían diciendo 'Cargado por Ana Ruiz'."*

**Paso 19 (opcional).** En tu propia fila (dice *(vos)*) no está el botón **Dar de baja**.
> 💬 *"El administrador no puede darse de baja a sí mismo, así el sistema nunca se queda sin administrador."*

**Paso 20.** Andá a **Administración → Corregir reclamo** y buscá el ticket **5**. Supongamos que Roberto avisó que su teléfono estaba mal: cambiá **3415557002** por **3415557020**. En **Motivo** escribí *"El vecino avisó que el teléfono estaba mal anotado"* y apretá **Guardar corrección**.

✅ Aparece *"Corrección guardada: 1 dato(s) modificados"* y abajo, en el **Historial de correcciones**, una fila con la fecha, *Gonzalo Navarro*, *Teléfono de Roberto Acosta*, el valor anterior, el nuevo y el motivo.
> 💬 *"El administrador puede corregir un error de carga, pero nunca en silencio: cada dato que cambia queda registrado con quién lo cambió, cuándo, qué decía antes y por qué."*

**Paso 20 b (opcional).** Probá **Guardar corrección** sin cambiar nada: el sistema avisa *"No cambiaste ningún dato"*. Probá también sin motivo: no deja guardar.

**Paso 20 c (opcional).** Buscá el ticket **4** (Av. San Martín 1200, foco #25, Pendiente) e intentá cambiar la calle a **Sarmiento** con altura **800**.

✅ Error: *"En ese foco (#177) ya está abierto el ticket #3…"*
> 💬 *"Al corregir la dirección, el sistema recalcula el foco y respeta la misma regla de duplicados: no puede haber dos tickets abiertos para el mismo foco."*

**Paso 21.** Andá a **Consultar estado** y buscá el ticket **5**.

✅ En **Seguimiento** aparece *"Corregido por Gonzalo Navarro"*, y en la lista de vecinos Roberto figura con el teléfono nuevo.

**Paso 22.** Andá a **Administración → Estadísticas**. Si hiciste toda la demo, incluido el Bonus del ticket #6:

✅ Arriba se ven **6** tickets en total, **4** abiertos y **9** reclamos de vecinos.
- **Tickets por estado:** Pendiente **3**, En proceso **1**, Resuelto **2**, cada uno con su barra en el color del estado.
- **Trabajos realizados por tipo:** *Cambio de lámpara quemada* **1** y *Otro* **1**, sobre 2 resueltos.

> 💬 *"Con los datos que el sistema ya junta, el municipio puede ver cuánto trabajo hay pendiente y qué tipo de reparaciones se hacen más. Antes, con cuadernos y mensajes, esto era imposible de saber."*

---

## Si algo no sale como dice el guion

| Qué pasa | Qué hacer |
|---|---|
| El ticket nuevo no es el #5, o el foco nuevo no es el #401 | No se reimportó el SQL. Igual funciona: seguí con el número que te dio el sistema |
| "No hay un foco cargado para esa dirección" con una dirección que debería andar | Los focos de ejemplo llegan hasta la altura 2000, y las calles nuevas no tienen focos: agregalos en Administración → Focos |
| Aparece "No se pudo conectar a la base de datos" | MySQL está apagado: encendelo en XAMPP |
| La ventana de mantenimiento no cambió | Apretá F5, porque la página no se actualiza sola |
| Error 404 | Revisá que la dirección sea `localhost/reclamos_prueba/...` |
