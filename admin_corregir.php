<?php
// =====================================================================
// admin_corregir.php  (Panel de administración - solo administrador)
// Corregir un reclamo mal cargado: la dirección del ticket o los datos
// de sus vecinos. Cada campo que cambia queda registrado en la tabla
// correccion (quién, cuándo, valor anterior, valor nuevo y motivo).
// Si cambia la dirección, se recalcula el foco y se respeta la regla de
// duplicados por foco (no puede haber dos tickets abiertos del mismo foco).
// =====================================================================

require_once 'includes/sesion.php';
require_once 'includes/funciones.php';
requerirPermiso('admin_corregir.php');   // solo administrador

// Lista de calles para el menú desplegable
$calles       = $pdo->query('SELECT id, nombre FROM calle ORDER BY nombre')->fetchAll();
$nombresCalle = array_column($calles, 'nombre', 'id');

// N° de ticket: viene de la búsqueda (GET) o del formulario de corrección (POST)
$nroTicket = isset($_POST['nro_ticket']) ? textoRecibido($_POST, 'nro_ticket') : textoRecibido($_GET, 'nro_ticket');
$buscado   = $nroTicket !== '';

$errores = [];
$aviso   = '';
$ticket  = null;
$vecinos = [];

if ($buscado && filter_var($nroTicket, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
    $errores[] = 'El n° de ticket tiene que ser un número mayor a 0.';
} elseif ($buscado) {
    // Datos actuales del ticket y de sus vecinos (lo que hay hoy en la base)
    $consulta = $pdo->prepare('SELECT r.nro_ticket, r.calle_id, c.nombre AS calle, r.altura, r.fecha, r.estado,
                                      r.foco_id, f.altura_desde, f.altura_hasta
                               FROM reclamo r
                               JOIN calle c     ON c.id = r.calle_id
                               LEFT JOIN foco f ON f.id = r.foco_id
                               WHERE r.nro_ticket = ?');
    $consulta->execute([$nroTicket]);
    $ticket = $consulta->fetch() ?: null;

    $consulta = $pdo->prepare('SELECT id, nombre, apellido, telefono, fecha
                               FROM vecino WHERE nro_ticket = ? ORDER BY fecha, id');
    $consulta->execute([$nroTicket]);
    $vecinos = $consulta->fetchAll();
}

// Valores que se muestran en el formulario: al principio, los de la base
$form   = [];
$motivo = '';
if ($ticket) {
    $form['calle_id'] = $ticket['calle_id'];
    $form['altura']   = $ticket['altura'];
    foreach ($vecinos as $v) {
        $form['vecinos'][$v['id']] = ['nombre' => $v['nombre'], 'apellido' => $v['apellido'], 'telefono' => $v['telefono']];
    }
}

// ---------------------------------------------------------------------
// Se envió la corrección
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ticket) {

    // Tomamos lo que escribió el administrador
    $form['calle_id'] = textoRecibido($_POST, 'calle_id');
    $form['altura']   = textoRecibido($_POST, 'altura');
    $motivo           = textoRecibido($_POST, 'motivo');

    // Recorremos los vecinos de la BASE (no los del formulario): así solo se
    // pueden corregir vecinos que de verdad pertenecen a este ticket
    $vecinosRecibidos = is_array($_POST['vecinos'] ?? null) ? $_POST['vecinos'] : [];
    foreach ($vecinos as $v) {
        $datosRecibidos = is_array($vecinosRecibidos[$v['id']] ?? null) ? $vecinosRecibidos[$v['id']] : [];
        foreach (['nombre', 'apellido', 'telefono'] as $campo) {
            $form['vecinos'][$v['id']][$campo] = textoRecibido($datosRecibidos, $campo);
        }
    }

    // --- Validaciones (las mismas reglas que al cargar un reclamo) ---
    $errores = validarDireccion($form['calle_id'], $form['altura'], $nombresCalle);
    foreach ($vecinos as $v) {
        $datos = $form['vecinos'][$v['id']];
        foreach (validarVecino($datos['nombre'], $datos['apellido'], $datos['telefono']) as $error) {
            $errores[] = $v['nombre'] . ' ' . $v['apellido'] . ': ' . $error;
        }
    }
    if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 200) {
        $errores[] = 'Escribí el motivo de la corrección (entre 5 y 200 caracteres).';
    }

    // --- Armamos la lista de cambios: solo lo que realmente cambió ---
    $cambios = [];
    if (empty($errores)) {
        $direccionCambio = (int) $form['calle_id'] !== $ticket['calle_id'] || (int) $form['altura'] !== $ticket['altura'];
        $focoNuevo = null;
        if ($direccionCambio) {
            // Recalculamos el foco de la dirección nueva
            $focoNuevo = buscarFoco($pdo, $form['calle_id'], $form['altura']);
            if ($focoNuevo === null) {
                $errores[] = MENSAJE_SIN_FOCO;
            } else {
                // En el historial queda la dirección y el foco, antes y después
                $cambios[] = [
                    'vecino_id' => null,
                    'campo'     => 'Dirección',
                    'anterior'  => $ticket['calle'] . ' ' . $ticket['altura']
                                   . ($ticket['foco_id'] !== null ? ' (foco #' . $ticket['foco_id'] . ')' : ' (sin foco)'),
                    'nuevo'     => $nombresCalle[$form['calle_id']] . ' ' . (int) $form['altura']
                                   . ' (foco #' . $focoNuevo['id'] . ')',
                ];
            }
        }

        $etiquetas = ['nombre' => 'Nombre', 'apellido' => 'Apellido', 'telefono' => 'Teléfono'];
        foreach ($vecinos as $v) {
            foreach ($etiquetas as $campo => $etiqueta) {
                $nuevo = $form['vecinos'][$v['id']][$campo];
                if ($nuevo !== $v[$campo]) {
                    $cambios[] = [
                        'vecino_id' => $v['id'],
                        'campo'     => $etiqueta,
                        'anterior'  => $v[$campo],
                        'nuevo'     => $nuevo,
                        'columna'   => $campo,   // columna de la tabla vecino a actualizar
                    ];
                }
            }
        }

        // Regla de duplicados por foco: si el ticket está abierto y la corrección
        // lo pasa a OTRO foco, ese foco no puede tener ya un ticket abierto
        // (quedarían dos tickets abiertos para el mismo foco).
        // Si la dirección nueva cae en el mismo foco, no hay conflicto.
        if ($focoNuevo !== null && $focoNuevo['id'] !== $ticket['foco_id'] && $ticket['estado'] !== 'Resuelto') {
            $consulta = $pdo->prepare("SELECT nro_ticket FROM reclamo
                                       WHERE foco_id = ? AND nro_ticket <> ?
                                         AND estado IN ('Pendiente', 'En proceso')
                                       LIMIT 1");
            $consulta->execute([$focoNuevo['id'], $ticket['nro_ticket']]);
            $otro = $consulta->fetchColumn();
            if ($otro !== false) {
                $errores[] = "En ese foco (#{$focoNuevo['id']}) ya está abierto el ticket #$otro. No se puede mover este ticket ahí: quedarían dos tickets abiertos para el mismo foco.";
            }
        }

        if (empty($errores) && empty($cambios)) {
            $aviso = 'No cambiaste ningún dato: no hay nada para guardar.';
        }
    }

    // --- Guardamos todo junto en una transacción ---
    if (empty($errores) && !empty($cambios)) {
        $idUsuario = usuarioActual()['id'];   // quién corrige: sale de la sesión
        $pdo->beginTransaction();

        $registrar = $pdo->prepare('INSERT INTO correccion (usuario_id, nro_ticket, vecino_id, campo, valor_anterior, valor_nuevo, motivo)
                                    VALUES (?, ?, ?, ?, ?, ?, ?)');

        foreach ($cambios as $cambio) {
            if ($cambio['vecino_id'] === null) {
                // Cambió la dirección del ticket: guardamos la nueva y su foco
                $consulta = $pdo->prepare('UPDATE reclamo SET calle_id = ?, altura = ?, foco_id = ? WHERE nro_ticket = ?');
                $consulta->execute([$form['calle_id'], $form['altura'], $focoNuevo['id'], $ticket['nro_ticket']]);
            } else {
                // Cambió un dato de un vecino. El nombre de la columna sale de
                // nuestra lista fija ($etiquetas), nunca de lo que escribió el usuario.
                $consulta = $pdo->prepare("UPDATE vecino SET {$cambio['columna']} = ? WHERE id = ?");
                $consulta->execute([$cambio['nuevo'], $cambio['vecino_id']]);
            }

            // Una fila en el registro por cada campo corregido
            $registrar->execute([$idUsuario, $ticket['nro_ticket'], $cambio['vecino_id'],
                                 $cambio['campo'], $cambio['anterior'], $cambio['nuevo'], $motivo]);
        }

        $pdo->commit();

        header('Location: admin_corregir.php?nro_ticket=' . $ticket['nro_ticket'] . '&ok=' . count($cambios));
        exit;
    }
}

// ---------------------------------------------------------------------
// Historial de correcciones del ticket (de la más nueva a la más vieja)
// ---------------------------------------------------------------------
$historial = [];
if ($ticket) {
    $consulta = $pdo->prepare("SELECT co.fecha, co.campo, co.valor_anterior, co.valor_nuevo, co.motivo,
                                      CONCAT(u.nombre, ' ', u.apellido) AS corregido_por,
                                      CONCAT(v.nombre, ' ', v.apellido) AS vecino
                               FROM correccion co
                               JOIN usuario u      ON u.id = co.usuario_id
                               LEFT JOIN vecino v  ON v.id = co.vecino_id
                               WHERE co.nro_ticket = ?
                               ORDER BY co.fecha DESC, co.id DESC");
    $consulta->execute([$ticket['nro_ticket']]);
    $historial = $consulta->fetchAll();
}

$titulo = 'Corregir reclamo';
require 'includes/header.php';
?>

<p class="miga"><a href="admin.php">Administración</a> &rsaquo; Corregir reclamo</p>
<h1>Corregir un reclamo</h1>

<!-- Búsqueda del ticket a corregir -->
<form method="get" action="admin_corregir.php" class="tarjeta">
    <div class="fila">
        <div class="campo">
            <label for="buscar_ticket">N° de ticket a corregir</label>
            <input type="number" name="nro_ticket" id="buscar_ticket" min="1" required value="<?= htmlspecialchars($nroTicket) ?>">
        </div>
    </div>
    <div class="acciones">
        <button type="submit" class="boton">Buscar ticket</button>
    </div>
</form>

<?php if (isset($_GET['ok'])): ?>
    <div class="mensaje mensaje-exito">
        Corrección guardada: <strong><?= (int) $_GET['ok'] ?> dato(s)</strong> modificados.
        Quedó registrada en el historial, abajo.
    </div>
<?php endif; ?>

<?php if ($aviso !== ''): ?>
    <div class="mensaje mensaje-aviso"><?= htmlspecialchars($aviso) ?></div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <div class="mensaje mensaje-error">
        <strong>No se guardó la corrección:</strong>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($buscado && empty($errores) && !$ticket): ?>
    <div class="mensaje mensaje-aviso">No existe el ticket <strong>#<?= (int) $nroTicket ?></strong>.</div>
<?php endif; ?>

<?php if ($ticket): ?>
    <form method="post" action="admin_corregir.php">
        <input type="hidden" name="nro_ticket" value="<?= $ticket['nro_ticket'] ?>">

        <!-- Dirección del ticket -->
        <section class="tarjeta">
            <h2>
                Ticket #<?= $ticket['nro_ticket'] ?>
                <span class="<?= claseEstado($ticket['estado']) ?>"><?= $ticket['estado'] ?></span>
            </h2>
            <p class="texto-suave">
                Creado el <?= formatoFecha($ticket['fecha']) ?>
                &middot; <?= textoFoco($ticket['foco_id'], $ticket['altura_desde'], $ticket['altura_hasta']) ?>.
                Modificá solo lo que esté mal: si cambiás la dirección, el foco se recalcula solo.
            </p>

            <h3>Dirección</h3>
            <div class="fila">
                <div class="campo">
                    <label for="calle_id">Calle</label>
                    <select name="calle_id" id="calle_id" required>
                        <?php foreach ($calles as $calle): ?>
                            <option value="<?= $calle['id'] ?>" <?= $form['calle_id'] == $calle['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($calle['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo">
                    <label for="altura">Altura</label>
                    <input type="number" name="altura" id="altura" min="1" max="99999" required
                           value="<?= htmlspecialchars($form['altura']) ?>">
                </div>
            </div>

            <!-- Vecinos del ticket -->
            <h3>Vecinos que reclamaron</h3>
            <?php foreach ($vecinos as $v): ?>
                <?php $datos = $form['vecinos'][$v['id']]; ?>
                <fieldset class="vecino-corregir">
                    <legend>Reclamo del <?= formatoFecha($v['fecha']) ?></legend>
                    <div class="fila">
                        <div class="campo">
                            <label for="nombre_<?= $v['id'] ?>">Nombre</label>
                            <input type="text" name="vecinos[<?= $v['id'] ?>][nombre]" id="nombre_<?= $v['id'] ?>" maxlength="50" required
                                   value="<?= htmlspecialchars($datos['nombre']) ?>">
                        </div>
                        <div class="campo">
                            <label for="apellido_<?= $v['id'] ?>">Apellido</label>
                            <input type="text" name="vecinos[<?= $v['id'] ?>][apellido]" id="apellido_<?= $v['id'] ?>" maxlength="50" required
                                   value="<?= htmlspecialchars($datos['apellido']) ?>">
                        </div>
                        <div class="campo">
                            <label for="telefono_<?= $v['id'] ?>">Teléfono</label>
                            <input type="tel" name="vecinos[<?= $v['id'] ?>][telefono]" id="telefono_<?= $v['id'] ?>" maxlength="20" required
                                   value="<?= htmlspecialchars($datos['telefono']) ?>">
                        </div>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <!-- Motivo: obligatorio, queda en el historial -->
            <div class="campo">
                <label for="motivo">Motivo de la corrección (obligatorio)</label>
                <input type="text" name="motivo" id="motivo" maxlength="200" required
                       placeholder="Ej.: el vecino avisó que la altura estaba mal anotada"
                       value="<?= htmlspecialchars($motivo) ?>">
            </div>

            <div class="acciones">
                <button type="submit" class="boton">Guardar corrección</button>
                <a href="admin_corregir.php?nro_ticket=<?= $ticket['nro_ticket'] ?>" class="boton boton-secundario">Descartar cambios</a>
            </div>
        </section>
    </form>

    <!-- Historial de correcciones -->
    <section class="tarjeta">
        <h2>Historial de correcciones</h2>
        <?php if (empty($historial)): ?>
            <p class="texto-suave">Este ticket nunca fue corregido.</p>
        <?php else: ?>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Corregido por</th>
                            <th>Dato</th>
                            <th>Antes</th>
                            <th>Después</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $h): ?>
                            <tr>
                                <td><?= formatoFecha($h['fecha']) ?></td>
                                <td><?= htmlspecialchars($h['corregido_por']) ?></td>
                                <td>
                                    <?= htmlspecialchars($h['campo']) ?>
                                    <?php if ($h['vecino']): ?>
                                        <span class="detalle-trabajo">de <?= htmlspecialchars($h['vecino']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($h['valor_anterior']) ?></td>
                                <td><strong><?= htmlspecialchars($h['valor_nuevo']) ?></strong></td>
                                <td><?= htmlspecialchars($h['motivo']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
