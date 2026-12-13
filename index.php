<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_owner();
$usuarioId = current_user_id();
$pdo = db();

$totalsStmt = $pdo->prepare(
    "SELECT CASE
        WHEN estado = 'inactivo' THEN 'inactivo'
        WHEN fecha_vencimiento >= CURDATE() THEN 'activo'
        ELSE 'vencido'
    END AS estado_actual, COUNT(*) AS total
    FROM socios
    WHERE gym_id = :gym_id
    GROUP BY estado_actual"
);
$totalsStmt->execute(['gym_id' => $usuarioId]);
$memberTotals = ['activo' => 0, 'vencido' => 0, 'inactivo' => 0];
foreach ($totalsStmt->fetchAll() as $row) {
    $memberTotals[$row['estado_actual']] = (int) $row['total'];
}

$incomeStmt = $pdo->prepare('SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE gym_id = :gym_id AND YEAR(fecha_pago) = YEAR(CURDATE()) AND MONTH(fecha_pago) = MONTH(CURDATE())');
$incomeStmt->execute(['gym_id' => $usuarioId]);
$monthlyIncome = (float) $incomeStmt->fetchColumn();

$attendanceStmt = $pdo->prepare('SELECT COUNT(*) FROM asistencias WHERE gym_id = :gym_id AND DATE(fecha_hora) = CURDATE()');
$attendanceStmt->execute(['gym_id' => $usuarioId]);
$todayAttendance = (int) $attendanceStmt->fetchColumn();

$upcomingStmt = $pdo->prepare(
    'SELECT id, nombre, telefono, fecha_vencimiento
     FROM socios
     WHERE gym_id = :gym_id
       AND fecha_vencimiento BETWEEN DATE_SUB(CURDATE(), INTERVAL 3 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
       AND estado <> :inactivo
     ORDER BY fecha_vencimiento ASC
     LIMIT 20'
);
$upcomingStmt->execute(['gym_id' => $usuarioId, 'inactivo' => 'inactivo']);
$upcoming = $upcomingStmt->fetchAll();

$pageTitle = 'Resumen';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div><h1>Resumen</h1><p>El estado de tu gimnasio, de un vistazo.</p></div>
    <a class="button" href="asistencias.php">Registrar asistencia</a>
</section>
<section class="grid metrics" aria-label="Métricas principales">
    <article class="metric-card accent"><span class="metric-label">Ingresos del mes</span><strong class="metric-value">$<?= number_format($monthlyIncome, 2) ?></strong></article>
    <article class="metric-card"><span class="metric-label">Membresías activas</span><strong class="metric-value"><?= $memberTotals['activo'] ?></strong></article>
    <article class="metric-card"><span class="metric-label">Membresías vencidas</span><strong class="metric-value"><?= $memberTotals['vencido'] ?></strong></article>
    <article class="metric-card"><span class="metric-label">Asistencias hoy</span><strong class="metric-value"><?= $todayAttendance ?></strong></article>
</section>
<section class="grid dashboard-grid">
    <article class="card">
        <h2>Asistencias por día de la semana</h2>
        <div class="chart-wrap"><canvas id="attendance-chart" aria-label="Gráfica de asistencias por día de la semana"></canvas></div>
    </article>
    <article class="card">
        <h2>Próximos a vencer</h2>
        <p>Vencen en los próximos 7 días o vencieron en los últimos 3 días.</p>
        <?php if (!$upcoming): ?>
            <div class="empty-state"><p>No hay membresías próximas a vencer.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Socio</th><th>Vence</th><th></th></tr></thead>
                <tbody><?php foreach ($upcoming as $socio): ?>
                    <tr><td><?= e($socio['nombre']) ?></td><td><?= e($socio['fecha_vencimiento']) ?></td><td><a class="button button-small" href="pagos.php?socio_id=<?= (int) $socio['id'] ?>">Renovar</a></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
