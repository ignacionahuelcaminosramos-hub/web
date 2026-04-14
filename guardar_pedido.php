<?php
// guardar_pedido.php
include 'conectar.php';
session_start();
date_default_timezone_set('America/Argentina/Buenos_Aires');

header('Content-Type: application/json');

// Asegurar zona horaria de MySQL
$conexion->query("SET time_zone = '-03:00'");

$usuario_id = $_SESSION['usuario_id'] ?? null;
if (!$usuario_id) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// Calcular tiempo total de preparación sumando el tiempo de cada producto
$tiempo_total = 0;
$productos_con_detalle = [];

foreach ($data['items'] as $item) {
    // Buscar el tiempo de preparación del producto en la base de datos
    $stmt = $conexion->prepare("SELECT id, tiempo_preparacion FROM productos WHERE nombre = ? LIMIT 1");
    $stmt->bind_param('s', $item['nombre']);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto = $result->fetch_assoc();
    
    $tiempo_producto = intval($producto['tiempo_preparacion'] ?? 10); // 10 minutos por defecto
    $tiempo_total += $tiempo_producto;
    
    // Guardar el producto con todos sus detalles
    $productos_con_detalle[] = [
        'id' => $producto['id'] ?? 0,
        'nombre' => $item['nombre'],
        'precio' => floatval($item['precio']),
        'tiempo' => $tiempo_producto
    ];
}

// Asegurar un mínimo de 5 minutos
$tiempo_total = max(5, $tiempo_total);

$direccion = $conexion->real_escape_string($data['direccion'] ?? '');
$total = floatval($data['total'] ?? 0);
$productos_json = json_encode($productos_con_detalle, JSON_UNESCAPED_UNICODE);

// Insertar el pedido
$stmt = $conexion->prepare("
    INSERT INTO pedidos (id_cliente, direccion, productos, total, tiempo_estandar, fecha) 
    VALUES (?, ?, ?, ?, ?, NOW())
");
$stmt->bind_param('issdi', $usuario_id, $direccion, $productos_json, $total, $tiempo_total);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'pedido_id' => $stmt->insert_id,
        'tiempo_estimado' => $tiempo_total
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al guardar el pedido: ' . $conexion->error]);
}
?>