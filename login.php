<?php
// =====================================================================
// login.php
// Pantalla para iniciar sesión con usuario y contraseña.
// Es la única pantalla que se puede ver sin haber iniciado sesión.
// =====================================================================

require_once 'includes/sesion.php';
require_once 'includes/funciones.php';

// Si ya hay una sesión iniciada, no tiene sentido mostrar el login
if (usuarioActual() !== null) {
    header('Location: ' . paginaInicio(usuarioActual()['rol']));
    exit;
}

$usuarioIngresado = '';
$error            = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && textoRecibido($_POST, 'accion') === 'demo') {
    // --- Modo demostración: entrar con un botón como el usuario de prueba de un rol ---
    $rol = textoRecibido($_POST, 'rol');

    // Se controla acá también (no alcanza con esconder los botones):
    // si el modo demo está apagado, nadie puede entrar así aunque arme el pedido a mano.
    if (!MODO_DEMO || !isset(USUARIOS_DEMO[$rol])) {
        $error = 'El modo demostración no está disponible. Entrá con tu usuario y contraseña.';
    } else {
        // Se pide también el rol: el botón "Oficina" solo puede entrar como alguien de oficina.
        // El usuario sigue teniendo los permisos de su rol, igual que si entrara con contraseña.
        $consulta = $pdo->prepare('SELECT id, nombre, apellido, rol, activo FROM usuario WHERE usuario = ? AND rol = ?');
        $consulta->execute([USUARIOS_DEMO[$rol], $rol]);
        $fila = $consulta->fetch();

        if ($fila && $fila['activo']) {
            iniciarSesion($fila);
            header('Location: ' . paginaInicio($fila['rol']));
            exit;
        }
        $error = 'El usuario de prueba de ese rol no existe o fue dado de baja. Entrá con usuario y contraseña.';
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioIngresado = textoRecibido($_POST, 'usuario');
    $clave            = textoRecibido($_POST, 'clave', false);   // la contraseña va tal cual, sin recortar

    // Buscamos al usuario por su nombre de usuario
    $consulta = $pdo->prepare('SELECT id, nombre, apellido, clave, rol, activo FROM usuario WHERE usuario = ?');
    $consulta->execute([$usuarioIngresado]);
    $fila = $consulta->fetch();

    // password_verify compara la contraseña escrita con el hash guardado.
    // Nunca se compara texto plano: la base no guarda la contraseña real.
    if ($fila && password_verify($clave, $fila['clave'])) {

        if (!$fila['activo']) {
            $error = 'Tu usuario está desactivado. Consultá con el administrador.';
        } else {
            // Contraseña correcta: guardamos los datos del usuario en la sesión
            iniciarSesion($fila);

            header('Location: ' . paginaInicio($fila['rol']));
            exit;
        }

    } else {
        // Mismo mensaje si falla el usuario o la contraseña:
        // así no se revela qué usuarios existen
        $error = 'Usuario o contraseña incorrectos.';
    }
}

$titulo = 'Iniciar sesión';
require 'includes/header.php';
?>

<div class="login">
    <div class="login-tarjeta">
        <!-- Marca del sistema -->
        <div class="login-marca">
            <span class="login-icono"><?= icono('foco') ?></span>
            <h1>Reclamos de alumbrado</h1>
            <p>Oficina municipal de reclamos</p>
        </div>

        <?php if (isset($_GET['salio'])): ?>
            <div class="mensaje mensaje-exito">Cerraste sesión correctamente.</div>
        <?php elseif (isset($_GET['desactivado'])): ?>
            <div class="mensaje mensaje-error">Tu usuario fue desactivado. Consultá con el administrador.</div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="mensaje mensaje-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <div class="campo">
                <label for="usuario">Usuario</label>
                <input type="text" name="usuario" id="usuario" required autofocus autocomplete="username"
                       value="<?= htmlspecialchars($usuarioIngresado) ?>">
            </div>
            <div class="campo">
                <label for="clave">Contraseña</label>
                <input type="password" name="clave" id="clave" required autocomplete="current-password">
            </div>
            <button type="submit" class="boton boton-ancho">Ingresar</button>
        </form>

        <?php if (MODO_DEMO): ?>
            <!-- Modo demostración: solo aparece si MODO_DEMO está prendido (ver includes/sesion.php).
                 Se elige el rol en la lista; el servidor entra con el usuario de prueba de ese rol. -->
            <form method="post" action="login.php" class="demo">
                <input type="hidden" name="accion" value="demo">
                <label for="rol_demo"><strong>Modo demostración:</strong> entrar como</label>
                <div class="demo-fila">
                    <select name="rol" id="rol_demo">
                        <?php foreach (USUARIOS_DEMO as $rolDemo => $usuarioDemo): ?>
                            <option value="<?= $rolDemo ?>"><?= ucfirst($rolDemo) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="boton">Entrar</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
