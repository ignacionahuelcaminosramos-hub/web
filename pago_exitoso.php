<?php
// pago_exitoso.php
session_start();
require_once 'conectar.php';

$payment_id = $_GET['payment_id'] ?? '';
$external_reference = $_GET['external_reference'] ?? '';

// Buscar el pedido
$pedido = null;
if (!empty($external_reference)) {
    $stmt = $conexion->prepare("SELECT * FROM pedidos WHERE external_reference = ?");
    $stmt->bind_param('s', $external_reference);
    $stmt->execute();
    $result = $stmt->get_result();
    $pedido = $result->fetch_assoc();
    
    // Actualizar estado del pedido
    if ($pedido) {
        $stmt2 = $conexion->prepare("UPDATE pedidos SET estado_pago = 'aprobado', mp_payment_id = ? WHERE id = ?");
        $stmt2->bind_param('si', $payment_id, $pedido['id']);
        $stmt2->execute();
        $stmt2->close();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pago Exitoso - Rattatuil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Lobster&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(180deg, #000 5%, #222 50%, #000 95%); color: white; font-family: 'Poppins'; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(124,58,237,0.3); border-radius: 24px; padding: 2.5rem; max-width: 500px; text-align: center; }
        .btn { background: linear-gradient(135deg, #7c3aed, #a855f7); color: white; padding: 12px 30px; border-radius: 50px; text-decoration: none; display: inline-block; margin-top: 1.5rem; }
    </style>
</head>
<body>
    <div class="card">
        <div class="text-6xl mb-4">✅</div>
        <h1 class="text-3xl font-bold mb-4" style="font-family: 'Lobster';">¡Pago Exitoso!</h1>
        <p class="mb-4">Tu pedido ha sido confirmado y está en preparación.</p>
        <?php if ($pedido): ?>
        <div class="bg-white/5 p-4 rounded-xl mb-4">
            <p>Pedido #<?php echo str_pad($pedido['id'], 3, '0', STR_PAD_LEFT); ?></p>
            <p class="text-purple-400">Total: $<?php echo number_format($pedido['total'], 2); ?></p>
        </div>
        <?php endif; ?>
        <a href="PaginaDelivery1.php" class="btn">Volver al inicio</a>
    </div>
</body>
</html>