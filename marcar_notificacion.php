<?php
// marcar_notificacion.php
include 'conectar.php';
session_start();

header('Content-Type: application/json');

$usuario_id = $_SESSION['usuario_id'] ?? 0;
$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;

if (!$usuario_id && $session_rol !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$notificacion_id = intval($data['id'] ?? 0);

if ($notificacion_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

// Si es admin, puede marcar cualquier notificación
if ($session_rol === 'admin') {
    $conexion->query("UPDATE notificaciones SET leida = 1 WHERE id = $notificacion_id");
} else {
    // Para usuarios normales, marcar en su tabla personal
    $conexion->query("UPDATE usuario_notificaciones SET leida = 1, leida_en = NOW() WHERE usuario_id = $usuario_id AND notificacion_id = $notificacion_id");
}

echo json_encode(['success' => true]);
?>