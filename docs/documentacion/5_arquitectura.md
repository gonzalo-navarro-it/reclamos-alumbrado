# Arquitectura del Software — SRA

**Sistema:** Sistema de Reclamos de Alumbrado (SRA)
**Versión:** 1.0
**Autor:** Gonzalo Navarro
**Fecha:** 21/10/2026
**Fuente:** código del sistema (`reclamos_prueba`)

---

## 1. Qué es este documento

Describe cómo está construido el sistema: qué partes tiene, cómo se comunican, qué tecnologías usa, cómo se organiza el código y dónde se instala. El DERS dice **qué** hace el sistema; este documento dice **cómo** lo hace.

## 2. Ficha del sistema

| Dato | Valor |
|---|---|
| Nombre | SRA — Sistema de Reclamos de Alumbrado |
| Versión | 1.0 |
| Tipo | Aplicación web (cliente-servidor) |
| Usuarios | 3 roles: oficina, mantenimiento y administrador |
| Dirección (entorno local) | `http://localhost/reclamos_prueba/` |
| Ingreso | `login.php` |
| Backend | PHP 8.2, sin frameworks, con PDO para la base |
| Base de datos | MariaDB 10.4 / MySQL, `utf8mb4_spanish_ci`, 5 tablas |
| Frontend | HTML5 y CSS3, sin JavaScript ni librerías externas |
| Servidor | Apache (entorno local: XAMPP) |

## 3. Estilo de arquitectura

El SRA es una aplicación **cliente-servidor en tres capas**:

1. **Presentación:** lo que ve el usuario en el navegador (HTML y CSS).
2. **Lógica:** páginas PHP que reciben el pedido, controlan la sesión y los permisos, validan los datos y aplican las reglas de negocio.
3. **Datos:** la base MySQL/MariaDB.

Las páginas se arman **en el servidor**: PHP consulta la base y le devuelve al navegador el HTML ya completo. El navegador nunca habla directo con la base.

```mermaid
flowchart TB
    subgraph C["Cliente: navegador (PC de la oficina o celular de mantenimiento)"]
        N["HTML + CSS"]
    end
    subgraph S["Servidor: Apache + PHP"]
        P["Pantallas PHP<br/>nuevo_reclamo · consultar · mantenimiento · admin_*"]
        I["includes/<br/>sesion · conexion · funciones · header · footer"]
    end
    DB[("MySQL / MariaDB<br/>reclamos_alumbrado · 5 tablas")]
    N -- "HTTP · formularios GET/POST" --> P
    P --> I
    I -- "PDO · sentencias preparadas" --> DB
    P -- "HTML completo" --> N
```

## 4. Recorrido de un pedido

Cada pantalla sigue la misma estructura: **la lógica arriba y el HTML abajo**. La lógica va primero porque, después de guardar, la página redirige, y eso solo se puede hacer antes de mostrar cualquier HTML.

```mermaid
flowchart TB
    A["Pedido del navegador"] --> B["sesion.php<br/>¿hay sesión? ¿está activo?<br/>¿tiene permiso?"]
    B -- no --> L["login.php o Inicio<br/>con aviso"]
    B -- sí --> V["Validaciones<br/>funciones.php"]
    V -- error --> F["Mismo formulario<br/>con los errores"]
    V -- ok --> Q["Consultas preparadas<br/>(transacción si hay varios cambios)"]
    Q --> D[("Base")]
    Q --> R["Redirección<br/>(Post/Redirect/Get)"]
    R --> H["HTML: header + contenido + footer"]
```

## 5. Componentes

### 5.1. Pantallas

| Archivo | Rol que entra | Qué hace |
|---|---|---|
| `login.php` | Público | Inicio de sesión con `password_verify`; lleva a cada rol a su pantalla |
| `logout.php` | Con sesión | Cierra la sesión |
| `index.php` | Con sesión | Inicio: saluda y muestra solo los sectores permitidos |
| `nuevo_reclamo.php` | Oficina | Carga reclamos y detecta tickets abiertos en la misma dirección |
| `consultar.php` | Oficina | Consulta por número o dirección, con vecinos, trabajo y seguimiento |
| `mantenimiento.php` | Mantenimiento | Tickets abiertos por prioridad; avanza el estado y registra el trabajo |
| `admin.php` | Administrador | Portada del panel de administración |
| `admin_usuarios.php` | Administrador | Usuarios: crear, cambiar contraseña, dar de baja y reactivar |
| `admin_calles.php` | Administrador | Calles: listar y agregar sin duplicados |
| `admin_corregir.php` | Administrador | Corrige dirección o vecinos y registra el historial |
| `admin_estadisticas.php` | Administrador | Tickets por estado y trabajos por tipo, con barras en CSS |

### 5.2. Archivos compartidos (`includes/`)

| Archivo | Responsabilidad |
|---|---|
| `conexion.php` | Crea la conexión PDO (`$pdo`): errores como excepciones, resultados por nombre de columna y sentencias preparadas reales |
| `sesion.php` | El "portero" del sistema. Inicia la sesión, define la tabla `PERMISOS` y las funciones `requerirLogin()` y `requerirPermiso()` |
| `funciones.php` | Funciones comunes: color de cada estado, formato de fechas, lista de tipos de trabajo y validaciones de dirección y de vecino |
| `header.php` | Encabezado de todas las páginas: menú según el rol, nombre del usuario y Cerrar sesión |
| `footer.php` | Pie de todas las páginas, con la autoría |

