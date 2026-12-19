<?php
// =====================================================================
// consultar.php  (Pantalla 2 - Oficina)
// Permite consultar el estado de los reclamos de tres formas:
//   - Por n° de ticket: muestra ese ticket y la lista de vecinos que reclamaron.
//   - Por n° de foco: muestra todos los tickets de ese foco.
//   - Por dirección (calle + altura): busca el foco de esa dirección y muestra
//     todos los tickets de ese foco (aunque se hayan cargado con otra altura
//     del mismo tramo), del más reciente al más antiguo.
// En todos los casos muestra el foco y la trazabilidad: quién cargó, quién
// lo pasó a En proceso, quién lo resolvió y quién lo corrigió.
// =====================================================================

require_once 'includes/sesion.php';      // incluye también la conexión ($pdo)
require_once 'includes/funciones.php';
requerirPermiso('consultar.php');        // solo oficina y administrador

// Lista de calles para el menú desplegable
$calles       = $pdo->query('SELECT id, nombre FROM calle ORDER BY nombre')->fetchAll();
$nombresCalle = array_column($calles, 'nombre', 'id');

// Datos de búsqueda: vienen por la URL (método GET)
$nroTicket = textoRecibido($_GET, 'nro_ticket');
$nroFoco   = textoRecibido($_GET, 'nro_foco');
$calleId   = textoRecibido($_GET, 'calle_id');
$altura    = textoRecibido($_GET, 'altura');

// Qué búsqueda se hizo: 'ticket', 'foco', 'direccion' o null (todavía ninguna)
if (isset($_GET['nro_ticket'])) {
    $modo = 'ticket';
} elseif (isset($_GET['nro_foco'])) {
    $modo = 'foco';
} elseif (isset($_GET['calle_id'])) {
    $modo = 'direccion';
} else {
    $modo = null;
}

$errores = [];
$tickets = [];
$vecinos = [];      // lista de vecinos, solo en la búsqueda por ticket
$foco    = null;    // foco buscado (búsqueda por foco o por dirección)

// Parte común de la consulta para las tres búsquedas. Lo que cambia es el WHERE.
//   - El foco sale de unir la tabla foco (LEFT JOIN: los tickets viejos sin foco también aparecen).
//   - La cantidad de vecinos y quién cargó el reclamo salen de subconsultas a vecino.
//     "Cargado por" es el usuario que cargó al PRIMER vecino (el que creó el ticket).
//   - Quién lo pasó a En proceso y quién lo resolvió salen de unir dos veces
//     la tabla usuario (con alias distintos: up y ur).
// CONCAT junta nombre y apellido en un solo texto: "Carla Medina".
$sqlBase = "SELECT r.nro_ticket, r.calle_id, c.nombre AS calle, r.altura,
                   r.foco_id, f.altura_desde, f.altura_hasta,
                   r.fecha, r.estado, r.tipo_trabajo, r.detalle_trabajo, r.fecha_resolucion,
                   (SELECT COUNT(*) FROM vecino v WHERE v.nro_ticket = r.nro_ticket) AS vecinos,
                   (SELECT CONCAT(u.nombre, ' ', u.apellido)
                      FROM vecino v LEFT JOIN usuario u ON u.id = v.usuario_id
                     WHERE v.nro_ticket = r.nro_ticket
                     ORDER BY v.fecha, v.id
                     LIMIT 1) AS cargado_por,
                   (SELECT CONCAT(u.nombre, ' ', u.apellido)
                      FROM correccion co JOIN usuario u ON u.id = co.usuario_id
                     WHERE co.nro_ticket = r.nro_ticket
                     ORDER BY co.fecha DESC, co.id DESC
                     LIMIT 1) AS corregido_por,
                   CONCAT(up.nombre, ' ', up.apellido) AS en_proceso_por,
                   CONCAT(ur.nombre, ' ', ur.apellido) AS resuelto_por
            FROM reclamo r
            JOIN calle c        ON c.id  = r.calle_id
            LEFT JOIN foco f     ON f.id  = r.foco_id
            LEFT JOIN usuario up ON up.id = r.usuario_en_proceso_id
            LEFT JOIN usuario ur ON ur.id = r.usuario_resuelto_id";

