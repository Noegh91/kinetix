<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['usuario_id'])) {
    redirect(($_SESSION['usuario_rol'] ?? '') === 'dueno' ? 'index.php' : 'asistencias.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nombre = post_string('nombre', 120);
    $email = strtolower(post_string('email', 190));
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) < 10 || $password !== $passwordConfirm) {
        $error = 'Completa los campos correctamente. La contraseña debe tener al menos 10 caracteres y coincidir con su confirmación.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, password, rol, activo) VALUES (:nombre, :correo, :password, 'administrador', 1)");
            $stmt->execute([
                'nombre' => $nombre,
                'correo' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();
            $ownerStmt = $pdo->prepare('UPDATE usuarios SET gym_id = :gym_id WHERE id = :id AND rol = :rol');
            $ownerStmt->execute(['gym_id' => $userId, 'id' => $userId, 'rol' => 'administrador']);
            $planStmt = $pdo->prepare('INSERT INTO planes (gym_id, nombre, duracion_dias, precio) VALUES (:gym_id, :nombre, :duracion_dias, :precio)');
            foreach ([['Mensual', 30, 45.00], ['Trimestral', 90, 120.00], ['Anual', 365, 420.00]] as [$planName, $days, $price]) {
                $planStmt->execute([
                    'gym_id' => $userId,
                    'nombre' => $planName,
                    'duracion_dias' => $days,
                    'precio' => $price,
                ]);
            }
            $pdo->commit();
            set_flash('success', 'Cuenta creada. Inicia sesión para comenzar.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                $error = 'Ese correo ya tiene una cuenta.';
            } else {
                error_log($exception->getMessage());
                $error = 'No fue posible crear la cuenta. Inténtalo más tarde.';
            }
        }
    }
}

$pageTitle = 'Crear cuenta';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <a class="brand" href="registro.php"><span>KINETI</span><strong>X</strong></a>
        <h1>Abre tu gimnasio</h1>
        <p>Tu operación, socios y pagos en un solo lugar.</p>
        <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="registro.php">
            <?= csrf_field() ?>
            <div class="field"><label for="nombre">Nombre del responsable</label><input id="nombre" name="nombre" maxlength="120" required autocomplete="name" value="<?= e($_POST['nombre'] ?? '') ?>"></div>
            <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
            <div class="field"><label for="password">Contraseña (mínimo 10 caracteres)</label><input id="password" name="password" type="password" minlength="10" required autocomplete="new-password"></div>
            <div class="field"><label for="password_confirm">Confirma la contraseña</label><input id="password_confirm" name="password_confirm" type="password" minlength="10" required autocomplete="new-password"></div>
            <button class="button" type="submit">Crear cuenta</button>
        </form>
        <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
