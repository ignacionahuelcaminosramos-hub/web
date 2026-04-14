<?php
// marcar_notificaciones_leidas.php
include __DIR__ . '/conectar.php';
session_start();

header('Content-Type: application/json');

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
$usuario_id = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!$usuario_id) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$rol = $input['rol'] ?? null;
$todas = $input['todas'] ?? false;

if ($todas) {
    // Marcar todas como leídas (para admins)
    if ($session_rol === 'admin') {
        $conexion->query("UPDATE notificaciones SET leida = 1 WHERE para_rol = 'admin' OR para_rol = 'todos'");
        $conexion->query("UPDATE usuario_notificaciones SET leida = 1, leida_en = NOW() WHERE usuario_id = $usuario_id");
    }
} else {
    // Marcar por rol (para el panel)
    if ($rol) {
        if ($session_rol === 'admin') {
            $conexion->query("UPDATE notificaciones SET leida = 1 WHERE para_rol = '$rol'");
        }
    } else {
        // Marcar todas las del usuario actual
        $conexion->query("UPDATE usuario_notificaciones SET leida = 1, leida_en = NOW() WHERE usuario_id = $usuario_id");
    }
}

echo json_encode(['success' => true]);
?>