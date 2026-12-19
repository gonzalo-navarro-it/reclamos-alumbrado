<?php
// =====================================================================
// admin_usuarios.php  (Panel de administración - solo administrador)
// Usuarios del sistema: listar, crear, cambiar contraseña y dar de baja.
// La baja es LÓGICA: se pone activo = 0, nunca se borra la fila,
// porque el usuario tiene historial (reclamos cargados, tickets resueltos).
// =====================================================================

require_once 'includes/sesion.php';
require_once 'includes/funciones.php';
requerirPermiso('admin_usuarios.php');   // solo administrador

// Roles posibles: valor en la base => texto para mostrar
const ROLES = [
    'oficina'       => 'Oficina',
    'mantenimiento' => 'Mantenimiento',
    'administrador' => 'Administrador',
];

$idPropio = usuarioActual()['id'];   // el administrador que está usando la pantalla
$errores  = [];

// Datos del formulario "Nuevo usuario" (vacíos al entrar)
$nuevo = ['nombre' => '', 'apellido' => '', 'usuario' => '', 'rol' => ''];

// Si se está cambiando la contraseña de alguien, acá va su id
$idClave = (int) ($_GET['clave'] ?? 0);

// Valida una contraseña nueva y su repetición; agrega los errores a $errores
function validarClave($clave, $repetir, &$errores)
{
    if (mb_strlen($clave) < 8) {
        $errores[] = 'La contraseña tiene que tener al menos 8 caracteres.';
    } elseif ($clave !== $repetir) {
        $errores[] = 'Las dos contraseñas no coinciden.';
    }
}

// ---------------------------------------------------------------------
// Se envió alguno de los formularios
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if ($accion === 'crear') {
        // --- Crear usuario ---
        foreach ($nuevo as $campo => $valor) {
            $nuevo[$campo] = textoRecibido($_POST, $campo);
        }
        $clave = textoRecibido($_POST, 'clave', false);
        $nuevo['usuario'] = strtolower($nuevo['usuario']);   // los usuarios se guardan en minúsculas

        if ($nuevo['nombre'] === '' || mb_strlen($nuevo['nombre']) > 50) {
            $errores[] = 'Ingresá el nombre (hasta 50 caracteres).';
        }
        if ($nuevo['apellido'] === '' || mb_strlen($nuevo['apellido']) > 50) {
            $errores[] = 'Ingresá el apellido (hasta 50 caracteres).';
        }
        if (!preg_match('/^[a-z0-9._]{3,30}$/', $nuevo['usuario'])) {
            $errores[] = 'El usuario tiene que tener entre 3 y 30 caracteres: letras sin tilde, números, punto o guion bajo.';
        }
        if (!isset(ROLES[$nuevo['rol']])) {
            $errores[] = 'Elegí un rol.';
        }
        validarClave($clave, textoRecibido($_POST, 'repetir', false), $errores);

        // Sin duplicados: el usuario no puede existir (la columna también es UNIQUE en la base)
        if (empty($errores)) {
            $consulta = $pdo->prepare('SELECT COUNT(*) FROM usuario WHERE usuario = ?');
            $consulta->execute([$nuevo['usuario']]);
            if ($consulta->fetchColumn() > 0) {
                $errores[] = 'Ya existe el usuario "' . $nuevo['usuario'] . '". Elegí otro.';
            }
        }

        if (empty($errores)) {
            // La contraseña se guarda cifrada con password_hash, nunca en texto plano
            $consulta = $pdo->prepare('INSERT INTO usuario (nombre, apellido, usuario, clave, rol) VALUES (?, ?, ?, ?, ?)');
            $consulta->execute([$nuevo['nombre'], $nuevo['apellido'], $nuevo['usuario'],
                                password_hash($clave, PASSWORD_DEFAULT), $nuevo['rol']]);

            header('Location: admin_usuarios.php?ok=creado&id=' . $pdo->lastInsertId());
            exit;
        }

    } elseif ($accion === 'clave') {
        // --- Cambiar contraseña ---
        $clave = textoRecibido($_POST, 'clave', false);
        validarClave($clave, textoRecibido($_POST, 'repetir', false), $errores);

        if (empty($errores)) {
            $consulta = $pdo->prepare('UPDATE usuario SET clave = ? WHERE id = ?');
            $consulta->execute([password_hash($clave, PASSWORD_DEFAULT), $id]);

            header("Location: admin_usuarios.php?ok=clave&id=$id");
            exit;
        }
        $idClave = $id;   // si hubo errores, volvemos a mostrar el mismo formulario

    } elseif ($accion === 'baja' || $accion === 'alta') {
        // --- Dar de baja / reactivar (baja lógica: solo cambia "activo") ---
        if ($accion === 'baja' && $id === $idPropio) {
            // Si el administrador se da de baja a sí mismo, quedaría afuera del sistema
            header('Location: admin_usuarios.php?error=propio');
            exit;
        }

        $consulta = $pdo->prepare('UPDATE usuario SET activo = ? WHERE id = ?');
        $consulta->execute([$accion === 'alta' ? 1 : 0, $id]);

        header("Location: admin_usuarios.php?ok=$accion&id=$id");
        exit;
    }
}

