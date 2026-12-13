<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
if (
    empty($_SESSION['usuario_id'])
    || !filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT)
    || empty($_SESSION['cuenta_id'])
    || !filter_var($_SESSION['cuenta_id'], FILTER_VALIDATE_INT)
) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado'], JSON_UNESCAPED_UNICODE);
    exit;
}
$identityStmt = db()->prepare(
    'SELECT id FROM usuarios
     WHERE id = :cuenta_id AND gym_id = :gym_id AND activo = 1 AND rol = :rol
     LIMIT 1'
);
$identityStmt->execute([
    'cuenta_id' => (int) $_SESSION['cuenta_id'],
    'gym_id' => (int) $_SESSION['usuario_id'],
    'rol' => ($_SESSION['usuario_rol'] ?? '') === 'dueno' ? 'administrador' : 'empleado',
]);
if (!$identityStmt->fetch()) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SESSION['usuario_rol'] ?? '') !== 'dueno') {
    http_response_code(403);
    echo json_encode(['error' => 'Acceso restringido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_GET['action'] ?? '';
if ($action !== 'asistencias_semana') {
    http_response_code(400);
    echo json_encode(['error' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];
$stmt = db()->prepare(
    'SELECT DAYOFWEEK(fecha_hora) AS dia_semana, COUNT(*) AS total
     FROM asistencias
     WHERE gym_id = :gym_id
     GROUP BY DAYOFWEEK(fecha_hora)'
);
$stmt->execute(['gym_id' => $usuarioId]);
$totals = array_fill(1, 7, 0);
foreach ($stmt->fetchAll() as $row) {
    $totals[(int) $row['dia_semana']] = (int) $row['total'];
}
$days = [
    ['dia' => 'Lunes', 'mysql' => 2],
    ['dia' => 'Martes', 'mysql' => 3],
    ['dia' => 'Miércoles', 'mysql' => 4],
    ['dia' => 'Jueves', 'mysql' => 5],
    ['dia' => 'Viernes', 'mysql' => 6],
    ['dia' => 'Sábado', 'mysql' => 7],
    ['dia' => 'Domingo', 'mysql' => 1],
];
$data = [];
foreach ($days as $day) {
    $data[] = ['dia' => $day['dia'], 'total' => $totals[$day['mysql']]];
}
echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
