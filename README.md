# Sistema de Reclamos de Alumbrado (SRA)

![Pantalla de inicio de sesión, con el modo demostración](docs/capturas/01_login.png)

Sistema web para la oficina municipal que recibe los reclamos de los vecinos por focos de alumbrado público rotos.

Cada foco tiene su número y cubre un tramo de una calle (por ejemplo, Mitre del 450 al 499). Cuando un vecino reclama, el sistema busca qué foco corresponde a la dirección que da. Si ese foco ya tiene un reclamo abierto, el vecino se suma al ticket existente y no se abre uno nuevo. Así, mantenimiento ve un solo ticket por foco, y los que más vecinos reclamaron aparecen primero.

> Proyecto académico de demostración. Los datos que trae (vecinos, teléfonos y usuarios) son ficticios.

## Qué hace cada rol

| Rol | Qué puede hacer |
|---|---|
| **Oficina** | Carga los reclamos de los vecinos. Si el foco ya tiene un ticket abierto, el sistema pregunta si se suma al vecino a ese ticket. Consulta el estado de un reclamo por número de ticket, por número de foco o por dirección. |
| **Mantenimiento** | Ve los tickets abiertos ordenados por prioridad (más vecinos primero y, a igual cantidad, el más antiguo). Pasa cada ticket de *Pendiente* a *En proceso* y después a *Resuelto*. Para resolverlo, anota qué trabajo hizo. |
| **Administrador** | Puede hacer todo lo anterior y además: gestionar usuarios (crear, cambiar contraseñas, dar de baja y reactivar), agregar calles y focos, corregir reclamos mal cargados (cada corrección queda en un historial con el motivo) y ver estadísticas. |

El sistema registra quién hizo cada cosa: quién cargó el reclamo, quién lo tomó, quién lo resolvió y quién lo corrigió.

![Pantalla de mantenimiento: tickets abiertos ordenados por prioridad](docs/capturas/04_mantenimiento.png)

## Tecnologías

- **PHP 8** con PDO (sentencias preparadas) y sesiones
- **MySQL / MariaDB** (motor InnoDB, con claves foráneas y transacciones)
- **HTML y CSS**, sin JavaScript ni librerías externas
- **XAMPP** (Apache + MariaDB + PHP) como entorno local

## Instalación en XAMPP

1. Instalá [XAMPP](https://www.apachefriends.org/es/) (con PHP 8 o más nuevo) y abrí el panel de control.
2. Iniciá **Apache** y **MySQL**.
3. Copiá la carpeta del proyecto dentro de `C:\xampp\htdocs\` con el nombre `reclamos_prueba`.
4. Entrá a `http://localhost/phpmyadmin`, andá a la pestaña **Importar** y elegí el archivo `sql/base_reclamos.sql`. Ese script crea la base `reclamos_alumbrado`, todas las tablas y los datos de ejemplo.
5. Abrí `http://localhost/reclamos_prueba` en el navegador.

En XAMPP no hay que configurar nada más: el sistema se conecta con el usuario `root` sin contraseña, que es el que trae XAMPP.

> **Cuidado:** `base_reclamos.sql` arma la base desde cero y borra las tablas si ya existían. Si ya tenés datos cargados de una versión anterior, usá los scripts `sql/mejora_*.sql`, que agregan lo nuevo sin borrar nada (las instrucciones están al principio de cada uno).

### Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| `gonzalo` | `Admin2026` | Administrador |
| `carla` | `Oficina2026` | Oficina |
| `raul` | `Mante2026` | Mantenimiento |

Son solo para la demostración. Si instalás el sistema en otro lado, cambialas desde **Administración → Usuarios**.

### Modo demostración

En XAMPP, debajo del formulario de login aparece un recuadro **Modo demostración: entrar como**, con una lista para elegir el rol (Oficina, Mantenimiento o Administrador) y el botón **Entrar**. Entra directo, sin escribir la contraseña, con el usuario de prueba de ese rol. Sirve para mostrar el sistema rápido, por ejemplo en una presentación.

Al entrar así, cada usuario tiene los mismos permisos que si hubiera entrado con su contraseña: Oficina ve solo las pantallas de oficina, Mantenimiento solo los tickets abiertos y el Administrador todo. Si el administrador da de baja a un usuario de prueba, ya no se puede entrar con ese rol desde el modo demostración.

**Cómo se prende y se apaga.** Se controla con `MODO_DEMO` en `includes/config.php`:

| Situación | Modo demostración |
|---|---|
| No existe `includes/config.php` (XAMPP tal cual viene) | Prendido |
| `config.php` con `const MODO_DEMO = true;` | Prendido |
| `config.php` con `const MODO_DEMO = false;` | Apagado |
| `config.php` sin la línea `MODO_DEMO` | Apagado |

Para apagarlo en XAMPP, copiá `includes/config.ejemplo.php` como `includes/config.php`, poné `root` como usuario y dejá la clave vacía (`''`). La plantilla ya trae `MODO_DEMO = false`.

> **En un hosting real el modo demostración tiene que estar apagado**, porque deja entrar sin contraseña. La plantilla `config.ejemplo.php` ya viene con `false`. Con el modo apagado no se ve el recuadro, y además el servidor rechaza el ingreso por demo aunque alguien arme el pedido a mano.

### Instalación en un hosting

1. Creá la base en el panel del hosting e importá `sql/base_reclamos.sql`. Antes cambiá el nombre de la base en las primeras líneas del script si el hosting usa otro.
2. Copiá `includes/config.ejemplo.php` como `includes/config.php` y completá los datos de conexión que te da el hosting. Dejá `MODO_DEMO = false`.
3. Subí los archivos y usá HTTPS.
4. Cambiá las contraseñas de los usuarios de prueba.

`includes/config.php` está en el `.gitignore`: la contraseña real de la base nunca se sube al repositorio.

## Estructura del proyecto

```
reclamos_prueba/
├── index.php                 Inicio: accesos según el rol
├── login.php / logout.php    Iniciar y cerrar sesión
├── nuevo_reclamo.php         Oficina: cargar un reclamo
├── consultar.php             Oficina: consultar el estado
├── mantenimiento.php         Mantenimiento: tickets abiertos
├── admin*.php                Panel de administración
├── includes/                 Conexión, sesión y permisos, funciones, encabezado y pie
├── css/estilos.css           Estilos (adaptados a celular)
├── sql/                      Script de la base y migraciones
└── docs/                     Documentación del proyecto (Markdown y PDF)
```

Las carpetas `includes/`, `sql/` y `docs/` tienen un `.htaccess` que impide abrirlas desde el navegador.

## Documentación

En `docs/documentacion/` están el informe, la especificación de requisitos (DERS), el diccionario de datos, los casos de uso, el modelo entidad-relación, la arquitectura, el manual de usuario y la estrategia de pruebas, en Markdown y en PDF. En `docs/guion_demo.md` hay un guion paso a paso para mostrar el sistema.

## Créditos

Trabajo grupal de Prácticas Profesionales (Grupo A: Gonzalo Navarro, Valentín Vergara y Axel Casco). Desarrollo del software: Gonzalo Navarro.
