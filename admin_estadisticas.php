<?php
// =====================================================================
// admin_estadisticas.php  (Panel de administración - solo administrador)
// Estadísticas simples:
//   1) Cantidad de tickets por estado (y cuántos vecinos reclamaron en cada uno)
//   2) Trabajos realizados por tipo (sobre los tickets resueltos)
// Las barras se dibujan solo con CSS: el ancho es proporcional al valor.
// =====================================================================

require_once 'includes/sesion.php';
require_once 'includes/funciones.php';
requerirPermiso('admin_estadisticas.php');   // solo administrador

// ---------------------------------------------------------------------
// 1) Tickets por estado
// GROUP BY estado arma una fila por estado; COUNT(*) cuenta los tickets
// y SUM(...) suma los vecinos de todos los tickets de ese estado.
// ---------------------------------------------------------------------
$filas = $pdo->query('SELECT r.estado,
                             COUNT(*) AS tickets,
                             SUM((SELECT COUNT(*) FROM vecino v WHERE v.nro_ticket = r.nro_ticket)) AS vecinos
                      FROM reclamo r
                      GROUP BY r.estado')->fetchAll();
$porEstado = array_column($filas, null, 'estado');

// Recorremos los 3 estados en su orden, así aparecen aunque tengan 0 tickets
$estados = [];
foreach (['Pendiente', 'En proceso', 'Resuelto'] as $estado) {
    $estados[$estado] = [
        'tickets' => (int) ($porEstado[$estado]['tickets'] ?? 0),
        'vecinos' => (int) ($porEstado[$estado]['vecinos'] ?? 0),
    ];
}
$totalTickets = array_sum(array_column($estados, 'tickets'));
$totalVecinos = array_sum(array_column($estados, 'vecinos'));
$maxEstado    = max(array_column($estados, 'tickets')) ?: 1;   // ?: 1 evita dividir por cero

// ---------------------------------------------------------------------
// 2) Trabajos realizados por tipo (solo tickets resueltos)
// ---------------------------------------------------------------------
$filas = $pdo->query("SELECT tipo_trabajo, COUNT(*) AS cantidad
                      FROM reclamo
                      WHERE estado = 'Resuelto'
                      GROUP BY tipo_trabajo")->fetchAll();

// Los 5 tipos en el orden de la lista, aunque tengan 0
$trabajos = array_fill_keys(TIPOS_TRABAJO, 0);
$sinRegistrar = 0;   // resueltos antes de que existiera el registro del trabajo
foreach ($filas as $fila) {
    if ($fila['tipo_trabajo'] === null) {
        $sinRegistrar = (int) $fila['cantidad'];
    } else {
        $trabajos[$fila['tipo_trabajo']] = (int) $fila['cantidad'];
    }
}
if ($sinRegistrar > 0) {
    $trabajos['No registrado'] = $sinRegistrar;
}
$totalTrabajos = array_sum($trabajos);
$maxTrabajo    = max($trabajos) ?: 1;

// Porcentaje con un decimal, sin dividir por cero
function porcentaje($parte, $total)
{
    return $total > 0 ? number_format($parte * 100 / $total, 1, ',', '') . ' %' : '0 %';
}

$titulo = 'Estadísticas';
require 'includes/header.php';
?>

<p class="miga"><a href="admin.php">Administración</a> &rsaquo; Estadísticas</p>
<h1>Estadísticas</h1>

<!-- Números principales -->
<div class="resumen">
    <div class="resumen-dato">
        <span class="resumen-numero"><?= $totalTickets ?></span>
        <span class="resumen-texto">tickets en total</span>
    </div>
    <div class="resumen-dato">
        <span class="resumen-numero"><?= $estados['Pendiente']['tickets'] + $estados['En proceso']['tickets'] ?></span>
        <span class="resumen-texto">tickets abiertos</span>
    </div>
    <div class="resumen-dato">
        <span class="resumen-numero"><?= $totalVecinos ?></span>
        <span class="resumen-texto">reclamos de vecinos</span>
    </div>
</div>

<!-- 1) Tickets por estado -->
<section class="tarjeta">
    <h2>Tickets por estado</h2>
    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Estado</th>
                    <th class="col-barra">Tickets</th>
                    <th>% del total</th>
                    <th>Vecinos que reclamaron</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estados as $estado => $dato): ?>
                    <tr>
                        <td><span class="<?= claseEstado($estado) ?>"><?= $estado ?></span></td>
                        <td>
                            <div class="barra-fila">
                                <?php if ($dato['tickets'] > 0): ?>
                                    <!-- El ancho de la barra es proporcional al estado con más tickets -->
                                    <span class="barra barra-<?= strtolower(str_replace(' ', '-', $estado)) ?>"
                                          style="width: <?= round($dato['tickets'] * 100 / $maxEstado) ?>%"></span>
                                <?php endif; ?>
                                <span class="barra-valor"><?= $dato['tickets'] ?></span>
                            </div>
                        </td>
                        <td><?= porcentaje($dato['tickets'], $totalTickets) ?></td>
                        <td><?= $dato['vecinos'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="fila-total">
                    <td>Total</td>
                    <td><?= $totalTickets ?></td>
                    <td><?= $totalTickets > 0 ? '100 %' : '0 %' ?></td>
                    <td><?= $totalVecinos ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- 2) Trabajos realizados por tipo -->
<section class="tarjeta">
    <h2>Trabajos realizados por tipo</h2>
    <p class="texto-suave">Sobre los <?= $totalTrabajos ?> ticket(s) resueltos.</p>
    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Tipo de trabajo</th>
                    <th class="col-barra">Cantidad</th>
                    <th>% de los resueltos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trabajos as $tipo => $cantidad): ?>
                    <tr>
                        <td><?= htmlspecialchars($tipo) ?></td>
                        <td>
                            <div class="barra-fila">
                                <?php if ($cantidad > 0): ?>
                                    <span class="barra" style="width: <?= round($cantidad * 100 / $maxTrabajo) ?>%"></span>
                                <?php endif; ?>
                                <span class="barra-valor"><?= $cantidad ?></span>
                            </div>
                        </td>
                        <td><?= porcentaje($cantidad, $totalTrabajos) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="fila-total">
                    <td>Total</td>
                    <td><?= $totalTrabajos ?></td>
                    <td><?= $totalTrabajos > 0 ? '100 %' : '0 %' ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
