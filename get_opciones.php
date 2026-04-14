<?php
// get_opciones.php
include 'conectar.php';

$tipo = $_GET['tipo'] ?? '';

// Mapear los tipos a categorías
$categoria_map = [
    'pizzas' => 'pizzas',
    'hamburguesas' => 'hamburguesas',
    'sushi' => 'sushi',
    'pastas' => 'pastas',
    'bebidas' => 'bebidas',
    'postres' => 'postres'
];

$categoria = $categoria_map[$tipo] ?? $tipo;

// Buscar productos por categoría
$stmt = $conexion->prepare("SELECT id, nombre, precio, imagen, descripcion FROM productos WHERE categoria_id = (SELECT id FROM categorias WHERE nombre = ?)");
$stmt->bind_param("s", $categoria);
$stmt->execute();
$result = $stmt->get_result();

$productos = [];
while ($row = $result->fetch_assoc()) {
    // Asegurar que la ruta de la imagen sea correcta
    if (empty($row['imagen']) || !file_exists(__DIR__ . '/' . $row['imagen'])) {
        $row['imagen'] = 'imagenes/default-product.png';
    }
    $productos[] = $row;
}

header('Content-Type: application/json');
echo json_encode($productos);
?>