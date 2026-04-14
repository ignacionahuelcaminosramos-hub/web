<?php
// eliminar_notificacion.php
include __DIR__ . '/conectar.php';
session_start();

header('Content-Type: application/json');

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;

if (empty($session_rol) || $session_rol !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$notificacion_id = intval($input['id'] ?? 0);

if ($notificacion_id > 0) {
    // Eliminar relaciones primero
    $conexion->query("DELETE FROM usuario_notificaciones WHERE notificacion_id = $notificacion_id");
    // Eliminar notificación
    $stmt = $conexion->prepare("DELETE FROM notificaciones WHERE id = ?");
    $stmt->bind_param('i', $notificacion_id);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
}
?>