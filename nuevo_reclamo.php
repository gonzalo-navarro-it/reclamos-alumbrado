<?php
// =====================================================================
// nuevo_reclamo.php  (Pantalla 1 - Oficina)
// Carga el reclamo de un vecino y aplica la detección de duplicados POR FOCO:
//   - Con la calle y la altura busca el foco cuyo tramo contiene esa altura.
//     Si no hay foco cargado para esa dirección, no deja cargar el reclamo.
//   - Si ese foco ya tiene un ticket abierto (Pendiente o En proceso),
//     pregunta si se suma el vecino a ese ticket (aunque la altura no sea
//     exactamente la misma: Mitre 455 y Mitre 470 pueden ser el mismo foco).
//   - Si no hay ticket abierto (no hay ninguno, o el último está Resuelto),
//     crea un ticket nuevo en estado Pendiente.
//   - Mientras busca y guarda, bloquea el foco: dos cargas simultáneas del
//     mismo foco no pueden abrir dos tickets.
// =====================================================================

require_once 'includes/sesion.php';      // incluye también la conexión ($pdo)
require_once 'includes/funciones.php';
requerirPermiso('nuevo_reclamo.php');    // solo oficina y administrador

// Trazabilidad: el usuario que inició sesión queda registrado como quien cargó el reclamo.
// Sale de la sesión, no del formulario, así nadie puede cargar a nombre de otro.
$idUsuario = usuarioActual()['id'];

// Lista de calles para el menú desplegable, ordenada alfabéticamente
$calles = $pdo->query('SELECT id, nombre FROM calle ORDER BY nombre')->fetchAll();

// Arreglo id => nombre, para mostrar el nombre de una calle a partir de su id
$nombresCalle = array_column($calles, 'nombre', 'id');

// Datos del formulario (vacíos al entrar por primera vez)
$datos = [
    'calle_id' => '',
    'altura'   => '',
    'nombre'   => '',
    'apellido' => '',
    'telefono' => '',
];
$errores       = [];
$foco          = null;   // foco que corresponde a la dirección cargada
$ticketAbierto = null;   // si se encuentra un ticket abierto en ese foco, se guarda acá

