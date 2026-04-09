<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
requireLogin();
requireRole($pdo, 'ADMINISTRADOR');

// ── Arrays con estadísticas del sistema ──────────────────────────────────────
$stats = [];

$row = $pdo->query("SELECT COUNT(*) FROM solicitudes WHERE estado='PENDIENTE'")->fetchColumn();
$stats['pendientes'] = (int)$row;

$row = $pdo->query("SELECT COUNT(*) FROM solicitudes WHERE estado='APROBADA'")->fetchColumn();
$stats['aprobadas'] = (int)$row;

$row = $pdo->query("SELECT COUNT(*) FROM solicitudes WHERE estado='RECHAZADA'")->fetchColumn();
$stats['rechazadas'] = (int)$row;

$row = $pdo->query("SELECT COUNT(*) FROM profesores WHERE rol='SOLICITANTE'")->fetchColumn();
$stats['profesores'] = (int)$row;

$stats['total'] = $stats['pendientes'] + $stats['aprobadas'] + $stats['rechazadas'];

// Array de tarjetas de resumen
$tarjetas = [
    ['label' => 'Pendientes',  'valor' => $stats['pendientes'],  'color' => '#F59E0B'],
    ['label' => 'Aprobadas',   'valor' => $stats['aprobadas'],   'color' => '#10B981'],
    ['label' => 'Rechazadas',  'valor' => $stats['rechazadas'],  'color' => '#EF4444'],
    ['label' => 'Profesores',  'valor' => $stats['profesores'],  'color' => '#5A3DBA'],
];

// Solicitudes pendientes
$stmt = $pdo->query("
    SELECT s.*, 
           CONCAT(p.primer_nombre, ' ', p.primer_apellido) as solicitante_nombre,
           a.nombre as asignatura_nombre
    FROM solicitudes s
    LEFT JOIN profesores p ON p.profesor_id = s.profesor_solicitante_id
    JOIN asignaturas a ON a.asignatura_id = s.asignatura_id
    WHERE s.estado = 'PENDIENTE'
    ORDER BY s.fecha_envio DESC
");
$pendientes = $stmt->fetchAll();

include 'header.php';
?>

<div class="header-row">
    <div class="header-title">Panel de Coordinación</div>
    <div><span class="small">Solicitudes pendientes: <span class="badge"><?= $stats['pendientes'] ?></span></span></div>
</div>

<!-- Tarjetas de estadísticas (array) -->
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

<!-- Tabla de pendientes -->
<div class="card">
    <h4>Solicitudes pendientes de revisión</h4>
    <?php if (empty($pendientes)): ?>
        <p style="color:var(--muted); font-size:14px;">No hay solicitudes pendientes.</p>
    <?php else: ?>
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Asignatura</th><th>Solicitante</th><th>Nota actual</th><th>Nota propuesta</th><th>Fecha de envío</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($pendientes as $s): ?>
            <tr>
                <td><?= $s['solicitud_id'] ?></td>
                <td><?= h($s['asignatura_nombre']) ?></td>
                <td><?= h($s['solicitante_nombre']) ?></td>
                <td><?= $s['nota_actual'] ?></td>
                <td><?= $s['nota_propuesta'] ?></td>
                <td><?= h($s['fecha_envio']) ?></td>
                <td><a class="btn btn-secondary" href="solicitud_detalle.php?id=<?= $s['solicitud_id'] ?>">Revisar</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
