<?php
// =====================================================================
// config.ejemplo.php
// Plantilla de configuración: datos de conexión y modo demostración.
//
// En XAMPP NO hace falta: el sistema usa root sin contraseña y deja
// prendido el modo demostración. Creá este archivo en XAMPP solo si
// querés apagar el modo demo (con root y clave vacía, y MODO_DEMO = false).
// Para otro servidor (por ejemplo, un hosting):
//   1. Copiá este archivo como includes/config.php
//   2. Completá los datos que te da el hosting
// config.php no se sube a GitHub (está en .gitignore), así la
// contraseña real nunca queda publicada.
// =====================================================================

$servidor = 'localhost';
$base     = 'reclamos_alumbrado';
$usuario  = 'usuario_de_la_base';
$clave    = 'contraseña_de_la_base';

// Modo demostración: botones en el login para entrar sin contraseña con
// los usuarios de prueba. En un hosting real dejalo en false.
// (Si borrás esta línea, también queda apagado.)
const MODO_DEMO = false;
