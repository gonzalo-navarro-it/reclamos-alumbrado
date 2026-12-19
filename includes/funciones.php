<?php
// =====================================================================
// funciones.php
// Funciones chicas que se usan en varias pantallas.
// =====================================================================

// Lee un dato que llegó de un formulario ($_POST) o de la URL ($_GET).
// Si no vino, o vino con un formato raro (por ejemplo, una lista en vez de un
// texto, algo que solo pasa si alguien arma la petición a mano), devuelve ''.
// Así la pantalla muestra el aviso de "dato inválido" en vez de un error de PHP.
// $recortar = true le saca los espacios de los costados (no se usa con contraseñas).
function textoRecibido($origen, $clave, $recortar = true)
{
    $valor = $origen[$clave] ?? '';
    if (!is_string($valor)) {
        return '';
    }
    return $recortar ? trim($valor) : $valor;
}

// Devuelve un ícono dibujado en SVG (líneas simples, toma el color del texto).
// Van escritos acá mismo: no hace falta internet ni ninguna librería externa.
// Ejemplo: icono('foco') -> <svg ...> con una lamparita
function icono($nombre)
{
    $trazos = [
        'foco'          => '<path d="M9 18h6M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.1V17h6v-.2c0-.8.4-1.6 1-2.1A7 7 0 0 0 12 2z"/>',
        'oficina'       => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h4"/>',
        'mantenimiento' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9z"/>',
        'admin'         => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
        'usuarios'      => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1"/><path d="M16 3.1a4 4 0 0 1 0 7.8M22 21v-1a6 6 0 0 0-4-5.6"/>',
        'calles'        => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'corregir'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'estadisticas'  => '<path d="M3 3v18h18"/><path d="M8 17v-4M13 17V8M18 17v-7"/>',
        'salir'         => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
    ];
    // width y height: tamaño de reserva. El CSS (.icono) lo ajusta; si el CSS no
    // cargara, el ícono igual queda chico en vez de ocupar toda la pantalla.
    return '<svg class="icono" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
         . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($trazos[$nombre] ?? '') . '</svg>';
}

// Devuelve la clase CSS del "chip" de color para un estado.
// Ejemplo: 'En proceso' -> 'estado estado-en-proceso'
function claseEstado($estado)
{
    return 'estado estado-' . strtolower(str_replace(' ', '-', $estado));
}

// Tipos de trabajo que mantenimiento puede elegir al resolver un ticket.
// Tienen que coincidir con los valores del ENUM tipo_trabajo de la tabla reclamo.
const TIPOS_TRABAJO = [
    'Cambio de lámpara quemada',
    'Recambio a luz LED',
    'Reparación de cableado',
    'Poda de ramas que tapan la luz',
    'Otro',
];

// Arma el texto del trabajo realizado para mostrarlo.
// Ejemplo: ('Otro', 'Cambio de fotocélula') -> 'Otro: Cambio de fotocélula'
function textoTrabajo($tipo, $detalle)
{
    if ($tipo === null) {
        return 'No registrado';   // tickets resueltos antes de que existiera esta mejora
    }
    if ($tipo === 'Otro') {
        return 'Otro: ' . $detalle;
    }
    return $tipo;
}

// Nombre del usuario que hizo una acción, o "No registrado" si no hay dato
// (acciones hechas antes de que existiera la trazabilidad)
function textoUsuario($nombre)
{
    return $nombre ?? 'No registrado';
}

// Formatea una fecha de MySQL (2026-10-15 11:00:00) como 15/10/2026 11:00
function formatoFecha($fecha)
{
    return date('d/m/Y H:i', strtotime($fecha));
}

// ---------------------------------------------------------------------
// Focos
// ---------------------------------------------------------------------

// Mensaje cuando una dirección no cae en ningún foco cargado
const MENSAJE_SIN_FOCO = 'No hay un foco cargado para esa dirección. Pedile al administrador que lo agregue.';

// Busca el foco que cubre una dirección: el de esa calle cuyo tramo
// (altura_desde a altura_hasta) contiene la altura.
// Devuelve el foco (id, altura_desde, altura_hasta) o null si no hay ninguno.
function buscarFoco($pdo, $calleId, $altura)
{
    $consulta = $pdo->prepare('SELECT id, altura_desde, altura_hasta
                               FROM foco
                               WHERE calle_id = ? AND ? BETWEEN altura_desde AND altura_hasta
                               LIMIT 1');
    $consulta->execute([$calleId, $altura]);
    return $consulta->fetch() ?: null;
}

// Texto corto de un foco. Ejemplo: (130, 450, 499) -> 'Foco #130 (450 a 499)'
function textoFoco($id, $desde, $hasta)
{
    if ($id === null) {
        return 'Sin foco';   // tickets viejos cuya dirección no cae en ningún foco
    }
    return "Foco #$id ($desde a $hasta)";
}

// ---------------------------------------------------------------------
// Validaciones compartidas (Nuevo reclamo y Corregir reclamo usan las mismas)
// Cada una devuelve un arreglo con los errores encontrados (vacío si está todo bien).
// ---------------------------------------------------------------------

// Dirección: la calle tiene que estar en la lista y la altura ser un número válido
function validarDireccion($calleId, $altura, $nombresCalle)
{
    $errores = [];
    if (!isset($nombresCalle[$calleId])) {
        $errores[] = 'Elegí una calle de la lista.';
    }
    if (filter_var($altura, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99999]]) === false) {
        $errores[] = 'La altura tiene que ser un número entre 1 y 99999.';
    }
    return $errores;
}

// Datos del vecino: nombre y apellido obligatorios, teléfono con formato válido
function validarVecino($nombre, $apellido, $telefono)
{
    $errores = [];
    if ($nombre === '' || mb_strlen($nombre) > 50) {
        $errores[] = 'Ingresá el nombre del vecino (hasta 50 caracteres).';
    }
    if ($apellido === '' || mb_strlen($apellido) > 50) {
        $errores[] = 'Ingresá el apellido del vecino (hasta 50 caracteres).';
    }
    // Teléfono: solo números, espacios, guiones o paréntesis, entre 6 y 20 caracteres
    if (!preg_match('/^[0-9 ()+-]{6,20}$/', $telefono)) {
        $errores[] = 'Ingresá un teléfono válido (solo números, entre 6 y 20 caracteres).';
    }
    return $errores;
}
