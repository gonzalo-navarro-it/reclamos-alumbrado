<?php
// =====================================================================
// mantenimiento.php  (Pantalla 3 - Mantenimiento)
// Lista los tickets abiertos (Pendiente y En proceso), ordenados por prioridad:
//   1) más vecinos primero
//   2) a igual cantidad de vecinos, el más antiguo primero
// Cada ticket tiene un botón para avanzar su estado:
//   Pendiente -> En proceso -> Resuelto
// Para marcarlo Resuelto hay que elegir obligatoriamente el trabajo realizado.
// =====================================================================

require_once 'includes/sesion.php';      // incluye también la conexión ($pdo)
require_once 'includes/funciones.php';
requerirPermiso('mantenimiento.php');    // solo mantenimiento y administrador
                                         // (se controla antes de procesar los botones)

// Orden de los estados: para cada estado, cuál es el siguiente
$siguienteEstado = [
    'Pendiente'  => 'En proceso',
    'En proceso' => 'Resuelto',
];

// ---------------------------------------------------------------------
// Se apretó un botón para avanzar el estado de un ticket
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nroTicket    = (int) ($_POST['nro_ticket'] ?? 0);
    $estadoActual = textoRecibido($_POST, 'estado_actual');

    // Trazabilidad: quién hace el cambio (sale de la sesión, no del formulario)
    $idUsuario = usuarioActual()['id'];

    if ($estadoActual === 'Pendiente') {
        // --- Pendiente -> En proceso ---
        // El WHERE pide también el estado actual: si el ticket ya cambió
        // (por ejemplo, se apretó dos veces el botón), no se actualiza de nuevo.
        $consulta = $pdo->prepare("UPDATE reclamo
                                   SET estado = 'En proceso', usuario_en_proceso_id = ?
                                   WHERE nro_ticket = ? AND estado = 'Pendiente'");
        $consulta->execute([$idUsuario, $nroTicket]);

    } elseif ($estadoActual === 'En proceso') {
        // --- En proceso -> Resuelto: hay que registrar el trabajo realizado ---
        $tipoTrabajo = textoRecibido($_POST, 'tipo_trabajo');
        $detalle     = textoRecibido($_POST, 'detalle_trabajo');

        // El tipo tiene que ser uno de la lista
        $tipoValido = in_array($tipoTrabajo, TIPOS_TRABAJO, true);
        // Si es "Otro", el detalle es obligatorio (hasta 100 caracteres)
        $detalleValido = $tipoTrabajo !== 'Otro' || ($detalle !== '' && mb_strlen($detalle) <= 100);

        if (!$tipoValido || !$detalleValido) {
            // Volvemos a la lista con un aviso, sin cambiar nada
            header("Location: mantenimiento.php?error=trabajo&ticket=$nroTicket");
            exit;
        }

        // El detalle solo se guarda para "Otro"; para el resto queda NULL
        if ($tipoTrabajo !== 'Otro') {
            $detalle = null;
        }

        // NOW() guarda la fecha y hora actual como fecha de resolución
        $consulta = $pdo->prepare("UPDATE reclamo
                                   SET estado = 'Resuelto', tipo_trabajo = ?, detalle_trabajo = ?, fecha_resolucion = NOW(),
                                       usuario_resuelto_id = ?
                                   WHERE nro_ticket = ? AND estado = 'En proceso'");
        $consulta->execute([$tipoTrabajo, $detalle, $idUsuario, $nroTicket]);

    } else {
        // Estado desconocido: no hacemos nada
        header('Location: mantenimiento.php');
        exit;
    }

    // rowCount() dice cuántas filas se modificaron: 1 si salió bien, 0 si no
    if ($consulta->rowCount() === 1) {
        header("Location: mantenimiento.php?ticket=$nroTicket&estado=" . urlencode($siguienteEstado[$estadoActual]));
    } else {
        header('Location: mantenimiento.php?error=1');
    }
    exit;
}

// ---------------------------------------------------------------------
// Lista de tickets abiertos, ordenada por prioridad
// ---------------------------------------------------------------------
$sql = "SELECT r.nro_ticket, c.nombre AS calle, r.altura, r.fecha, r.estado,
               r.foco_id, f.altura_desde, f.altura_hasta,
               COUNT(v.id) AS vecinos
        FROM reclamo r
        JOIN calle c       ON c.id = r.calle_id
        LEFT JOIN foco f   ON f.id = r.foco_id
        LEFT JOIN vecino v ON v.nro_ticket = r.nro_ticket
        WHERE r.estado IN ('Pendiente', 'En proceso')
        GROUP BY r.nro_ticket, c.nombre, r.altura, r.fecha, r.estado,
                 r.foco_id, f.altura_desde, f.altura_hasta
        ORDER BY vecinos DESC, r.fecha ASC";
$tickets = $pdo->query($sql)->fetchAll();

$titulo = 'Tickets abiertos';
require 'includes/header.php';
?>

<h1>Tickets abiertos</h1>

<?php $estadoNuevo = textoRecibido($_GET, 'estado'); ?>
<?php if (isset($_GET['ticket']) && $estadoNuevo !== ''): ?>
    <div class="mensaje mensaje-exito">
        El ticket <strong>#<?= (int) $_GET['ticket'] ?></strong> pasó a
        <strong><?= htmlspecialchars($estadoNuevo) ?></strong>.
        <?php if ($estadoNuevo === 'Resuelto'): ?>
            Se registró el trabajo realizado y ya no aparece en esta lista.
        <?php endif; ?>
    </div>
<?php elseif (($_GET['error'] ?? '') === 'trabajo'): ?>
    <div class="mensaje mensaje-error">
        No se marcó como Resuelto el ticket <strong>#<?= (int) ($_GET['ticket'] ?? 0) ?></strong>:
        elegí el trabajo realizado y, si es "Otro", describilo (hasta 100 caracteres).
    </div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="mensaje mensaje-error">
        No se pudo actualizar el ticket: puede que su estado ya haya cambiado. Revisá la lista.
    </div>
<?php endif; ?>

<?php if (empty($tickets)): ?>
    <div class="mensaje mensaje-exito">No hay tickets abiertos. ¡Todo resuelto!</div>
<?php else: ?>
    <p class="texto-suave">
        <?= count($tickets) ?> ticket(s) abiertos, ordenados por prioridad
        (más vecinos primero; a igual cantidad, el más antiguo primero).
    </p>

    <div class="lista-tickets">
        <?php foreach ($tickets as $ticket): ?>
            <?php $nro = $ticket['nro_ticket']; ?>
            <article class="ticket">
                <div class="ticket-encabezado">
                    <span class="ticket-numero">#<?= $nro ?></span>
                    <span class="<?= claseEstado($ticket['estado']) ?>"><?= $ticket['estado'] ?></span>
                </div>

                <p class="ticket-direccion">
                    <?= htmlspecialchars($ticket['calle']) ?> <?= $ticket['altura'] ?>
                    <!-- N° de foco: así la cuadrilla sabe exactamente qué luminaria revisar -->
                    <span class="ticket-foco"><?= textoFoco($ticket['foco_id'], $ticket['altura_desde'], $ticket['altura_hasta']) ?></span>
                </p>

                <p class="ticket-datos">
                    <strong><?= $ticket['vecinos'] ?></strong> vecino(s) reclamaron
                    &middot; Desde el <?= formatoFecha($ticket['fecha']) ?>
                </p>

                <!-- Formulario para avanzar el estado -->
                <form method="post" action="mantenimiento.php" class="form-resolver">
                    <input type="hidden" name="nro_ticket" value="<?= $nro ?>">
                    <input type="hidden" name="estado_actual" value="<?= $ticket['estado'] ?>">

                    <?php if ($ticket['estado'] === 'Pendiente'): ?>
                        <button type="submit" class="boton boton-ancho">Pasar a En proceso</button>

                    <?php else: ?>
                        <!-- Para resolver, se elige obligatoriamente el trabajo realizado -->
                        <div class="campo">
                            <label for="tipo_<?= $nro ?>">Trabajo realizado</label>
                            <select name="tipo_trabajo" id="tipo_<?= $nro ?>" required>
                                <option value="">-- Elegí el trabajo --</option>
                                <?php foreach (TIPOS_TRABAJO as $tipo): ?>
                                    <option value="<?= htmlspecialchars($tipo) ?>"><?= htmlspecialchars($tipo) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- Este campo solo se ve si se elige "Otro" (lo resuelve el CSS) -->
                        <div class="campo campo-otro">
                            <label for="detalle_<?= $nro ?>">¿Qué se hizo? (obligatorio si es "Otro")</label>
                            <input type="text" name="detalle_trabajo" id="detalle_<?= $nro ?>" maxlength="100">
                        </div>
                        <button type="submit" class="boton boton-ancho boton-resolver">Marcar Resuelto</button>
                    <?php endif; ?>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