// ---------------------------------------------------------------------
// Se envió el formulario
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Tomamos cada dato y le sacamos los espacios de los costados
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = textoRecibido($_POST, $campo);
    }

    // Qué botón se apretó:
    //   'guardar' -> primer envío del formulario
    //   'sumar'   -> el empleado aceptó sumar el vecino al ticket existente
    //   'editar'  -> el empleado no aceptó y vuelve al formulario
    $accion = $_POST['accion'] ?? 'guardar';

    // --- Validaciones (las funciones están en includes/funciones.php) ---
    $errores = array_merge(
        validarDireccion($datos['calle_id'], $datos['altura'], $nombresCalle),
        validarVecino($datos['nombre'], $datos['apellido'], $datos['telefono'])
    );

    // --- Buscamos el foco de esa dirección ---
    if (empty($errores) && $accion !== 'editar') {
        $foco = buscarFoco($pdo, $datos['calle_id'], $datos['altura']);
        if ($foco === null) {
            $errores[] = MENSAJE_SIN_FOCO;
        }
    }

    if (empty($errores) && $accion !== 'editar') {

        // Todo lo que sigue (buscar el ticket abierto y guardar) va en una
        // transacción, con la fila del foco bloqueada (FOR UPDATE).
        // Si dos empleados cargan un reclamo del mismo foco en el mismo segundo,
        // el segundo espera a que termine el primero: así ve el ticket que el
        // primero acaba de crear y no se abren dos tickets para el mismo foco.
        $pdo->beginTransaction();
        $consulta = $pdo->prepare('SELECT id FROM foco WHERE id = ? FOR UPDATE');
        $consulta->execute([$foco['id']]);

        // --- Detección de duplicados por foco ---
        // Buscamos un ticket abierto del mismo foco (no de la misma altura exacta).
        // Los Resueltos no cuentan: si el foco se rompió de nuevo, va un ticket nuevo.
        $sql ="SELECT r.nro_ticket, r.estado, r.fecha, c.nombre AS calle, r.altura,
                       (SELECT COUNT(*) FROM vecino v WHERE v.nro_ticket = r.nro_ticket) AS vecinos
                FROM reclamo r
                JOIN calle c ON c.id = r.calle_id
                WHERE r.foco_id = ?
                  AND r.estado IN ('Pendiente', 'En proceso')
                ORDER BY r.fecha DESC
                LIMIT 1";
        $consulta = $pdo->prepare($sql);
        $consulta->execute([$foco['id']]);
        $ticketAbierto = $consulta->fetch() ?: null;

        if ($ticketAbierto === null) {
            // CASO A: no hay ticket abierto -> creamos ticket nuevo + vecino.
            // El ticket guarda la dirección que dio el vecino y el foco que le corresponde.
            // Como estamos dentro de la transacción: o se guardan las dos cosas, o ninguna.
            $consulta = $pdo->prepare('INSERT INTO reclamo (calle_id, altura, foco_id) VALUES (?, ?, ?)');
            $consulta->execute([$datos['calle_id'], $datos['altura'], $foco['id']]);
            $nroTicket = $pdo->lastInsertId();   // número del ticket recién creado

            $consulta = $pdo->prepare('INSERT INTO vecino (nombre, apellido, telefono, nro_ticket, usuario_id) VALUES (?, ?, ?, ?, ?)');
            $consulta->execute([$datos['nombre'], $datos['apellido'], $datos['telefono'], $nroTicket, $idUsuario]);

            $pdo->commit();

            // Redirigimos para mostrar el resultado (así F5 no vuelve a cargar el reclamo)
            header("Location: nuevo_reclamo.php?ticket=$nroTicket&tipo=nuevo");
            exit;

        } elseif ($accion === 'sumar' && (int) ($_POST['nro_ticket'] ?? 0) === (int) $ticketAbierto['nro_ticket']) {
            // CASO B: el empleado aceptó sumar el vecino al ticket abierto.
            // Comparamos con el ticket que buscamos recién (no confiamos solo en el dato
            // del formulario): así nos aseguramos de que el ticket sigue abierto.
            $consulta = $pdo->prepare('INSERT INTO vecino (nombre, apellido, telefono, nro_ticket, usuario_id) VALUES (?, ?, ?, ?, ?)');
            $consulta->execute([$datos['nombre'], $datos['apellido'], $datos['telefono'], $ticketAbierto['nro_ticket'], $idUsuario]);

            $pdo->commit();

            header('Location: nuevo_reclamo.php?ticket=' . $ticketAbierto['nro_ticket'] . '&tipo=sumado');
            exit;
        }

        // CASO C: hay ticket abierto y todavía no se confirmó -> se muestra la pregunta (más abajo).
        // No se guardó nada: cerramos la transacción y liberamos el foco.
        $pdo->rollBack();
    }
}

// ---------------------------------------------------------------------
// Después de guardar: buscamos el ticket para mostrar el mensaje de éxito
// ---------------------------------------------------------------------
$resultado = null;
if (textoRecibido($_GET, 'ticket') !== '') {
    $sql = "SELECT r.nro_ticket, c.nombre AS calle, r.altura, r.estado,
                   r.foco_id, f.altura_desde, f.altura_hasta,
                   (SELECT COUNT(*) FROM vecino v WHERE v.nro_ticket = r.nro_ticket) AS vecinos
            FROM reclamo r
            JOIN calle c      ON c.id = r.calle_id
            LEFT JOIN foco f  ON f.id = r.foco_id
            WHERE r.nro_ticket = ?";
    $consulta = $pdo->prepare($sql);
    $consulta->execute([textoRecibido($_GET, 'ticket')]);
    $resultado = $consulta->fetch() ?: null;
}

$titulo = 'Nuevo reclamo';
require 'includes/header.php';
?>

<h1>Nuevo reclamo</h1>

