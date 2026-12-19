<?php
// =====================================================================
// admin_calles.php  (Panel de administración - solo administrador)
// Calles del menú desplegable: listar y agregar nuevas, sin duplicados.
// No se pueden borrar: los tickets ya cargados apuntan a ellas.
// =====================================================================

require_once 'includes/sesion.php';
require_once 'includes/funciones.php';
requerirPermiso('admin_calles.php');   // solo administrador

$nombre  = '';
$errores = [];

// ---------------------------------------------------------------------
// Se envió el formulario para agregar una calle
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sacamos los espacios de los costados y juntamos los espacios repetidos:
    // "  Av.   Pellegrini " -> "Av. Pellegrini"
    // Si el texto llega con caracteres inválidos, preg_replace devuelve null: lo tomamos como vacío.
    $nombre = preg_replace('/\s+/u', ' ', textoRecibido($_POST, 'nombre')) ?? '';

    if ($nombre === '' || mb_strlen($nombre) > 100) {
        $errores[] = 'Ingresá el nombre de la calle (hasta 100 caracteres).';
    } else {
        // Sin duplicados. La comparación la hace MySQL con la intercalación
        // utf8mb4_spanish_ci, que no distingue mayúsculas ni tildes:
        // "mitre" o "MITRE" se consideran la misma calle que "Mitre".
        $consulta = $pdo->prepare('SELECT nombre FROM calle WHERE nombre = ?');
        $consulta->execute([$nombre]);
        $existente = $consulta->fetchColumn();

        if ($existente !== false) {
            $errores[] = 'La calle "' . $existente . '" ya está cargada.';
        }
    }

    if (empty($errores)) {
        try {
            $consulta = $pdo->prepare('INSERT INTO calle (nombre) VALUES (?)');
            $consulta->execute([$nombre]);

            header('Location: admin_calles.php?ok=' . $pdo->lastInsertId());
            exit;
        } catch (PDOException $e) {
            // 23000 = se violó una restricción UNIQUE (por si dos personas la cargan a la vez)
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $errores[] = 'La calle "' . $nombre . '" ya está cargada.';
        }
    }
}

// ---------------------------------------------------------------------
// Lista de calles, con cuántos focos y cuántos tickets tiene cada una
// ---------------------------------------------------------------------
$calles = $pdo->query('SELECT c.id, c.nombre,
                              (SELECT COUNT(*) FROM foco f WHERE f.calle_id = c.id) AS focos,
                              (SELECT COUNT(*) FROM reclamo r WHERE r.calle_id = c.id) AS tickets
                       FROM calle c
                       ORDER BY c.nombre')->fetchAll();

// Calle recién agregada (para el mensaje de éxito)
$idOk = (int) ($_GET['ok'] ?? 0);
$calleOk = null;
foreach ($calles as $calle) {
    if ($calle['id'] === $idOk) {
        $calleOk = $calle['nombre'];
    }
}

$titulo = 'Calles';
require 'includes/header.php';
?>

<p class="miga"><a href="admin.php">Administración</a> &rsaquo; Calles</p>
<h1>Calles</h1>

<?php if ($calleOk !== null): ?>
    <div class="mensaje mensaje-exito">
        Se agregó la calle <strong><?= htmlspecialchars($calleOk) ?></strong>. Ya aparece en el menú desplegable.<br>
        Todavía no tiene focos: para poder cargarle reclamos,
        <a href="admin_focos.php?calle_id=<?= $idOk ?>">agregá sus focos en Administración &rsaquo; Focos</a>.
    </div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <div class="mensaje mensaje-error">
        <?php foreach ($errores as $error): ?>
            <?= htmlspecialchars($error) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Formulario para agregar una calle -->
<form method="post" action="admin_calles.php" class="tarjeta">
    <h2>Agregar calle</h2>
    <div class="campo">
        <label for="nombre">Nombre de la calle</label>
        <input type="text" name="nombre" id="nombre" maxlength="100" required
               value="<?= htmlspecialchars($nombre) ?>">
    </div>
    <div class="acciones">
        <button type="submit" class="boton">Agregar calle</button>
    </div>
</form>

<!-- Lista de calles -->
<section class="tarjeta">
    <h2><?= count($calles) ?> calle(s)</h2>
    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Calle</th>
                    <th>Focos</th>
                    <th>Tickets cargados</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($calles as $calle): ?>
                    <tr class="<?= $calle['id'] === $idOk ? 'fila-nueva' : '' ?>">
                        <td><?= htmlspecialchars($calle['nombre']) ?></td>
                        <td><a href="admin_focos.php?calle_id=<?= $calle['id'] ?>"><?= $calle['focos'] ?></a></td>
                        <td><?= $calle['tickets'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
