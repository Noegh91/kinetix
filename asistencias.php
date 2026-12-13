<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
$usuarioId = current_user_id();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $socioId = filter_var($_POST['socio_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$socioId || $socioId < 1) {
        set_flash('error', 'Selecciona un socio válido.');
        redirect('asistencias.php');
    }
    $stmt = $pdo->prepare('SELECT id, nombre, fecha_vencimiento, (fecha_vencimiento >= CURDATE()) AS vigente FROM socios WHERE id = :socio_id AND gym_id = :gym_id');
    $stmt->execute(['socio_id' => $socioId, 'gym_id' => $usuarioId]);
    $socio = $stmt->fetch();
    if (!$socio) {
        set_flash('error', 'No se encontró ese socio.');
        redirect('asistencias.php');
    }
    if (!(bool) $socio['vigente']) {
        redirect('asistencias.php?rechazo=' . (int) $socio['id']);
    }
    $insert = $pdo->prepare('INSERT INTO asistencias (gym_id, socio_id, fecha_hora) VALUES (:gym_id, :socio_id, NOW())');
    $insert->execute(['gym_id' => $usuarioId, 'socio_id' => $socioId]);
    set_flash('success', 'Acceso autorizado para ' . $socio['nombre'] . '. Asistencia registrada.');
    redirect('asistencias.php');
}

$rejectedMember = null;
$rejectedId = filter_input(INPUT_GET, 'rechazo', FILTER_VALIDATE_INT);
if ($rejectedId) {
    $stmt = $pdo->prepare('SELECT id, nombre, fecha_vencimiento FROM socios WHERE id = :socio_id AND gym_id = :gym_id');
    $stmt->execute(['socio_id' => $rejectedId, 'gym_id' => $usuarioId]);
    $rejectedMember = $stmt->fetch() ?: null;
}
$membersStmt = $pdo->prepare('SELECT id, nombre, fecha_vencimiento FROM socios WHERE gym_id = :gym_id ORDER BY nombre');
$membersStmt->execute(['gym_id' => $usuarioId]);
$members = $membersStmt->fetchAll();
$todayStmt = $pdo->prepare(
    'SELECT a.fecha_hora, s.nombre
     FROM asistencias a
     INNER JOIN socios s ON s.id = a.socio_id AND s.gym_id = a.gym_id
     WHERE a.gym_id = :gym_id AND DATE(a.fecha_hora) = CURDATE()
     ORDER BY a.fecha_hora DESC
     LIMIT 50'
);
$todayStmt->execute(['gym_id' => $usuarioId]);
$todayCheckins = $todayStmt->fetchAll();

$pageTitle = 'Asistencias';
$activePage = 'asistencias';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><h1>Control de acceso</h1><p>Busca al socio y registra su entrada en recepción.</p></div></section>
<?php if ($rejectedMember): ?>
    <div class="alert alert-error" role="alert">
        <strong>Acceso rechazado:</strong> <?= e($rejectedMember['nombre']) ?> no tiene una membresía vigente.
        <?php if ($rejectedMember['fecha_vencimiento']): ?> La membresía venció el <?= e($rejectedMember['fecha_vencimiento']) ?>.
        <?php else: ?> No tiene una fecha de vencimiento registrada.<?php endif; ?>
        <?php if (is_owner()): ?><a href="pagos.php?socio_id=<?= (int) $rejectedMember['id'] ?>">Registrar pago ahora</a>.
        <?php else: ?> Solicita al dueño que registre el pago.<?php endif; ?>
    </div>
<?php endif; ?>
<section class="card">
    <h2>Registrar check-in</h2>
    <?php if (!$members): ?><div class="empty-state"><p>Primero registra socios para poder verificar el acceso.</p><?php if (is_owner()): ?><a class="button" href="socios.php">Agregar socio</a><?php else: ?><span class="muted">Solicita al dueño que agregue socios al sistema.</span><?php endif; ?></div>
    <?php else: ?><form method="post" action="asistencias.php">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field full"><label for="socio_id">Socio</label><select id="socio_id" name="socio_id" required><option value="">Buscar y seleccionar un socio</option><?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>"><?= e($member['nombre']) ?> — <?= e($member['fecha_vencimiento'] ?? 'sin vigencia') ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="actions"><button class="button" type="submit">Verificar y registrar acceso</button></div>
    </form><?php endif; ?>
</section>
<section class="card" style="margin-top:1rem">
    <h2>Entradas de hoy</h2>
    <?php if (!$todayCheckins): ?><div class="empty-state"><p>Aún no hay asistencias registradas hoy.</p></div>
    <?php else: ?><div class="table-wrap"><table><thead><tr><th>Hora</th><th>Socio</th><th>Resultado</th></tr></thead><tbody>
        <?php foreach ($todayCheckins as $checkin): ?><tr><td><?= e($checkin['fecha_hora']) ?></td><td><?= e($checkin['nombre']) ?></td><td><span class="badge badge-success">Autorizado</span></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
