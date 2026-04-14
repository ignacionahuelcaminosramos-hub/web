<?php
// obtener_ultimo_pedido.php
session_start();
require_once 'conectar.php';

header('Content-Type: application/json');

$usuario_id = $_SESSION['usuario_id'] ?? 0;

if (!$usuario_id) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

// Obtener el último pedido pendiente del usuario
$query = "SELECT id, productos, total, direccion FROM pedidos 
          WHERE id_cliente = ? AND (estado_pago = 'pendiente' OR estado_pago = 'pendiente_pago')
          ORDER BY id DESC LIMIT 1";

$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $pedido = $result->fetch_assoc();
    
    // Decodificar productos
    $productos = json_decode($pedido['productos'], true);
    
    echo json_encode([
        'success' => true,
        'pedido' => [
            'id' => $pedido['id'],
            'productos' => $productos,
            'total' => $pedido['total'],
            'direccion' => $pedido['direccion']
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'No hay pedidos pendientes']);
}
?>