<?php
// =====================================================================
// conexion.php
// Crea la conexión a la base de datos con PDO.
// Todas las pantallas incluyen este archivo y usan la variable $pdo.
// =====================================================================

// Datos de conexión por defecto: los de XAMPP (usuario root sin contraseña).
$servidor = 'localhost';
$base     = 'reclamos_alumbrado';
$usuario  = 'root';
$clave    = '';

// Si existe includes/config.php, sus datos reemplazan a los de arriba.
// Ahí van los datos reales de un servidor (por ejemplo, la contraseña del hosting).
// Ese archivo NO se sube a GitHub (está en .gitignore): se arma copiando
// includes/config.ejemplo.php. En XAMPP no hace falta crearlo.
if (file_exists(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
}

// DSN: le dice a PDO qué motor usar, dónde está la base y con qué juego de caracteres
$dsn = "mysql:host=$servidor;dbname=$base;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $usuario, $clave, [
        // Si una consulta falla, PDO lanza una excepción (así nos enteramos del error)
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Los resultados vienen como arreglos con el nombre de la columna: $fila['estado']
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Usar sentencias preparadas reales de MySQL (protección contra inyección SQL)
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Si no se puede conectar, mostramos un mensaje claro y cortamos la ejecución
    die('No se pudo conectar a la base de datos. Verificá que MySQL esté iniciado en XAMPP.');
}

// Ya no hacen falta: los borramos para que ninguna pantalla los use por error
unset($servidor, $base, $usuario, $clave, $dsn);
