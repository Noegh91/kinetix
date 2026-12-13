<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_owner();
$usuarioId = current_user_id();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $socioId = filter_var($_POST['socio_id'] ?? null, FILTER_VALIDATE_INT);
    $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$socioId || $socioId < 1 || !$planId || $planId < 1) {
        set_flash('error', 'Selecciona un socio y un plan válidos.');
        redirect('pagos.php');
    }

    try {
        $pdo->beginTransaction();
        $memberStmt = $pdo->prepare('SELECT id, fecha_vencimiento FROM socios WHERE id = :socio_id AND gym_id = :gym_id FOR UPDATE');
        $memberStmt->execute(['socio_id' => $socioId, 'gym_id' => $usuarioId]);
        $socio = $memberStmt->fetch();
        $planStmt = $pdo->prepare('SELECT id, duracion_dias, precio FROM planes WHERE id = :plan_id AND gym_id = :gym_id');
        $planStmt->execute(['plan_id' => $planId, 'gym_id' => $usuarioId]);
        $plan = $planStmt->fetch();
        if (!$socio || !$plan) {
            throw new InvalidArgumentException('Socio o plan no válido para esta cuenta.');
        }
        $todayStmt = $pdo->prepare('SELECT CURDATE()');
        $todayStmt->execute();
        $today = (string) $todayStmt->fetchColumn();
        $baseDate = $socio['fecha_vencimiento'] !== null && $socio['fecha_vencimiento'] >= $today
            ? $socio['fecha_vencimiento']
            : $today;
        $newExpiry = (new DateTimeImmutable($baseDate))
            ->modify('+' . (int) $plan['duracion_dias'] . ' days')
            ->format('Y-m-d');

        $updateStmt = $pdo->prepare("UPDATE socios SET fecha_vencimiento = :fecha_vencimiento, estado = 'activo' WHERE id = :socio_id AND gym_id = :gym_id");
        $updateStmt->execute(['fecha_vencimiento' => $newExpiry, 'socio_id' => $socioId, 'gym_id' => $usuarioId]);
        $insertStmt = $pdo->prepare('INSERT INTO pagos (gym_id, socio_id, plan_id, registrado_por, monto, fecha_pago, nueva_fecha_vencimiento) VALUES (:gym_id, :socio_id, :plan_id, :registrado_por, :monto, NOW(), :nueva_fecha_vencimiento)');
        $insertStmt->execute([
            'gym_id' => $usuarioId,
            'socio_id' => $socioId,
            'plan_id' => $planId,
            'registrado_por' => current_account_id(),
            'monto' => $plan['precio'],
            'nueva_fecha_vencimiento' => $newExpiry,
        ]);
        $pdo->commit();
        set_flash('success', 'Pago registrado. La membresía vence el ' . $newExpiry . '.');
        redirect('pagos.php');
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', $exception->getMessage());
        redirect('pagos.php');
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($exception->getMessage());
        set_flash('error', 'No fue posible registrar el pago. No se aplicaron cambios.');
        redirect('pagos.php');
    }
}

$selectedMember = filter_input(INPUT_GET, 'socio_id', FILTER_VALIDATE_INT);
$membersStmt = $pdo->prepare('SELECT id, nombre, fecha_vencimiento FROM socios WHERE gym_id = :gym_id ORDER BY nombre');
$membersStmt->execute(['gym_id' => $usuarioId]);
$members = $membersStmt->fetchAll();
$plansStmt = $pdo->prepare('SELECT id, nombre, duracion_dias, precio FROM planes WHERE gym_id = :gym_id ORDER BY duracion_dias');
$plansStmt->execute(['gym_id' => $usuarioId]);
$plans = $plansStmt->fetchAll();
$historyStmt = $pdo->prepare(
    'SELECT p.id, p.monto, p.fecha_pago, p.nueva_fecha_vencimiento, s.nombre AS socio_nombre, pl.nombre AS plan_nombre
     FROM pagos p
     INNER JOIN socios s ON s.id = p.socio_id AND s.gym_id = p.gym_id
     INNER JOIN planes pl ON pl.id = p.plan_id AND pl.gym_id = p.gym_id
     WHERE p.gym_id = :gym_id
     ORDER BY p.fecha_pago DESC
     LIMIT 50'
);
$historyStmt->execute(['gym_id' => $usuarioId]);
$payments = $historyStmt->fetchAll();

$pageTitle = 'Pagos';
$activePage = 'pagos';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><h1>Registrar pago</h1><p>El pago extiende automáticamente la vigencia de la membresía.</p></div></section>
<section class="card">
    <?php if (!$members || !$plans): ?>
        <div class="empty-state"><h3>Falta información para registrar pagos</h3><p>Necesitas al menos un socio y un plan disponible.</p><div class="actions"><a class="button" href="socios.php">Ir a socios</a><a class="button button-secondary" href="planes.php">Ir a planes</a></div></div>
    <?php else: ?>
        <form method="post" action="pagos.php">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="socio_id">Socio</label><select id="socio_id" name="socio_id" required><option value="">Selecciona un socio</option><?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>" <?= $selectedMember === (int) $member['id'] ? 'selected' : '' ?>><?= e($member['nombre']) ?> — <?= e($member['fecha_vencimiento'] ?? 'sin vigencia') ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="plan_id">Plan</label><select id="plan_id" name="plan_id" required><option value="">Selecciona un plan</option><?php foreach ($plans as $plan): ?><option value="<?= (int) $plan['id'] ?>"><?= e($plan['nombre']) ?> · <?= (int) $plan['duracion_dias'] ?> días · $<?= number_format((float) $plan['precio'], 2) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="actions"><button class="button" type="submit">Registrar pago y extender vigencia</button></div>
        </form>
    <?php endif; ?>
</section>
<section class="card" style="margin-top:1rem">
    <h2>Pagos recientes</h2>
    <?php if (!$payments): ?><div class="empty-state"><p>Aún no hay pagos registrados.</p></div>
    <?php else: ?><div class="table-wrap"><table>
        <thead><tr><th>Fecha</th><th>Socio</th><th>Plan</th><th>Monto</th><th>Nueva vigencia</th></tr></thead>
        <tbody><?php foreach ($payments as $payment): ?><tr><td><?= e($payment['fecha_pago']) ?></td><td><?= e($payment['socio_nombre']) ?></td><td><?= e($payment['plan_nombre']) ?></td><td>$<?= number_format((float) $payment['monto'], 2) ?></td><td><?= e($payment['nueva_fecha_vencimiento']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
