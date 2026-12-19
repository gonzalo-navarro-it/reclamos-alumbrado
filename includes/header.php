<?php
// =====================================================================
// header.php
// Parte de arriba de todas las páginas: <head>, barra superior y menú.
// Antes de incluirlo, cada página define $titulo (texto de la pestaña).
// El menú se arma según el rol del usuario: solo muestra lo que puede ver.
// =====================================================================

require_once __DIR__ . '/funciones.php';   // para icono()

// Valor por defecto si la página no lo definió
$titulo = $titulo ?? 'Reclamos de alumbrado';

$usuario = usuarioActual();                   // null en la pantalla de login
$paginaActual = basename($_SERVER['PHP_SELF']);  // para marcar la opción actual del menú

// Las pantallas del panel (admin_usuarios.php, admin_calles.php...) marcan "Administración"
if (str_starts_with($paginaActual, 'admin')) {
    $paginaActual = 'admin.php';
}

// Opciones del menú: archivo => texto
// Cada opción aparece solo si el usuario tiene permiso (ver PERMISOS en sesion.php)
$opcionesMenu = [
    'nuevo_reclamo.php' => 'Nuevo reclamo',
    'consultar.php'     => 'Consultar estado',
    'mantenimiento.php' => 'Tickets abiertos',
    'admin.php'         => 'Administración',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- Necesario para que la página se adapte al ancho del celular -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?> - Reclamos de alumbrado</title>
    <!-- ?v= es la fecha en que se modificó el CSS: si el archivo cambia, cambia la
         dirección y el navegador baja el nuevo en vez de usar uno viejo guardado -->
    <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . '/../css/estilos.css') ?>">
</head>
<!-- Sin sesión (pantalla de login) la página usa otro diseño: ver .pagina-login en estilos.css -->
<body class="<?= $usuario === null ? 'pagina-login' : '' ?>">

<?php if ($usuario !== null): ?>
<header class="barra-superior">
    <div class="contenedor barra-contenido">
        <a href="index.php" class="marca">
            <span class="marca-icono"><?= icono('foco') ?></span>
            <span class="marca-textos">
                <span class="marca-titulo">Reclamos de alumbrado</span>
                <span class="marca-sub">Oficina municipal de reclamos</span>
            </span>
        </a>

        <nav class="menu">
            <a href="index.php" class="<?= $paginaActual === 'index.php' ? 'activo' : '' ?>">Inicio</a>
            <?php foreach ($opcionesMenu as $archivo => $texto): ?>
                <?php if (puedeEntrar($archivo)): ?>
                    <a href="<?= $archivo ?>" class="<?= $paginaActual === $archivo ? 'activo' : '' ?>"><?= $texto ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <!-- Usuario que inició sesión y botón para salir -->
        <div class="usuario-sesion">
            <!-- Círculo con las iniciales: "Carla Medina" -> "CM" -->
            <span class="usuario-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($usuario['nombre'], 0, 1) . mb_substr($usuario['apellido'], 0, 1))) ?></span>
            <span class="usuario-datos">
                <strong><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']) ?></strong>
                <span class="usuario-rol"><?= ucfirst($usuario['rol']) ?></span>
            </span>
            <a href="logout.php" class="boton-salir"><?= icono('salir') ?><span>Cerrar sesión</span></a>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="contenedor">
