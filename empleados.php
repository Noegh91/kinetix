<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_owner();
$usuarioId = current_user_id();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action', 20);

    if ($action === 'create') {
        $nombre = post_string('nombre', 120);
        $email = strtolower(post_string('email', 190));
        $password = $_POST['password'] ?? '';
        if (
            $nombre === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !is_string($password)
            || strlen($password) < 10
        ) {
            set_flash('error', 'Ingresa nombre, correo válido y una contraseña de al menos 10 caracteres.');
            redirect('empleados.php');
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (gym_id, nombre, correo, password, rol, activo)
                 VALUES (:gym_id, :nombre, :correo, :password, :rol, 1)'
            );
            $stmt->execute([
                'gym_id' => $usuarioId,
                'nombre' => $nombre,
                'correo' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'rol' => 'empleado',
            ]);
            set_flash('success', 'Cuenta de trabajador creada. Comparte las credenciales de forma segura.');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            set_flash('error', $exception->getCode() === '23000' ? 'Ese correo ya está registrado.' : 'No fue posible crear la cuenta.');
        }
        redirect('empleados.php');
    }

    if ($action === 'toggle') {
        $accountId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = filter_var($_POST['activo'] ?? null, FILTER_VALIDATE_INT);
        if (!$accountId || $accountId < 1 || !in_array($active, [0, 1], true)) {
            set_flash('error', 'Cuenta de trabajador no válida.');
            redirect('empleados.php');
        }
        $stmt = $pdo->prepare(
            'UPDATE usuarios SET activo = :activo
             WHERE id = :id AND gym_id = :gym_id AND rol = :rol'
        );
        $stmt->execute([
            'id' => $accountId,
            'gym_id' => $usuarioId,
            'rol' => 'empleado',
            'activo' => $active,
        ]);
        if ($stmt->rowCount() > 0) {
            set_flash('success', $active ? 'Acceso de trabajador reactivado.' : 'Acceso de trabajador desactivado.');
        } else {
            $check = $pdo->prepare(
                'SELECT activo FROM usuarios
                 WHERE id = :id AND gym_id = :gym_id AND rol = :rol'
            );
            $check->execute(['id' => $accountId, 'gym_id' => $usuarioId, 'rol' => 'empleado']);
            $existingState = $check->fetchColumn();
            if ($existingState === false) {
                set_flash('error', 'No se encontró esa cuenta.');
            } else {
                set_flash('success', (int) $existingState === 1 ? 'El acceso ya estaba activo.' : 'El acceso ya estaba desactivado.');
            }
        }
        redirect('empleados.php');
    }

    set_flash('error', 'Acción no válida.');
    redirect('empleados.php');
}

$stmt = $pdo->prepare(
    'SELECT id, nombre, correo AS email, creado_en, activo
     FROM usuarios
     WHERE gym_id = :gym_id AND rol = :rol
     ORDER BY nombre'
);
$stmt->execute(['gym_id' => $usuarioId, 'rol' => 'empleado']);
$empleados = $stmt->fetchAll();

$pageTitle = 'Equipo';
$activePage = 'empleados';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div><h1>Equipo</h1><p>Administra las cuentas de recepción de tu gimnasio.</p></div>
</section>
<section class="card">
    <h2>Agregar trabajador</h2>
    <p>La cuenta tendrá permisos de recepción: podrá consultar socios y registrar asistencias, pero no acceder a pagos, planes ni métricas financieras.</p>
    <form method="post" action="empleados.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="field"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="120" required autocomplete="name"></div>
            <div class="field"><label for="email">Correo de acceso</label><input id="email" name="email" type="email" maxlength="190" required autocomplete="email"></div>
            <div class="field"><label for="password">Contraseña inicial (mínimo 10 caracteres)</label><input id="password" name="password" type="password" minlength="10" required autocomplete="new-password"></div>
        </div>
        <div class="actions"><button class="button" type="submit">Crear cuenta de trabajador</button></div>
    </form>
</section>
<section class="card" style="margin-top:1rem">
    <h2>Trabajadores <span class="muted">(<?= count($empleados) ?>)</span></h2>
    <?php if (!$empleados): ?>
        <div class="empty-state"><p>Aún no has agregado trabajadores.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Nombre</th><th>Correo de acceso</th><th>Cuenta creada</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody><?php foreach ($empleados as $empleado): ?>
                <tr>
                    <td><?= e($empleado['nombre']) ?></td>
                    <td><?= e($empleado['email']) ?></td>
                    <td><?= e($empleado['creado_en']) ?></td>
                    <td><span class="badge <?= (int) $empleado['activo'] === 1 ? 'badge-success' : 'badge-inactivo' ?>"><?= (int) $empleado['activo'] === 1 ? 'Activo' : 'Desactivado' ?></span></td>
                    <td>
                        <form class="inline-form" method="post" action="empleados.php" data-confirm="<?= (int) $empleado['activo'] === 1 ? '¿Desactivar el acceso de este trabajador?' : '¿Reactivar el acceso de este trabajador?' ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $empleado['id'] ?>">
                            <input type="hidden" name="activo" value="<?= (int) $empleado['activo'] === 1 ? 0 : 1 ?>">
                            <button class="button <?= (int) $empleado['activo'] === 1 ? 'button-danger' : 'button-secondary' ?> button-small" type="submit"><?= (int) $empleado['activo'] === 1 ? 'Desactivar acceso' : 'Reactivar acceso' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
