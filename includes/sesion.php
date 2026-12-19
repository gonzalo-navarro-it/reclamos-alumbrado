<?php
// =====================================================================
// sesion.php
// Maneja la sesión del usuario y los permisos por rol.
// Todas las pantallas lo incluyen al principio, antes de mostrar nada.
// =====================================================================

require_once __DIR__ . '/conexion.php';

// Si la dirección trae algo pegado después del nombre del archivo
// (por ejemplo "login.php/" o "login.php/algo"), Apache igual muestra la página,
// pero el navegador busca el CSS y los enlaces en una carpeta que no existe
// ("login.php/css/estilos.css"): la página sale sin diseño y las redirecciones
// entran en un bucle. Por eso mandamos a la dirección correcta ("login.php").
if (($_SERVER['PATH_INFO'] ?? '') !== '') {
    $destino = $_SERVER['SCRIPT_NAME'];
    if (($_SERVER['QUERY_STRING'] ?? '') !== '') {
        $destino .= '?' . $_SERVER['QUERY_STRING'];
    }
    header('Location: ' . $destino, true, 301);
    exit;
}

// Iniciamos la sesión de PHP: guarda datos del usuario entre una página y otra.
// httponly: JavaScript no puede leer la cookie de sesión (más seguro).
// samesite Lax: el navegador no manda la cookie desde formularios de otros sitios.
// Si la cookie de sesión trae un identificador con caracteres inválidos
// (cookie rota o modificada a mano), la ignoramos y PHP empieza una sesión
// nueva. Si no, session_start() mostraría un aviso de error en la pantalla.
if (isset($_COOKIE['RECLAMOS_SESION'])
    && (!is_string($_COOKIE['RECLAMOS_SESION']) || !preg_match('/^[A-Za-z0-9,-]{1,128}$/', $_COOKIE['RECLAMOS_SESION']))) {
    unset($_COOKIE['RECLAMOS_SESION']);
}

// name: la cookie de sesión tiene un nombre propio del sistema. Si usáramos el
// nombre que trae PHP (PHPSESSID), compartiríamos la sesión con cualquier otro
// proyecto de localhost, y sus datos se mezclarían con los nuestros.
session_start([
    'name'            => 'RECLAMOS_SESION',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

// Permisos: qué roles pueden entrar a cada pantalla.
// El administrador no figura porque puede entrar a todas (ver puedeEntrar).
const PERMISOS = [
    'nuevo_reclamo.php' => ['oficina'],
    'consultar.php'     => ['oficina'],
    'mantenimiento.php' => ['mantenimiento'],

    // Panel de administración: lista vacía = ningún otro rol, solo el administrador
    'admin.php'              => [],
    'admin_usuarios.php'     => [],
    'admin_calles.php'       => [],
    'admin_focos.php'        => [],
    'admin_corregir.php'     => [],
    'admin_estadisticas.php' => [],
];

// ---------------------------------------------------------------------
// Modo demostración: el login muestra tres botones para entrar directo
// como Oficina, Mantenimiento o Administrador con los usuarios de prueba,
// sin escribir la contraseña. Sirve para mostrar el sistema en clase.
// Se controla con const MODO_DEMO = true/false; en includes/config.php
// (ver config.ejemplo.php). Si config.php no lo dice:
//   - sin config.php (XAMPP tal cual viene): prendido
//   - con config.php (un servidor configurado, por ejemplo un hosting): apagado,
//     así nunca queda prendido por olvido en un sistema real.
// ---------------------------------------------------------------------
if (!defined('MODO_DEMO')) {
    define('MODO_DEMO', !file_exists(__DIR__ . '/config.php'));
}

// Usuario de prueba de cada rol (los que crea base_reclamos.sql)
const USUARIOS_DEMO = [
    'oficina'       => 'carla',
    'mantenimiento' => 'raul',
    'administrador' => 'gonzalo',
];

// Guarda en la sesión al usuario que acaba de entrar.
// Primero genera un id de sesión nuevo (evita que alguien reutilice uno anterior).
function iniciarSesion($fila)
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'       => $fila['id'],
        'nombre'   => $fila['nombre'],
        'apellido' => $fila['apellido'],
        'rol'      => $fila['rol'],
    ];
}

// Devuelve los datos del usuario que inició sesión, o null si nadie inició sesión.
// Antes revisa que la sesión tenga la forma que arma iniciarSesion(): si está
// rota o vino de otro lado (por ejemplo, de una versión vieja del sistema),
// la descarta y se toma como "sin sesión": la persona vuelve al login en vez
// de ver un error de PHP.
function usuarioActual()
{
    $usuario = $_SESSION['usuario'] ?? null;
    if ($usuario === null) {
        return null;
    }

    $valida = is_array($usuario)
        && is_int($usuario['id'] ?? null)
        && is_string($usuario['nombre'] ?? null)
        && is_string($usuario['apellido'] ?? null)
        && in_array($usuario['rol'] ?? null, ['oficina', 'mantenimiento', 'administrador'], true);

    if (!$valida) {
        unset($_SESSION['usuario']);
        return null;
    }
    return $usuario;
}

// ¿El usuario actual puede entrar a esta pantalla?
function puedeEntrar($pantalla)
{
    $usuario = usuarioActual();
    if ($usuario === null) {
        return false;
    }
    if ($usuario['rol'] === 'administrador') {
        return true;
    }
    return in_array($usuario['rol'], PERMISOS[$pantalla] ?? [], true);
}

// Pantalla a la que va cada rol después de iniciar sesión (así se ahorra un clic)
function paginaInicio($rol)
{
    if ($rol === 'oficina') {
        return 'nuevo_reclamo.php';
    }
    if ($rol === 'mantenimiento') {
        return 'mantenimiento.php';
    }
    return 'index.php';   // el administrador elige desde el inicio
}

// Corta el acceso si no hay sesión iniciada: manda al login.
// Además vuelve a revisar el usuario en la base en cada pantalla: si el
// administrador lo desactivó o le cambió el rol, se aplica en el próximo clic.
function requerirLogin()
{
    global $pdo;

    $usuario = usuarioActual();
    if ($usuario === null) {
        header('Location: login.php');
        exit;
    }

    $consulta = $pdo->prepare('SELECT rol, activo FROM usuario WHERE id = ?');
    $consulta->execute([$usuario['id']]);
    $fila = $consulta->fetch();

    if (!$fila || !$fila['activo']) {
        // El usuario ya no existe o fue desactivado: cerramos su sesión
        cerrarSesion();
        header('Location: login.php?desactivado=1');
        exit;
    }

    // Actualizamos el rol por si cambió
    $_SESSION['usuario']['rol'] = $fila['rol'];
}

// Corta el acceso si el usuario no tiene permiso para esta pantalla
function requerirPermiso($pantalla)
{
    requerirLogin();
    if (!puedeEntrar($pantalla)) {
        header('Location: index.php?sin_permiso=1');
        exit;
    }
}

// Borra todos los datos de la sesión
function cerrarSesion()
{
    $_SESSION = [];
    session_destroy();
}
