<?php
// =====================================================================
// admin.php  (Panel de administración - solo administrador)
// Portada del panel: accesos a cada sección de administración.
// =====================================================================

require_once 'includes/sesion.php';
requerirPermiso('admin.php');   // solo administrador

$titulo = 'Administración';
require 'includes/header.php';
?>

<h1>Administración</h1>

<div class="opciones-inicio opciones-admin">
    <a href="admin_usuarios.php" class="opcion-inicio">
        <span class="opcion-icono"><?= icono('usuarios') ?></span>
        <span class="opcion-titulo">Usuarios</span>
        <span class="opcion-detalle">Crear usuarios, cambiar contraseñas y dar de baja</span>
    </a>

    <a href="admin_calles.php" class="opcion-inicio">
        <span class="opcion-icono"><?= icono('calles') ?></span>
        <span class="opcion-titulo">Calles</span>
        <span class="opcion-detalle">Ver y agregar calles al menú desplegable</span>
    </a>

    <a href="admin_focos.php" class="opcion-inicio">
        <span class="opcion-icono"><?= icono('foco') ?></span>
        <span class="opcion-titulo">Focos</span>
        <span class="opcion-detalle">Ver los focos de cada calle y agregar nuevos tramos</span>
    </a>

    <a href="admin_corregir.php" class="opcion-inicio">
        <span class="opcion-icono"><?= icono('corregir') ?></span>
        <span class="opcion-titulo">Corregir reclamo</span>
        <span class="opcion-detalle">Cambiar la dirección o los datos de un vecino, con registro de la corrección</span>
    </a>

    <a href="admin_estadisticas.php" class="opcion-inicio">
        <span class="opcion-icono"><?= icono('estadisticas') ?></span>
        <span class="opcion-titulo">Estadísticas</span>
        <span class="opcion-detalle">Tickets por estado y trabajos realizados por tipo</span>
    </a>
</div>

<?php require 'includes/footer.php'; ?>
