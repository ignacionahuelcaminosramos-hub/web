<?php
// check_notificaciones.php
include __DIR__ . '/conectar.php';
session_start();

header('Content-Type: application/json');

$usuario_id = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;

if (!$usuario_id) {
    echo json_encode(['nuevas' => 0, 'error' => 'No autenticado']);
    exit;
}

$rol = $_GET['rol'] ?? $session_rol;

if ($rol === 'admin') {
    // Para admin: notificaciones generales no leídas
    $result = $conexion->query("SELECT COUNT(*) as nuevas FROM notificaciones WHERE (para_rol = 'admin' OR para_rol = 'todos') AND leida = 0");
    $data = $result->fetch_assoc();
    echo json_encode(['nuevas' => intval($data['nuevas'])]);
} else {
    // Para usuario: notificaciones personales no leídas
    $result = $conexion->query("
        SELECT COUNT(*) as nuevas FROM usuario_notificaciones 
        WHERE usuario_id = $usuario_id AND leida = 0
    ");
    $data = $result->fetch_assoc();
    echo json_encode(['nuevas' => intval($data['nuevas'])]);
}
?>