## 6. Frontend

- **HTML armado en el servidor** y una sola hoja de estilos (`css/estilos.css`).
- **Colores como variables** al principio del CSS, para cambiarlos en un solo lugar. Cada estado tiene su "chip": Pendiente en rojo, En proceso en amarillo y Resuelto en verde.
- **Responsive:** las tarjetas de mantenimiento usan `grid` con `auto-fill` (dos o tres por fila en la computadora, una en el celular). Debajo de 700 y 600 píxeles de ancho, los formularios se apilan y los botones ocupan todo el ancho.
- **Sin JavaScript:** el campo "¿Qué se hizo?" aparece al elegir "Otro" gracias al selector CSS `:has()`. Igual, la regla la valida el servidor.
- **Formularios:** las búsquedas usan **GET** (solo leen datos y se pueden recargar o guardar en la URL). Todo lo que guarda o modifica usa **POST**.

## 7. Patrones usados

| Patrón | Dónde | Para qué |
|---|---|---|
| Archivos compartidos (`require`) | `includes/` | Escribir una sola vez el encabezado, el pie, la sesión y las validaciones |
| Permisos centralizados | `PERMISOS` en `sesion.php` | Cambiar un permiso en un solo lugar |
| Sentencias preparadas | Todas las consultas con datos del usuario | Evitar la inyección SQL |
| Transacciones | Crear ticket (reclamo + vecino) y guardar correcciones | Que se guarde todo o nada |
| Post/Redirect/Get | Después de cada guardado | Que recargar la página no duplique la operación |
| Consulta base reutilizada | `consultar.php` | La misma consulta sirve para buscar por número o por dirección; solo cambia el `WHERE` |
| Migraciones | `sql/mejora_*.sql` | Modificar una base en uso sin borrar datos |

## 8. Seguridad

- **Contraseñas** guardadas con `password_hash` y verificadas con `password_verify`.
- **Mensaje único de error** en el login, para no revelar qué usuarios existen.
- **Sesión:** identificador nuevo al iniciar sesión (`session_regenerate_id`), cookie HttpOnly (JavaScript no la puede leer) y SameSite Lax.
- **Control en cada pantalla:** sin sesión se va al login; sin permiso, al inicio con un aviso. En cada clic se vuelve a comprobar en la base que el usuario siga activo.
- **El usuario de cada acción sale de la sesión**, nunca del formulario: nadie puede registrar algo a nombre de otro.
- **El estado siguiente lo calcula el servidor** y el `UPDATE` exige el estado actual: un doble clic no hace saltear un paso.
- **Consultas preparadas** y salida escapada con `htmlspecialchars`.
- **Carpetas protegidas:** `includes/`, `sql/` y `docs/` tienen un `.htaccess` con `Require all denied`, así nadie puede descargar el script de la base desde el navegador.

## 9. Estructura de carpetas

```
reclamos_prueba/
├── index.php, login.php, logout.php
├── nuevo_reclamo.php, consultar.php, mantenimiento.php
├── admin.php, admin_usuarios.php, admin_calles.php,
│   admin_corregir.php, admin_estadisticas.php
├── includes/   conexion.php, sesion.php, funciones.php,
│               header.php, footer.php, .htaccess
├── css/        estilos.css
├── sql/        base_reclamos.sql + 4 migraciones, .htaccess
└── docs/       guion_demo.md, resumen_tecnico.md, .htaccess
```

## 10. Despliegue

**Entorno local (actual):**

1. Instalar XAMPP e iniciar Apache y MySQL.
2. Copiar la carpeta `reclamos_prueba` dentro de `C:\xampp\htdocs\`.
3. En `http://localhost/phpmyadmin`, importar `sql/base_reclamos.sql`.
4. Entrar a `http://localhost/reclamos_prueba`.

**Hosting (pendiente):** crear la base en el panel del hosting, importar `base_reclamos.sql`, copiar `includes/config.ejemplo.php` como `includes/config.php` y completar ahí los datos de conexión que da el hosting (ese archivo no se sube a GitHub), subir los archivos, usar HTTPS y cambiar las contraseñas de demostración.

## 11. Decisiones de arquitectura

| Decisión | Por qué |
|---|---|
| Sistema web y no local | Mantenimiento tiene que actualizar el estado desde su dispositivo. Con una base solo en la computadora de la oficina, la información de resolución no volvería |
| PHP sin frameworks | Es simple de entender, explicar y mantener para un sistema chico, y corre en cualquier hosting con PHP |
| Páginas armadas en el servidor, sin JavaScript | Menos piezas, y toda la lógica y los controles quedan en el servidor |
| Usar la computadora que ya tiene la oficina | Es adecuado a los recursos: no hay que comprar equipos |
| Permisos en el código y no en la base | Con tres roles fijos alcanza con una tabla en un solo archivo |

## 12. Estado y limitaciones (21/10/2026)

- Funciona en el entorno local; falta publicarlo en un hosting.
- Los formularios no usan un token CSRF; la cookie SameSite Lax reduce ese riesgo, pero conviene agregarlo antes de un uso real.
- No hay recuperación de contraseña: la cambia el administrador.
- Las páginas no se actualizan solas: para ver un cambio de otro usuario hay que recargar.