<?php if ($resultado): ?>
    <!-- Mensaje de éxito con el número de ticket asignado -->
    <div class="mensaje mensaje-exito">
        <strong>
            <?= ($_GET['tipo'] ?? '') === 'sumado' ? 'Vecino sumado al ticket existente.' : 'Reclamo registrado. Se creó un ticket nuevo.' ?>
        </strong><br>
        Número de ticket: <strong class="numero-ticket">#<?= $resultado['nro_ticket'] ?></strong><br>
        Dirección: <?= htmlspecialchars($resultado['calle']) ?> <?= $resultado['altura'] ?><br>
        <?= textoFoco($resultado['foco_id'], $resultado['altura_desde'], $resultado['altura_hasta']) ?><br>
        Estado: <span class="<?= claseEstado($resultado['estado']) ?>"><?= $resultado['estado'] ?></span>
        &middot; Vecinos que reclamaron: <?= $resultado['vecinos'] ?>
    </div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <!-- Errores de validación -->
    <div class="mensaje mensaje-error">
        <strong>Revisá los datos:</strong>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($ticketAbierto): ?>
    <!-- Pregunta por duplicado: ya hay un ticket abierto en ese foco -->
    <div class="mensaje mensaje-aviso">
        <h2>Ya existe el ticket #<?= $ticketAbierto['nro_ticket'] ?> (<?= $ticketAbierto['estado'] ?>). ¿Sumar este vecino al reclamo?</h2>
        <p>
            Es el mismo foco: <strong><?= textoFoco($foco['id'], $foco['altura_desde'], $foco['altura_hasta']) ?></strong>
            de <?= htmlspecialchars($nombresCalle[$datos['calle_id']]) ?><br>
            Dirección del ticket: <strong><?= htmlspecialchars($ticketAbierto['calle']) ?> <?= $ticketAbierto['altura'] ?></strong>
            &middot; Dirección que da este vecino: <strong><?= htmlspecialchars($nombresCalle[$datos['calle_id']]) ?> <?= (int) $datos['altura'] ?></strong><br>
            Creado el <?= formatoFecha($ticketAbierto['fecha']) ?>
            &middot; Ya reclamaron <?= $ticketAbierto['vecinos'] ?> vecino(s)<br>
            Vecino a sumar: <strong><?= htmlspecialchars($datos['nombre'] . ' ' . $datos['apellido']) ?></strong>
            (<?= htmlspecialchars($datos['telefono']) ?>)
        </p>

        <form method="post" action="nuevo_reclamo.php">
            <!-- Reenviamos los datos ya cargados como campos ocultos -->
            <?php foreach ($datos as $campo => $valor): ?>
                <input type="hidden" name="<?= $campo ?>" value="<?= htmlspecialchars($valor) ?>">
            <?php endforeach; ?>
            <input type="hidden" name="nro_ticket" value="<?= $ticketAbierto['nro_ticket'] ?>">

            <div class="acciones">
                <button type="submit" name="accion" value="sumar" class="boton">
                    Sí, sumar al ticket #<?= $ticketAbierto['nro_ticket'] ?>
                </button>
                <button type="submit" name="accion" value="editar" class="boton boton-secundario">
                    No, volver al formulario
                </button>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- Formulario de carga -->
    <form method="post" action="nuevo_reclamo.php" class="tarjeta">
        <h2>Dirección del foco</h2>
        <p class="texto-suave">El sistema busca el n° de foco a partir de la calle y la altura.</p>
        <div class="fila">
            <div class="campo">
                <label for="calle_id">Calle</label>
                <select name="calle_id" id="calle_id" required>
                    <option value="">-- Elegí una calle --</option>
                    <?php foreach ($calles as $calle): ?>
                        <option value="<?= $calle['id'] ?>" <?= $datos['calle_id'] == $calle['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($calle['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="altura">Altura</label>
                <input type="number" name="altura" id="altura" min="1" max="99999" required
                       value="<?= htmlspecialchars($datos['altura']) ?>">
            </div>
        </div>

        <h2>Datos del vecino</h2>
        <div class="fila">
            <div class="campo">
                <label for="nombre">Nombre</label>
                <input type="text" name="nombre" id="nombre" maxlength="50" required
                       value="<?= htmlspecialchars($datos['nombre']) ?>">
            </div>
            <div class="campo">
                <label for="apellido">Apellido</label>
                <input type="text" name="apellido" id="apellido" maxlength="50" required
                       value="<?= htmlspecialchars($datos['apellido']) ?>">
            </div>
        </div>
        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" name="telefono" id="telefono" maxlength="20" required
                   value="<?= htmlspecialchars($datos['telefono']) ?>">
        </div>

        <div class="acciones">
            <button type="submit" name="accion" value="guardar" class="boton">Guardar reclamo</button>
        </div>
    </form>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