// ---------------------------------------------------------------------
// Lista de usuarios: primero los activos, después por apellido
// ---------------------------------------------------------------------
$usuarios = $pdo->query('SELECT id, nombre, apellido, usuario, rol, activo
                         FROM usuario
                         ORDER BY activo DESC, apellido, nombre')->fetchAll();

// Arreglo id => usuario, para encontrar rápido a uno por su id
$usuariosPorId = array_column($usuarios, null, 'id');

// Mensaje de éxito después de una acción
$mensajesOk = [
    'creado' => 'Se creó el usuario',
    'clave'  => 'Se cambió la contraseña de',
    'baja'   => 'Se dio de baja a',
    'alta'   => 'Se reactivó a',
];
$ok        = textoRecibido($_GET, 'ok');
$usuarioOk = $usuariosPorId[(int) ($_GET['id'] ?? 0)] ?? null;

$titulo = 'Usuarios';
require 'includes/header.php';
?>

<p class="miga"><a href="admin.php">Administración</a> &rsaquo; Usuarios</p>
<h1>Usuarios</h1>

<?php if (isset($mensajesOk[$ok]) && $usuarioOk): ?>
    <div class="mensaje mensaje-exito">
        <?= $mensajesOk[$ok] ?>
        <strong><?= htmlspecialchars($usuarioOk['nombre'] . ' ' . $usuarioOk['apellido']) ?></strong>
        (<?= htmlspecialchars($usuarioOk['usuario']) ?>).
    </div>
<?php elseif (($_GET['error'] ?? '') === 'propio'): ?>
    <div class="mensaje mensaje-error">No podés darte de baja a vos mismo: quedarías sin acceso al sistema.</div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <div class="mensaje mensaje-error">
        <strong>Revisá los datos:</strong>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (isset($usuariosPorId[$idClave])): ?>
    <!-- Formulario para cambiar la contraseña de un usuario -->
    <?php $u = $usuariosPorId[$idClave]; ?>
    <form method="post" action="admin_usuarios.php" class="tarjeta" id="clave">
        <h2>Cambiar contraseña de <?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?> (<?= htmlspecialchars($u['usuario']) ?>)</h2>
        <input type="hidden" name="accion" value="clave">
        <input type="hidden" name="id" value="<?= $u['id'] ?>">
        <div class="fila">
            <div class="campo">
                <label for="clave_nueva">Contraseña nueva (mínimo 8 caracteres)</label>
                <input type="password" name="clave" id="clave_nueva" minlength="8" required autocomplete="new-password">
            </div>
            <div class="campo">
                <label for="clave_repetir">Repetir contraseña</label>
                <input type="password" name="repetir" id="clave_repetir" minlength="8" required autocomplete="new-password">
            </div>
        </div>
        <div class="acciones">
            <button type="submit" class="boton">Guardar contraseña</button>
            <a href="admin_usuarios.php" class="boton boton-secundario">Cancelar</a>
        </div>
    </form>
<?php endif; ?>

<!-- Lista de usuarios -->
<section class="tarjeta">
    <h2><?= count($usuarios) ?> usuario(s)</h2>
    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr class="<?= $u['activo'] ? '' : 'fila-inactiva' ?>">
                        <td>
                            <?= htmlspecialchars($u['apellido'] . ', ' . $u['nombre']) ?>
                            <?= $u['id'] === $idPropio ? '<em>(vos)</em>' : '' ?>
                        </td>
                        <td><?= htmlspecialchars($u['usuario']) ?></td>
                        <td><?= ROLES[$u['rol']] ?></td>
                        <td>
                            <span class="estado <?= $u['activo'] ? 'estado-activo' : 'estado-inactivo' ?>">
                                <?= $u['activo'] ? 'Activo' : 'Dado de baja' ?>
                            </span>
                        </td>
                        <td class="acciones-fila">
                            <a href="admin_usuarios.php?clave=<?= $u['id'] ?>#clave" class="boton boton-chico boton-secundario">Cambiar contraseña</a>

                            <?php if ($u['activo'] && $u['id'] !== $idPropio): ?>
                                <form method="post" action="admin_usuarios.php">
                                    <input type="hidden" name="accion" value="baja">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="boton boton-chico boton-peligro">Dar de baja</button>
                                </form>
                            <?php elseif (!$u['activo']): ?>
                                <form method="post" action="admin_usuarios.php">
                                    <input type="hidden" name="accion" value="alta">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="boton boton-chico">Reactivar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Formulario para crear un usuario -->
<form method="post" action="admin_usuarios.php" class="tarjeta">
    <h2>Nuevo usuario</h2>
    <input type="hidden" name="accion" value="crear">
    <div class="fila">
        <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" name="nombre" id="nombre" maxlength="50" required value="<?= htmlspecialchars($nuevo['nombre']) ?>">
        </div>
        <div class="campo">
            <label for="apellido">Apellido</label>
            <input type="text" name="apellido" id="apellido" maxlength="50" required value="<?= htmlspecialchars($nuevo['apellido']) ?>">
        </div>
    </div>
    <div class="fila">
        <div class="campo">
            <label for="usuario">Usuario (para iniciar sesión)</label>
            <input type="text" name="usuario" id="usuario" maxlength="30" required autocomplete="off"
                   value="<?= htmlspecialchars($nuevo['usuario']) ?>">
        </div>
        <div class="campo">
            <label for="rol">Rol</label>
            <select name="rol" id="rol" required>
                <option value="">-- Elegí un rol --</option>
                <?php foreach (ROLES as $valor => $texto): ?>
                    <option value="<?= $valor ?>" <?= $nuevo['rol'] === $valor ? 'selected' : '' ?>><?= $texto ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="fila">
        <div class="campo">
            <label for="clave">Contraseña (mínimo 8 caracteres)</label>
            <input type="password" name="clave" id="clave" minlength="8" required autocomplete="new-password">
        </div>
        <div class="campo">
            <label for="repetir">Repetir contraseña</label>
            <input type="password" name="repetir" id="repetir" minlength="8" required autocomplete="new-password">
        </div>
    </div>
    <div class="acciones">
        <button type="submit" class="boton">Crear usuario</button>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
