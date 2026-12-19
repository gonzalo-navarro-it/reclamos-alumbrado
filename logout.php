<?php
// =====================================================================
// logout.php
// Cierra la sesión del usuario y vuelve al login.
// =====================================================================

require_once 'includes/sesion.php';

cerrarSesion();

header('Location: login.php?salio=1');
exit;
