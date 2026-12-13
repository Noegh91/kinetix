<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_owner();
$usuarioId = current_user_id();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action', 20);
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'delete') {
        if (!$id || $id < 1) {
            set_flash('error', 'Plan no válido.');
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM planes WHERE id = :id AND gym_id = :gym_id');
                $stmt->execute(['id' => $id, 'gym_id' => $usuarioId]);
                set_flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Plan eliminado.' : 'No se encontró ese plan.');
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                set_flash('error', 'No se puede eliminar este plan porque tiene pagos asociados.');
            }
        }
        redirect('planes.php');
    }

    $nombre = post_string('nombre', 100);
    $duracion = filter_var($_POST['duracion_dias'] ?? null, FILTER_VALIDATE_INT);
    $precioRaw = $_POST['precio'] ?? null;
    $precio = is_string($precioRaw) ? filter_var($precioRaw, FILTER_VALIDATE_FLOAT) : false;
    if ($nombre === '' || !$duracion || $duracion < 1 || $duracion > 4294967295 || $precio === false || $precio < 0 || !is_finite((float) $precio)) {
        set_flash('error', 'Ingresa un nombre, duración positiva y precio válido.');
        redirect('planes.php');
    }
    try {
        if ($action === 'update' && $id && $id > 0) {
            $stmt = $pdo->prepare('UPDATE planes SET nombre = :nombre, duracion_dias = :duracion_dias, precio = :precio WHERE id = :id AND gym_id = :gym_id');
            $stmt->execute(['nombre' => $nombre, 'duracion_dias' => $duracion, 'precio' => $precio, 'id' => $id, 'gym_id' => $usuarioId]);
            if ($stmt->rowCount() === 0) {
                $check = $pdo->prepare('SELECT id FROM planes WHERE id = :id AND gym_id = :gym_id');
                $check->execute(['id' => $id, 'gym_id' => $usuarioId]);
                if (!$check->fetch()) {
                    set_flash('error', 'No se encontró ese plan.');
                    redirect('planes.php');
                }
            }
            set_flash('success', 'Plan actualizado.');
        } elseif ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO planes (gym_id, nombre, duracion_dias, precio) VALUES (:gym_id, :nombre, :duracion_dias, :precio)');
            $stmt->execute(['gym_id' => $usuarioId, 'nombre' => $nombre, 'duracion_dias' => $duracion, 'precio' => $precio]);
            set_flash('success', 'Plan creado.');
        } else {
            set_flash('error', 'Acción o plan no válido.');
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        set_flash('error', $exception->getCode() === '23000' ? 'Ya existe un plan con ese nombre.' : 'No fue posible guardar el plan.');
    }
    redirect('planes.php');
}

$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
$editPlan = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, nombre, duracion_dias, precio FROM planes WHERE id = :id AND gym_id = :gym_id');
    $stmt->execute(['id' => $editId, 'gym_id' => $usuarioId]);
    $editPlan = $stmt->fetch() ?: null;
}
$stmt = $pdo->prepare('SELECT id, nombre, duracion_dias, precio FROM planes WHERE gym_id = :gym_id ORDER BY duracion_dias ASC');
$stmt->execute(['gym_id' => $usuarioId]);
$planes = $stmt->fetchAll();

$pageTitle = 'Planes';
$activePage = 'planes';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><h1>Planes</h1><p>Configura las opciones y precios de membresía.</p></div></section>
<section class="card">
    <h2><?= $editPlan ? 'Editar plan' : 'Crear plan' ?></h2>
    <form method="post" action="planes.php">
        <?= csrf_field() ?><input type="hidden" name="action" value="<?= $editPlan ? 'update' : 'create' ?>">
        <?php if ($editPlan): ?><input type="hidden" name="id" value="<?= (int) $editPlan['id'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div class="field"><label for="nombre">Nombre del plan</label><input id="nombre" name="nombre" maxlength="100" required value="<?= e($editPlan['nombre'] ?? '') ?>"></div>
            <div class="field"><label for="duracion_dias">Duración (días)</label><input id="duracion_dias" name="duracion_dias" type="number" min="1" step="1" required value="<?= e(isset($editPlan['duracion_dias']) ? (string) $editPlan['duracion_dias'] : '') ?>"></div>
            <div class="field"><label for="precio">Precio</label><input id="precio" name="precio" type="number" min="0" step="0.01" required value="<?= e(isset($editPlan['precio']) ? (string) $editPlan['precio'] : '') ?>"></div>
        </div>
        <div class="actions"><button class="button" type="submit"><?= $editPlan ? 'Guardar cambios' : 'Crear plan' ?></button><?php if ($editPlan): ?><a class="button button-secondary" href="planes.php">Cancelar</a><?php endif; ?></div>
    </form>
</section>
<section class="card" style="margin-top:1rem">
    <h2>Planes disponibles</h2>
    <?php if (!$planes): ?><div class="empty-state"><p>Aún no hay planes configurados.</p></div>
    <?php else: ?><div class="table-wrap"><table>
        <thead><tr><th>Plan</th><th>Duración</th><th>Precio</th><th>Acciones</th></tr></thead>
        <tbody><?php foreach ($planes as $plan): ?><tr>
            <td><strong><?= e($plan['nombre']) ?></strong></td><td><?= (int) $plan['duracion_dias'] ?> días</td><td>$<?= number_format((float) $plan['precio'], 2) ?></td>
            <td><div class="table-actions"><a href="planes.php?editar=<?= (int) $plan['id'] ?>">Editar</a>
                <form class="inline-form" method="post" action="planes.php" data-confirm="¿Eliminar este plan?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
                    <button class="button button-danger button-small" type="submit">Eliminar</button>
                </form>
            </div></td>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
