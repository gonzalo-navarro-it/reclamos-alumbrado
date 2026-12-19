<?php
// =====================================================================
// admin_focos.php  (Panel de administración - solo administrador)
// Focos: listar los focos de cada calle y agregar focos nuevos.
// Un foco cubre un tramo de alturas de una calle (desde - hasta).
// Reglas al agregar:
//   - "desde" tiene que ser menor o igual que "hasta"
//   - el tramo no se puede superponer con otro foco de la misma calle
// Los focos no se borran: los tickets ya cargados apuntan a ellos.
// =====================================================================

require_once 'includes/sesion.php';
require_once 'includes/funciones.php';
requerirPermiso('admin_focos.php');   // solo administrador

// Lista de calles para los menús desplegables, con cuántos focos tiene cada una
$calles = $pdo->query('SELECT c.id, c.nombre,
                              (SELECT COUNT(*) FROM foco f WHERE f.calle_id = c.id) AS focos
                       FROM calle c
                       ORDER BY c.nombre')->fetchAll();
$nombresCalle = array_column($calles, 'nombre', 'id');

// Calle que se está mirando (por la URL). Por defecto, ninguna.
$calleVer = textoRecibido($_GET, 'calle_id');

$nuevo   = ['calle_id' => $calleVer, 'desde' => '', 'hasta' => ''];
$errores = [];

// ---------------------------------------------------------------------
// Se envió el formulario para agregar un foco
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($nuevo as $campo => $valor) {
        $nuevo[$campo] = textoRecibido($_POST, $campo);
    }
    $calleVer = $nuevo['calle_id'];   // después de guardar, mostramos esa calle

    // --- Validaciones ---
    $rango = ['options' => ['min_range' => 1, 'max_range' => 99999]];
    if (!isset($nombresCalle[$nuevo['calle_id']])) {
        $errores[] = 'Elegí una calle de la lista.';
    }
    if (filter_var($nuevo['desde'], FILTER_VALIDATE_INT, $rango) === false
        || filter_var($nuevo['hasta'], FILTER_VALIDATE_INT, $rango) === false) {
        $errores[] = 'Las alturas "desde" y "hasta" tienen que ser números entre 1 y 99999.';
    } elseif ((int) $nuevo['desde'] > (int) $nuevo['hasta']) {
        $errores[] = 'La altura "desde" tiene que ser menor o igual que "hasta".';
    }

    if (empty($errores)) {
        // Usamos una transacción y bloqueamos la fila de la calle (FOR UPDATE):
        // si dos administradores agregan un foco en la misma calle al mismo tiempo,
        // el segundo espera a que termine el primero, y así el control de
        // superposición no puede fallar.
        $pdo->beginTransaction();
        $consulta = $pdo->prepare('SELECT id FROM calle WHERE id = ? FOR UPDATE');
        $consulta->execute([$nuevo['calle_id']]);

        // --- Superposición ---
        // Dos tramos se superponen si cada uno empieza antes de que termine el otro:
        //   tramo existente: altura_desde ... altura_hasta
        //   tramo nuevo:     desde ... hasta
        //   se superponen si altura_desde <= hasta  Y  altura_hasta >= desde
        $consulta = $pdo->prepare('SELECT id, altura_desde, altura_hasta
                                   FROM foco
                                   WHERE calle_id = ? AND altura_desde <= ? AND altura_hasta >= ?
                                   ORDER BY altura_desde
                                   LIMIT 1');
        $consulta->execute([$nuevo['calle_id'], $nuevo['hasta'], $nuevo['desde']]);
        $choca = $consulta->fetch();

        if ($choca) {
            $pdo->rollBack();
            $errores[] = 'Ese tramo se superpone con el ' . textoFoco($choca['id'], $choca['altura_desde'], $choca['altura_hasta'])
                       . ' de ' . $nombresCalle[$nuevo['calle_id']] . '.';
        } else {
            $consulta = $pdo->prepare('INSERT INTO foco (calle_id, altura_desde, altura_hasta) VALUES (?, ?, ?)');
            $consulta->execute([$nuevo['calle_id'], $nuevo['desde'], $nuevo['hasta']]);
            $idFoco = $pdo->lastInsertId();

            // Los tickets que habían quedado sin foco y caen en este tramo
            // se asignan solos al foco nuevo
            $consulta = $pdo->prepare('UPDATE reclamo SET foco_id = ?
                                       WHERE foco_id IS NULL AND calle_id = ? AND altura BETWEEN ? AND ?');
            $consulta->execute([$idFoco, $nuevo['calle_id'], $nuevo['desde'], $nuevo['hasta']]);
            $asignados = $consulta->rowCount();

            $pdo->commit();

            header("Location: admin_focos.php?calle_id={$nuevo['calle_id']}&ok=$idFoco&asignados=$asignados");
            exit;
        }
    }
}

// ---------------------------------------------------------------------
// Focos de la calle elegida, con sus tickets (totales y abiertos)
// ---------------------------------------------------------------------
$focos = [];
if (isset($nombresCalle[$calleVer])) {
    $consulta = $pdo->prepare("SELECT f.id, f.altura_desde, f.altura_hasta,
                                      (SELECT COUNT(*) FROM reclamo r WHERE r.foco_id = f.id) AS tickets,
                                      (SELECT COUNT(*) FROM reclamo r WHERE r.foco_id = f.id
                                          AND r.estado IN ('Pendiente', 'En proceso')) AS abiertos
                               FROM foco f
                               WHERE f.calle_id = ?
                               ORDER BY f.altura_desde");
    $consulta->execute([$calleVer]);
    $focos = $consulta->fetchAll();
}

// Tickets que quedaron sin foco (por ejemplo, alturas que ningún tramo cubre)
$sinFoco = $pdo->query('SELECT r.nro_ticket, c.nombre AS calle, r.altura, r.estado
                        FROM reclamo r JOIN calle c ON c.id = r.calle_id
                        WHERE r.foco_id IS NULL
                        ORDER BY r.nro_ticket')->fetchAll();

$idOk = (int) ($_GET['ok'] ?? 0);

$titulo = 'Focos';
require 'includes/header.php';
?>

<p class="miga"><a href="admin.php">Administración</a> &rsaquo; Focos</p>
<h1>Focos</h1>

<?php if ($idOk > 0): ?>
    <div class="mensaje mensaje-exito">
        Se agregó el <strong>foco #<?= $idOk ?></strong>.
        <?php if ((int) ($_GET['asignados'] ?? 0) > 0): ?>
            Se le asignaron <?= (int) $_GET['asignados'] ?> ticket(s) que no tenían foco.
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <div class="mensaje mensaje-error">
        <strong>No se agregó el foco:</strong>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($sinFoco)): ?>
    <!-- Aviso: tickets cuya dirección no cae en ningún foco -->
    <div class="mensaje mensaje-aviso">
        <strong><?= count($sinFoco) ?> ticket(s) sin foco:</strong>
        <?php foreach ($sinFoco as $i => $t): ?>
            <?= $i > 0 ? '&middot;' : '' ?>
            <a href="consultar.php?nro_ticket=<?= $t['nro_ticket'] ?>">#<?= $t['nro_ticket'] ?></a>
            (<?= htmlspecialchars($t['calle']) ?> <?= $t['altura'] ?>)
        <?php endforeach; ?>
        <br>Si agregás un foco que cubra su dirección, se les asigna solo.
    </div>
<?php endif; ?>

<!-- Formulario para agregar un foco -->
<form method="post" action="admin_focos.php" class="tarjeta">
    <h2>Agregar foco</h2>
    <div class="fila">
        <div class="campo">
            <label for="calle_nueva">Calle</label>
            <select name="calle_id" id="calle_nueva" required>
                <option value="">-- Elegí una calle --</option>
                <?php foreach ($calles as $calle): ?>
                    <option value="<?= $calle['id'] ?>" <?= $nuevo['calle_id'] == $calle['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($calle['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="desde">Altura desde</label>
            <input type="number" name="desde" id="desde" min="1" max="99999" required value="<?= htmlspecialchars($nuevo['desde']) ?>">
        </div>
        <div class="campo">
            <label for="hasta">Altura hasta</label>
            <input type="number" name="hasta" id="hasta" min="1" max="99999" required value="<?= htmlspecialchars($nuevo['hasta']) ?>">
        </div>
    </div>
    <div class="acciones">
        <button type="submit" class="boton">Agregar foco</button>
    </div>
</form>

<!-- Listado de focos por calle -->
<section class="tarjeta">
    <h2>Focos por calle</h2>
    <form method="get" action="admin_focos.php" class="fila">
        <div class="campo">
            <label for="calle_ver">Calle</label>
            <select name="calle_id" id="calle_ver" required>
                <option value="">-- Elegí una calle --</option>
                <?php foreach ($calles as $calle): ?>
                    <option value="<?= $calle['id'] ?>" <?= $calleVer == $calle['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($calle['nombre']) ?> (<?= $calle['focos'] ?> focos)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo campo-boton">
            <button type="submit" class="boton">Ver focos</button>
        </div>
    </form>

    <?php if (isset($nombresCalle[$calleVer])): ?>
        <h3><?= htmlspecialchars($nombresCalle[$calleVer]) ?> &middot; <?= count($focos) ?> foco(s)</h3>
        <?php if (empty($focos)): ?>
            <p class="texto-suave">Esta calle todavía no tiene focos: no se le pueden cargar reclamos hasta que agregues alguno.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>N° de foco</th>
                            <th>Tramo (alturas)</th>
                            <th>Tickets</th>
                            <th>Abiertos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($focos as $f): ?>
                            <tr class="<?= $f['id'] === $idOk ? 'fila-nueva' : '' ?>">
                                <td><strong>#<?= $f['id'] ?></strong></td>
                                <td><?= $f['altura_desde'] ?> a <?= $f['altura_hasta'] ?></td>
                                <td>
                                    <?php if ($f['tickets'] > 0): ?>
                                        <a href="consultar.php?nro_foco=<?= $f['id'] ?>"><?= $f['tickets'] ?></a>
                                    <?php else: ?>
                                        0
                                    <?php endif; ?>
                                </td>
                                <td><?= $f['abiertos'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
