<?php
// procesar_pago.php - VERSIÓN DEFINITIVA CON URLs SEPARADAS
session_start();
require_once 'conectar.php';
require_once 'vendor/autoload.php';

use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

// Configurar credenciales
MercadoPagoConfig::setAccessToken('APP_USR-2224496556736863-030319-3f369fb149ca03df636aa014456a972d-2967306040');

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre'] ?? 'Cliente';
$usuario_email = $_SESSION['email'] ?? '';

// Verificar que tenemos un email válido
if (empty($usuario_email)) {
    $usuario_email = 'cliente' . $usuario_id . '@example.com';
}

// Obtener datos del pedido
$items_json = $_POST['items'] ?? '';
$direccion = $_POST['direccion'] ?? '';
$total = floatval($_POST['total'] ?? 0);

// Verificar datos
if (empty($items_json)) {
    die("<h2>Error: No hay items en el carrito.</h2><p><a href='PaginaDelivery1.php'>Volver</a></p>");
}

$items_array = json_decode($items_json, true);
if (!is_array($items_array) || count($items_array) == 0) {
    die("<h2>Error: El carrito está vacío.</h2><p><a href='PaginaDelivery1.php'>Volver</a></p>");
}

// Verificar si recibimos pedido_id en lugar de items
$pedido_id = $_POST['pedido_id'] ?? 0;

if ($pedido_id > 0) {
    // Obtener el pedido de la base de datos
    $stmt = $conexion->prepare("SELECT id_cliente, productos, total, direccion FROM pedidos WHERE id = ? AND id_cliente = ?");
    $stmt->bind_param('ii', $pedido_id, $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pedido_data = $result->fetch_assoc();
    
    if ($pedido_data) {
        $items_json = $pedido_data['productos'];
        $direccion = $pedido_data['direccion'];
        $total = $pedido_data['total'];
    } else {
        die("<h2>Error: Pedido no encontrado</h2><p><a href='PaginaDelivery1.php'>Volver</a></p>");
    }
}
// Si no, seguir con el método anterior (por si acaso)
else {
    $items_json = $_POST['items'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $total = floatval($_POST['total'] ?? 0);
}

// Calcular tiempo total de preparación
$tiempo_total = 0;
foreach ($items_array as $item) {
    $tiempo_producto = isset($item['tiempo']) ? intval($item['tiempo']) : 10;
    $tiempo_total += $tiempo_producto;
}
$tiempo_total = max(5, $tiempo_total);

// Crear la lista de items para Mercado Pago
$mp_items = [];
foreach ($items_array as $index => $item) {
    // Limpiar nombre de caracteres especiales
    $nombre_limpio = preg_replace('/[^\w\sáéíóúüñÁÉÍÓÚÜÑ]/u', '', $item['nombre']);
    if (empty($nombre_limpio)) {
        $nombre_limpio = "Producto " . ($index + 1);
    }
    
    $mp_items[] = [
        "title" => $nombre_limpio,
        "quantity" => 1,
        "unit_price" => (float) $item['precio'],
        "currency_id" => "ARS"
    ];
}

// Generar referencia externa única
$external_reference = "PEDIDO-" . $usuario_id . "-" . time();

// Crear la preferencia - URLs SEPARADAS (¡CORREGIDO!)
// Crear la preferencia - URLs SEPARADAS (¡CORREGIDO!)
$client = new PreferenceClient();
$request = [
    "items" => $mp_items,
    "external_reference" => $external_reference,
    "payer" => [
        "email" => $usuario_email
    ],
    "back_urls" => [
        "success" => "http://localhost/proyectodelivery/pago_exitoso.php",
        "failure" => "http://localhost/proyectodelivery/pago_fallido.php",
        "pending" => "http://localhost/proyectodelivery/pago_pendiente.php"
    ],
    // --- LÍNEA ELIMINADA / COMENTADA ---
    // "auto_return" => "approved", // <--- COMENTA O ELIMINA ESTA LÍNEA
    // ---------------------------------
    "statement_descriptor" => "RATTATUIL"
];

// Mostrar datos para debug
echo "<h3>Enviando a Mercado Pago:</h3>";
echo "<pre>";
print_r($request);
echo "</pre>";

try {
    $preference = $client->create($request);
    
    // Guardar el pedido en la base de datos
    $productos_json = json_encode($items_array, JSON_UNESCAPED_UNICODE);
    
    $stmt = $conexion->prepare("INSERT INTO pedidos (id_cliente, direccion, productos, total, tiempo_estandar, mp_preference_id, external_reference, estado_pago, fecha) VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente_pago', NOW())");
    $stmt->bind_param('issdsss', $usuario_id, $direccion, $productos_json, $total, $tiempo_total, $preference->id, $external_reference);
    
    if (!$stmt->execute()) {
        die("Error al guardar en BD: " . $stmt->error);
    }
    
    $pedido_id = $stmt->insert_id;
    $stmt->close();

    // Guardar en sesión
    $_SESSION['ultimo_pedido_id'] = $pedido_id;
    $_SESSION['ultima_preferencia'] = $preference->id;

    // Limpiar carrito de sesión
    unset($_SESSION['carrito_items']);
    unset($_SESSION['carrito_total']);

    // Redirigir a Mercado Pago
    echo "<h3>¡Preferencia creada con éxito!</h3>";
    echo "<p>Redirigiendo a Mercado Pago...</p>";
    echo "<p><a href='" . $preference->init_point . "'>Hacer clic aquí si no redirige automáticamente</a></p>";
    echo "<script>window.location.href = '" . $preference->init_point . "';</script>";
    exit;

} catch (MPApiException $e) {
    // Obtener respuesta detallada del error
    $error_response = $e->getApiResponse();
    $error_content = $error_response->getContent();
    
    echo "<h2 style='color: red;'>Error de Mercado Pago:</h2>";
    echo "<pre>";
    print_r($error_content);
    echo "</pre>";
    
    if (isset($error_content['message'])) {
        echo "<p><strong>Mensaje:</strong> " . $error_content['message'] . "</p>";
    }
    if (isset($error_content['cause'])) {
        echo "<p><strong>Causa:</strong> " . print_r($error_content['cause'], true) . "</p>";
    }
    
    echo "<p><a href='PaginaDelivery1.php'>Volver al inicio</a></p>";
    
    // Guardar en log
    error_log("MP Error: " . print_r($error_content, true));
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error general:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p><a href='PaginaDelivery1.php'>Volver al inicio</a></p>";
    error_log("Error general: " . $e->getMessage());
}
?>