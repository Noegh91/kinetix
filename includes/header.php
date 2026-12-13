<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'KINETIX';
$activePage = $activePage ?? '';
$flash = take_flash();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F1115">
    <title><?= e($pageTitle) ?> · KINETIX</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= !empty($_SESSION['usuario_id']) ? (is_owner() ? 'index.php' : 'asistencias.php') : 'login.php' ?>" aria-label="KINETIX inicio"><span>KINETI</span><strong>X</strong></a>
    <?php if (!empty($_SESSION['usuario_id'])): ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" data-nav-toggle>Menú</button>
        <nav class="main-nav" id="main-nav" data-nav>
            <?php if (is_owner()): ?><a class="<?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php">Resumen</a><?php endif; ?>
            <a class="<?= $activePage === 'socios' ? 'active' : '' ?>" href="socios.php">Socios</a>
            <a class="<?= $activePage === 'asistencias' ? 'active' : '' ?>" href="asistencias.php">Asistencias</a>
            <?php if (is_owner()): ?>
                <a class="<?= $activePage === 'planes' ? 'active' : '' ?>" href="planes.php">Planes</a>
                <a class="<?= $activePage === 'pagos' ? 'active' : '' ?>" href="pagos.php">Pagos</a>
                <a class="<?= $activePage === 'empleados' ? 'active' : '' ?>" href="empleados.php">Equipo</a>
            <?php endif; ?>
            <span class="nav-user"><?= e((string) ($_SESSION['usuario_nombre'] ?? '')) ?></span>
            <form action="logout.php" method="post" class="inline-form">
                <?= csrf_field() ?>
                <button class="nav-logout" type="submit">Cerrar sesión</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'success' ? 'success' : 'error') ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>
