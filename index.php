<?php
// =====================================================================
// index.php
// Pantalla de inicio: muestra los sectores a los que el usuario puede entrar.
// El administrador ve los tres (Oficina, Mantenimiento y Administración);
// cada empleado ve solo el suyo.
// =====================================================================

require_once 'includes/sesion.php';
requerirLogin();   // cualquier usuario con sesión puede ver el inicio

$titulo = 'Inicio';
require 'includes/header.php';
?>

<section class="inicio">
    <h1>Hola, <?= htmlspecialchars(usuarioActual()['nombre']) ?></h1>

    <?php if (isset($_GET['sin_permiso'])): ?>
        <div class="mensaje mensaje-error">No tenés permiso para entrar a esa pantalla.</div>
    <?php endif; ?>

    <p>Elegí a dónde querés ir.</p>

    <div class="opciones-inicio">
        <?php if (puedeEntrar('nuevo_reclamo.php')): ?>
            <a href="nuevo_reclamo.php" class="opcion-inicio">
                <span class="opcion-icono"><?= icono('oficina') ?></span>
                <span class="opcion-titulo">Oficina</span>
                <span class="opcion-detalle">Cargar reclamos de vecinos y consultar su estado</span>
            </a>
        <?php endif; ?>

        <?php if (puedeEntrar('mantenimiento.php')): ?>
            <a href="mantenimiento.php" class="opcion-inicio">
                <span class="opcion-icono"><?= icono('mantenimiento') ?></span>
                <span class="opcion-titulo">Mantenimiento</span>
                <span class="opcion-detalle">Ver los tickets abiertos y actualizar su estado</span>
            </a>
        <?php endif; ?>

        <?php if (puedeEntrar('admin.php')): ?>
            <a href="admin.php" class="opcion-inicio">
                <span class="opcion-icono"><?= icono('admin') ?></span>
                <span class="opcion-titulo">Administración</span>
                <span class="opcion-detalle">Usuarios, calles y configuración del sistema</span>
            </a>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
