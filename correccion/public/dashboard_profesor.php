<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
requireLogin();

$user = currentUser($pdo);
require_once __DIR__ . '/../src/solicitudes.php';

// Array con todas las solicitudes del profesor
$mis = getSolicitudesPorProfesor($pdo, $user['profesor_id']);

// Estadísticas calculadas desde el array
$stats = [
    'total'     => count($mis),
    'pendiente' => 0,
    'aprobada'  => 0,
    'rechazada' => 0,
];

foreach ($mis as $s) {
    $estado = strtolower($s['estado']);
    if (isset($stats[$estado])) {
        $stats[$estado]++;
    }
}

// Array de tarjetas de resumen
$tarjetas = [
    ['label' => 'Total',      'valor' => $stats['total'],     'color' => '#5A3DBA'],
    ['label' => 'Pendientes', 'valor' => $stats['pendiente'], 'color' => '#F59E0B'],
    ['label' => 'Aprobadas',  'valor' => $stats['aprobada'],  'color' => '#10B981'],
    ['label' => 'Rechazadas', 'valor' => $stats['rechazada'], 'color' => '#EF4444'],
];

include 'header.php';
?>

<div class="header-row">
    <div class="header-title">Bienvenido(a), <?= h($user['nombre']) ?></div>
    <a class="btn btn-primary" href="crear_solicitud.php">+ Nueva Solicitud</a>
</div>

<!-- Tarjetas de resumen (array) -->
<div class="stats-grid">
    <?php foreach ($tarjetas as $t): ?>
    <div class="stat-card">
        <div class="stat-valor" style="color:<?= $t['color'] ?>"><?= $t['valor'] ?></div>
        <div class="stat-label"><?= $t['label'] ?></div>
        <div class="stat-bar" style="background:<?= $t['color'] ?>22">
            <div class="stat-bar-fill" style="background:<?= $t['color'] ?>; width:<?= $stats['total'] > 0 ? round(($t['valor']/$stats['total'])*100) : 0 ?>%"></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Últimas solicitudes -->
<div class="card">
    <h4>Últimas solicitudes</h4>
    <?php if (empty($mis)): ?>
        <p style="color:var(--muted); font-size:14px;">Aún no tienes solicitudes. <a href="crear_solicitud.php">Crear una</a>.</p>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Asignatura</th><th>Estudiante</th><th>Nota actual</th><th>Nota propuesta</th><th>Estado</th><th>Fecha de envío</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($mis, 0, 8) as $s): ?>
            <?php
                $badge_color = match($s['estado']) {
                    'APROBADA'  => '#10B981',
                    'RECHAZADA' => '#EF4444',
                    default     => '#F59E0B',
                };
            ?>
            <tr>
                <td><?= $s['solicitud_id'] ?></td>
                <td><?= h($s['asignatura_nombre']) ?></td>
                <td><?= h($s['estudiante_nombre']) ?></td>
                <td><?= $s['nota_actual'] ?></td>
                <td><?= $s['nota_propuesta'] ?></td>
                <td><span style="background:<?= $badge_color ?>22; color:<?= $badge_color ?>; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600;"><?= h($s['estado']) ?></span></td>
                <td><?= h($s['fecha_envio']) ?></td>
                <td><a class="btn btn-secondary" href="solicitud_detalle.php?id=<?= $s['solicitud_id'] ?>">Ver</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
