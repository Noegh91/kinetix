<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
$usuarioId = current_user_id();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_owner();
    verify_csrf();
    $action = post_string('action', 20);
    try {
        if ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Socio no válido.');
            }
            $stmt = $pdo->prepare('DELETE FROM socios WHERE id = :id AND gym_id = :gym_id');
            $stmt->execute(['id' => $id, 'gym_id' => $usuarioId]);
            set_flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Socio eliminado.' : 'No se encontró ese socio.');
            redirect('socios.php');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $nombre = post_string('nombre', 120);
        $telefono = post_string('telefono', 20);
        $email = strtolower(post_string('email', 150));
        $nacimiento = post_string('fecha_nacimiento', 10);
        $estado = post_string('estado', 20);
        $estadosValidos = ['activo', 'vencido', 'inactivo'];
        $fechaValida = $nacimiento === '' || (DateTime::createFromFormat('!Y-m-d', $nacimiento) instanceof DateTime && DateTime::createFromFormat('!Y-m-d', $nacimiento)->format('Y-m-d') === $nacimiento);
        if ($nombre === '' || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) || !$fechaValida || !in_array($estado, $estadosValidos, true)) {
            throw new InvalidArgumentException('Revisa el nombre, correo, fecha de nacimiento y estado.');
        }
        $values = [
            'gym_id' => $usuarioId,
            'nombre' => $nombre,
            'telefono' => $telefono !== '' ? $telefono : null,
            'correo' => $email !== '' ? $email : null,
            'fecha_nacimiento' => $nacimiento !== '' ? $nacimiento : null,
            'estado' => $estado,
        ];
        if ($action === 'update' && $id && $id > 0) {
            $values['id'] = $id;
            $stmt = $pdo->prepare('UPDATE socios SET nombre = :nombre, telefono = :telefono, correo = :correo, fecha_nacimiento = :fecha_nacimiento, estado = :estado WHERE id = :id AND gym_id = :gym_id');
            $stmt->execute($values);
            if ($stmt->rowCount() === 0) {
                $check = $pdo->prepare('SELECT id FROM socios WHERE id = :id AND gym_id = :gym_id');
                $check->execute(['id' => $id, 'gym_id' => $usuarioId]);
                if (!$check->fetch()) {
                    throw new InvalidArgumentException('No se encontró ese socio.');
                }
            }
            set_flash('success', 'Datos del socio actualizados.');
        } elseif ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO socios (gym_id, nombre, telefono, correo, fecha_nacimiento, fecha_inicio, fecha_vencimiento, estado) VALUES (:gym_id, :nombre, :telefono, :correo, :fecha_nacimiento, CURDATE(), NULL, :estado)');
            $stmt->execute($values);
            set_flash('success', 'Socio registrado. Registra un pago para activar su vigencia.');
        } else {
            throw new InvalidArgumentException('Acción no válida.');
        }
        redirect('socios.php');
    } catch (InvalidArgumentException $exception) {
        set_flash('error', $exception->getMessage());
        redirect('socios.php');
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        set_flash('error', 'No fue posible guardar los datos del socio.');
        redirect('socios.php');
    }
}

$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
$editSocio = null;
if ($editId && is_owner()) {
    $stmt = $pdo->prepare("SELECT id, nombre, telefono, correo AS email, fecha_nacimiento, CASE WHEN estado = 'inactivo' THEN 'inactivo' WHEN fecha_vencimiento >= CURDATE() THEN 'activo' ELSE 'vencido' END AS estado FROM socios WHERE id = :id AND gym_id = :gym_id");
    $stmt->execute(['id' => $editId, 'gym_id' => $usuarioId]);
    $editSocio = $stmt->fetch() ?: null;
}
$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$estadoFiltro = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : '';
if (!in_array($estadoFiltro, ['', 'activo', 'vencido', 'inactivo'], true)) $estadoFiltro = '';
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM socios WHERE gym_id = :gym_id');
$countStmt->execute(['gym_id' => $usuarioId]);
$totalSocios = (int) $countStmt->fetchColumn();
$estadoCalculado = "CASE WHEN estado = 'inactivo' THEN 'inactivo' WHEN fecha_vencimiento >= CURDATE() THEN 'activo' ELSE 'vencido' END";
$sql = 'SELECT id, nombre, telefono, correo AS email, fecha_nacimiento, fecha_vencimiento, ' . $estadoCalculado . ' AS estado FROM socios WHERE gym_id = :gym_id';
$params = ['gym_id' => $usuarioId];
if ($query !== '') {
    $sql .= ' AND (nombre LIKE :nombre OR correo LIKE :correo OR telefono LIKE :telefono)';
    $like = '%' . $query . '%';
    $params += ['nombre' => $like, 'correo' => $like, 'telefono' => $like];
}
if ($estadoFiltro !== '') {
    $sql .= ' AND ' . $estadoCalculado . ' = :estado';
    $params['estado'] = $estadoFiltro;
}
$sql .= ' ORDER BY nombre ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$socios = $stmt->fetchAll();

