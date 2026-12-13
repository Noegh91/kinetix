<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['usuario_id'])) {
    redirect(($_SESSION['usuario_rol'] ?? '') === 'dueno' ? 'index.php' : 'asistencias.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(post_string('email', 190));
    $password = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)) {
        $error = 'Correo o contraseña incorrectos.';
    } else {
        $stmt = db()->prepare('SELECT id, nombre, correo, password, rol, gym_id, activo FROM usuarios WHERE correo = :correo LIMIT 1');
        $stmt->execute(['correo' => $email]);
        $user = $stmt->fetch();
        $ownerLogin = $user && $user['rol'] === 'administrador' && (int) $user['gym_id'] === (int) $user['id'];
        $workerLogin = $user && $user['rol'] === 'empleado' && $user['gym_id'] !== null;
        if (
            $user
            && password_verify($password, $user['password'])
            && (bool) $user['activo']
            && ($ownerLogin || $workerLogin)
        ) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['cuenta_id'] = (int) $user['id'];
            $_SESSION['usuario_id'] = (int) $user['gym_id'];
            $_SESSION['usuario_rol'] = $ownerLogin ? 'dueno' : 'trabajador';
            $_SESSION['usuario_nombre'] = $user['nombre'];
            redirect($ownerLogin ? 'index.php' : 'asistencias.php');
        }
        $error = 'Correo o contraseña incorrectos.';
    }
}

$pageTitle = 'Iniciar sesión';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <a class="brand" href="login.php"><span>KINETI</span><strong>X</strong></a>
        <h1>Bienvenido de vuelta</h1>
        <p>Accede al panel de gestión de tu gimnasio.</p>
        <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="login.php">
            <?= csrf_field() ?>
            <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
            <div class="field"><label for="password">Contraseña</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
            <button class="button" type="submit">Iniciar sesión</button>
        </form>
        <p>¿Primera vez en KINETIX? <a href="registro.php">Crea tu cuenta</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