if ($modo === 'ticket') {

    // --- Búsqueda por n° de ticket ---
    if (filter_var($nroTicket, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $errores[] = 'El n° de ticket tiene que ser un número mayor a 0.';
    } else {
        $consulta = $pdo->prepare($sqlBase . ' WHERE r.nro_ticket = ?');
        $consulta->execute([$nroTicket]);
        $tickets = $consulta->fetchAll();

        // Vecinos de ese ticket, con el empleado que cargó a cada uno
        $consulta = $pdo->prepare("SELECT v.nombre, v.apellido, v.telefono, v.fecha,
                                          CONCAT(u.nombre, ' ', u.apellido) AS cargado_por
                                   FROM vecino v
                                   LEFT JOIN usuario u ON u.id = v.usuario_id
                                   WHERE v.nro_ticket = ?
                                   ORDER BY v.fecha, v.id");
        $consulta->execute([$nroTicket]);
        $vecinos = $consulta->fetchAll();
    }

} elseif ($modo === 'foco') {

    // --- Búsqueda por n° de foco ---
    if (filter_var($nroFoco, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $errores[] = 'El n° de foco tiene que ser un número mayor a 0.';
    } else {
        $consulta = $pdo->prepare('SELECT f.id, f.altura_desde, f.altura_hasta, c.nombre AS calle
                                   FROM foco f JOIN calle c ON c.id = f.calle_id
                                   WHERE f.id = ?');
        $consulta->execute([$nroFoco]);
        $foco = $consulta->fetch() ?: null;

        if ($foco) {
            $consulta = $pdo->prepare($sqlBase . ' WHERE r.foco_id = ?
                                                   ORDER BY r.fecha DESC, r.nro_ticket DESC');
            $consulta->execute([$foco['id']]);
            $tickets = $consulta->fetchAll();
        }
    }

} elseif ($modo === 'direccion') {

    // --- Búsqueda por dirección ---
    $errores = validarDireccion($calleId, $altura, $nombresCalle);

    if (empty($errores)) {
        // Buscamos el foco de esa dirección y traemos todos los tickets de ese foco.
        // También los de esa dirección exacta, por si hay tickets viejos sin foco.
        $foco = buscarFoco($pdo, $calleId, $altura);
        if ($foco) {
            $foco['calle'] = $nombresCalle[$calleId];
        }

        $consulta = $pdo->prepare($sqlBase . ' WHERE r.foco_id = ? OR (r.calle_id = ? AND r.altura = ?)
                                               ORDER BY r.fecha DESC, r.nro_ticket DESC');
        $consulta->execute([$foco['id'] ?? 0, $calleId, $altura]);
        $tickets = $consulta->fetchAll();
    }
}

$titulo = 'Consultar estado';
require 'includes/header.php';
?>

<h1>Consultar estado de un reclamo</h1>

<div class="busquedas">
    <!-- Búsqueda por n° de ticket -->
    <form method="get" action="consultar.php" class="tarjeta">
        <h2>Por n° de ticket</h2>
        <div class="campo">
            <label for="nro_ticket">N° de ticket</label>
            <input type="number" name="nro_ticket" id="nro_ticket" min="1" required
                   value="<?= $modo === 'ticket' ? htmlspecialchars($nroTicket) : '' ?>">
        </div>
        <div class="acciones">
            <button type="submit" class="boton">Buscar ticket</button>
        </div>
    </form>

    <!-- Búsqueda por n° de foco -->
    <form method="get" action="consultar.php" class="tarjeta">
        <h2>Por n° de foco</h2>
        <div class="campo">
            <label for="nro_foco">N° de foco</label>
            <input type="number" name="nro_foco" id="nro_foco" min="1" required
                   value="<?= $modo === 'foco' ? htmlspecialchars($nroFoco) : '' ?>">
        </div>
        <div class="acciones">
            <button type="submit" class="boton">Buscar foco</button>
        </div>
    </form>

    <!-- Búsqueda por dirección -->
    <form method="get" action="consultar.php" class="tarjeta busqueda-direccion">
        <h2>Por dirección</h2>
        <div class="fila">
            <div class="campo">
                <label for="calle_id">Calle</label>
                <select name="calle_id" id="calle_id" required>
                    <option value="">-- Elegí una calle --</option>
                    <?php foreach ($calles as $calle): ?>
                        <option value="<?= $calle['id'] ?>" <?= $modo === 'direccion' && $calleId == $calle['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($calle['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="altura">Altura</label>
                <input type="number" name="altura" id="altura" min="1" max="99999" required
                       value="<?= $modo === 'direccion' ? htmlspecialchars($altura) : '' ?>">
            </div>
        </div>
        <div class="acciones">
            <button type="submit" class="boton">Buscar dirección</button>
        </div>
    </form>
</div>

<?php if (!empty($errores)): ?>
    <div class="mensaje mensaje-error">
        <strong>Revisá los datos:</strong>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

<?php elseif ($modo !== null && empty($tickets)): ?>
    <div class="mensaje mensaje-aviso">
        <?php if ($modo === 'ticket'): ?>
            No existe el ticket <strong>#<?= (int) $nroTicket ?></strong>. Revisá el número.
        <?php elseif ($modo === 'foco' && !$foco): ?>
            No existe el foco <strong>#<?= (int) $nroFoco ?></strong>. Revisá el número.
        <?php elseif ($modo === 'foco'): ?>
            El <strong><?= textoFoco($foco['id'], $foco['altura_desde'], $foco['altura_hasta']) ?></strong>
            de <?= htmlspecialchars($foco['calle']) ?> no tiene reclamos registrados.
        <?php elseif (!$foco): ?>
            <?= htmlspecialchars(MENSAJE_SIN_FOCO) ?>
            Tampoco hay reclamos registrados en
            <strong><?= htmlspecialchars($nombresCalle[$calleId]) ?> <?= (int) $altura ?></strong>.
        <?php else: ?>
            No hay reclamos registrados en
            <strong><?= htmlspecialchars($nombresCalle[$calleId]) ?> <?= (int) $altura ?></strong>
            (<?= textoFoco($foco['id'], $foco['altura_desde'], $foco['altura_hasta']) ?>).
            <a href="nuevo_reclamo.php">Cargar un reclamo nuevo</a>
        <?php endif; ?>
    </div>

<?php elseif ($modo !== null): ?>
    <section class="tarjeta">
        <?php if ($modo === 'ticket'): ?>
            <h2>
                Ticket #<?= $tickets[0]['nro_ticket'] ?>
                &middot; <?= htmlspecialchars($tickets[0]['calle']) ?> <?= $tickets[0]['altura'] ?>
                &middot; <?= textoFoco($tickets[0]['foco_id'], $tickets[0]['altura_desde'], $tickets[0]['altura_hasta']) ?>
            </h2>
        <?php elseif ($modo === 'foco'): ?>
            <h2>
                <?= textoFoco($foco['id'], $foco['altura_desde'], $foco['altura_hasta']) ?>
                de <?= htmlspecialchars($foco['calle']) ?>
                &middot; <?= count($tickets) ?> ticket(s)
            </h2>
        <?php else: ?>
            <h2>
                <?= htmlspecialchars($nombresCalle[$calleId]) ?> <?= (int) $altura ?>
                &middot; <?= $foco ? textoFoco($foco['id'], $foco['altura_desde'], $foco['altura_hasta']) : 'Sin foco cargado' ?>
                &middot; <?= count($tickets) ?> ticket(s)
            </h2>
            <?php if ($foco): ?>
                <p class="texto-suave">Se muestran todos los tickets de este foco, aunque se hayan cargado con otra altura del mismo tramo.</p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>N° de ticket</th>
                        <th>Dirección y foco</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Vecinos que reclamaron</th>
                        <th>Trabajo realizado</th>
                        <th>Seguimiento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><strong>#<?= $ticket['nro_ticket'] ?></strong></td>
                            <td>
                                <!-- Dirección que dio el vecino y el foco que le corresponde -->
                                <?= htmlspecialchars($ticket['calle']) ?> <?= $ticket['altura'] ?>
                                <span class="detalle-trabajo"><?= textoFoco($ticket['foco_id'], $ticket['altura_desde'], $ticket['altura_hasta']) ?></span>
                            </td>
                            <td><?= formatoFecha($ticket['fecha']) ?></td>
                            <td><span class="<?= claseEstado($ticket['estado']) ?>"><?= $ticket['estado'] ?></span></td>
                            <td><?= $ticket['vecinos'] ?></td>
                            <td>
                                <?php if ($ticket['estado'] === 'Resuelto'): ?>
                                    <!-- Solo los tickets resueltos tienen trabajo realizado -->
                                    <?= htmlspecialchars(textoTrabajo($ticket['tipo_trabajo'], $ticket['detalle_trabajo'])) ?>
                                    <?php if ($ticket['fecha_resolucion']): ?>
                                        <span class="detalle-trabajo">Resuelto el <?= formatoFecha($ticket['fecha_resolucion']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    &mdash;
                                <?php endif; ?>
                            </td>
                            <td class="seguimiento">
                                <!-- Trazabilidad: cada paso aparece solo si el ticket ya pasó por ahí -->
                                <span>Cargado por <?= htmlspecialchars(textoUsuario($ticket['cargado_por'])) ?></span>
                                <?php if ($ticket['estado'] !== 'Pendiente'): ?>
                                    <span>En proceso por <?= htmlspecialchars(textoUsuario($ticket['en_proceso_por'])) ?></span>
                                <?php endif; ?>
                                <?php if ($ticket['estado'] === 'Resuelto'): ?>
                                    <span>Resuelto por <?= htmlspecialchars(textoUsuario($ticket['resuelto_por'])) ?></span>
                                <?php endif; ?>
                                <?php if ($ticket['corregido_por'] !== null): ?>
                                    <!-- El ticket tuvo correcciones: mostramos quién hizo la última -->
                                    <span class="texto-suave">Corregido por <?= htmlspecialchars($ticket['corregido_por']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($modo === 'ticket'): ?>
            <!-- Detalle: cada vecino que reclamó y qué empleado lo cargó -->
            <h3>Vecinos que reclamaron</h3>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>Vecino</th>
                            <th>Teléfono</th>
                            <th>Fecha del reclamo</th>
                            <th>Cargado por</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vecinos as $vecino): ?>
                            <tr>
                                <td><?= htmlspecialchars($vecino['nombre'] . ' ' . $vecino['apellido']) ?></td>
                                <td><?= htmlspecialchars($vecino['telefono']) ?></td>
                                <td><?= formatoFecha($vecino['fecha']) ?></td>
                                <td><?= htmlspecialchars(textoUsuario($vecino['cargado_por'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Atajo: ver el historial completo de ese foco (o de la dirección, si no tiene foco) -->
            <p>
                <?php if ($tickets[0]['foco_id'] !== null): ?>
                    <a href="consultar.php?nro_foco=<?= $tickets[0]['foco_id'] ?>">
                        Ver todos los tickets del foco #<?= $tickets[0]['foco_id'] ?>
                    </a>
                <?php else: ?>
                    <a href="consultar.php?calle_id=<?= $tickets[0]['calle_id'] ?>&amp;altura=<?= $tickets[0]['altura'] ?>">
                        Ver todos los tickets de esta dirección
                    </a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