$pageTitle = 'Socios';
$activePage = 'socios';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div><h1>Socios</h1><p><?= is_owner() ? 'Administra perfiles y estados de membresía.' : 'Consulta los perfiles y el estado de membresía.' ?></p></div>
    <?php if (is_owner()): ?><a class="button" href="#form-socio">+ Nuevo socio</a><?php endif; ?>
</section>

<?php if (is_owner()): ?>
<section class="card" id="form-socio">
    <h2><?= $editSocio ? 'Editar socio' : 'Registrar socio' ?></h2>
    <form method="post" action="socios.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editSocio ? 'update' : 'create' ?>">
        <?php if ($editSocio): ?><input type="hidden" name="id" value="<?= (int) $editSocio['id'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div class="field"><label for="nombre">Nombre completo</label><input id="nombre" name="nombre" maxlength="120" required value="<?= e($editSocio['nombre'] ?? '') ?>"></div>
            <div class="field"><label for="telefono">Teléfono</label><input id="telefono" name="telefono" maxlength="20" type="tel" value="<?= e($editSocio['telefono'] ?? '') ?>"></div>
            <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" maxlength="150" type="email" value="<?= e($editSocio['email'] ?? '') ?>"></div>
            <div class="field"><label for="fecha_nacimiento">Fecha de nacimiento</label><input id="fecha_nacimiento" name="fecha_nacimiento" type="date" value="<?= e($editSocio['fecha_nacimiento'] ?? '') ?>"></div>
            <?php if ($editSocio): ?>
                <div class="field"><label for="estado">Estado</label><select id="estado" name="estado"><?php foreach (['activo', 'vencido', 'inactivo'] as $estado): ?><option value="<?= e($estado) ?>" <?= $editSocio['estado'] === $estado ? 'selected' : '' ?>><?= e(ucfirst($estado)) ?></option><?php endforeach; ?></select></div>
            <?php else: ?><input type="hidden" name="estado" value="vencido"><?php endif; ?>
        </div>
        <div class="actions"><button class="button" type="submit"><?= $editSocio ? 'Guardar cambios' : 'Registrar socio' ?></button><?php if ($editSocio): ?><a class="button button-secondary" href="socios.php">Cancelar</a><?php endif; ?></div>
    </form>
</section>
<?php else: ?>
<div class="alert alert-success" role="status">Perfil de recepción: puedes consultar el directorio y registrar asistencias. Para modificar socios, solicita el cambio al dueño.</div>
<?php endif; ?>

<section class="card" style="margin-top:1rem">
    <h2>Directorio <span class="muted">(<?= count($socios) ?>)</span></h2>
    <form class="filter-bar" method="get" action="socios.php">
        <input aria-label="Buscar socios" name="q" type="search" placeholder="Buscar nombre, correo o teléfono" value="<?= e($query) ?>">
        <select aria-label="Filtrar por estado" name="estado">
            <option value="">Todos los estados</option>
            <?php foreach (['activo', 'vencido', 'inactivo'] as $estado): ?><option value="<?= e($estado) ?>" <?= $estadoFiltro === $estado ? 'selected' : '' ?>><?= e(ucfirst($estado)) ?></option><?php endforeach; ?>
        </select>
        <button class="button button-secondary" type="submit">Buscar</button>
        <?php if ($query !== '' || $estadoFiltro !== ''): ?><a class="button button-secondary" href="socios.php">Limpiar</a><?php endif; ?>
    </form>
    <?php if (!$socios): ?>
        <div class="empty-state">
            <?php if ($totalSocios === 0): ?><h3>Aún no tienes socios registrados</h3><p>Agrega tu primer socio para empezar a gestionar membresías.</p>
            <?php else: ?><h3>No se encontraron resultados para tu búsqueda</h3><p>Prueba con otros términos o elimina los filtros activos.</p><a class="button button-secondary" href="socios.php">Limpiar filtros</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Socio</th><th>Contacto</th><th>Vencimiento</th><th>Estado</th><?php if (is_owner()): ?><th>Acciones</th><?php endif; ?></tr></thead>
            <tbody><?php foreach ($socios as $socio): ?>
                <tr>
                    <td><strong><?= e($socio['nombre']) ?></strong><br><span class="muted"><?= e($socio['email']) ?></span></td>
                    <td><?= e($socio['telefono']) ?></td>
                    <td><?= e($socio['fecha_vencimiento'] ?? 'Sin vigencia') ?></td>
                    <td><span class="badge badge-<?= e($socio['estado']) ?>"><?= e($socio['estado']) ?></span></td>
                    <?php if (is_owner()): ?>
                    <td><div class="table-actions"><a href="socios.php?editar=<?= (int) $socio['id'] ?>">Editar</a><a href="pagos.php?socio_id=<?= (int) $socio['id'] ?>">Renovar</a>
                        <form class="inline-form" method="post" action="socios.php" data-confirm="¿Eliminar este socio y su historial de pagos y asistencias?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $socio['id'] ?>">
                            <button class="button button-danger button-small" type="submit">Eliminar</button>
                        </form>
                    </div></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
