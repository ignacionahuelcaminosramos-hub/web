<?php
// actualizar_estado_pedido.php
include __DIR__ . '/conectar.php';
session_start();
date_default_timezone_set('America/Argentina/Buenos_Aires');

header('Content-Type: application/json');

// Asegurar zona horaria de MySQL
$conexion->query("SET time_zone = '-03:00'");

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
if (empty($session_rol) || $session_rol !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$pedido_id = intval($data['id'] ?? 0);
$nuevo_estado = $conexion->real_escape_string($data['estado'] ?? '');

$estados_validos = ['Pendiente', 'En preparación', 'En camino', 'Entregado', 'Cancelado'];

if ($pedido_id <= 0 || !in_array($nuevo_estado, $estados_validos)) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// Obtener información del pedido
$pedido = $conexion->query("SELECT estado, hora_inicio, tiempo_estandar FROM pedidos WHERE id = $pedido_id")->fetch_assoc();

if (!$pedido) {
    echo json_encode(['success' => false, 'message' => 'Pedido no encontrado']);
    exit;
}

// Si el estado cambia a "En preparación" y no tiene hora de inicio, establecerla
if ($nuevo_estado === 'En preparación' && empty($pedido['hora_inicio'])) {
    $conexion->query("UPDATE pedidos SET estado = '$nuevo_estado', hora_inicio = NOW() WHERE id = $pedido_id");
} else {
    $conexion->query("UPDATE pedidos SET estado = '$nuevo_estado' WHERE id = $pedido_id");
}

if ($conexion->affected_rows > 0) {
    // Obtener los nuevos datos para devolver al frontend
    $pedido_actualizado = $conexion->query("SELECT hora_inicio, tiempo_estandar FROM pedidos WHERE id = $pedido_id")->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'hora_inicio' => $pedido_actualizado['hora_inicio'],
        'tiempo_estandar' => $pedido_actualizado['tiempo_estandar']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'No se pudo actualizar']);
}
?>