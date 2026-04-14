<?php
// eliminar_pedido.php
include __DIR__ . '/conectar.php';
session_start();

header('Content-Type: application/json');

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
if (empty($session_rol) || $session_rol !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$pedido_id = intval($data['id'] ?? 0);

if ($pedido_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

$conexion->query("DELETE FROM pedidos WHERE id = $pedido_id");

if ($conexion->affected_rows > 0) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'No se pudo eliminar']);
}
?>