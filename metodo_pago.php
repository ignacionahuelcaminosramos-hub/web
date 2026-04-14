<?php
// metodo_pago.php
session_start();
require_once 'conectar.php';

$usuario_id = $_SESSION['usuario_id'] ?? 0;

if (!$usuario_id) {
    header('Location: login.php');
    exit;
}

// Obtener el último pedido pendiente
$query = "SELECT id, productos, total, direccion FROM pedidos 
          WHERE id_cliente = ? AND (estado_pago = 'pendiente' OR estado_pago = 'pendiente_pago')
          ORDER BY id DESC LIMIT 1";

$stmt = $conexion->prepare($query);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();

$pedido = null;
if ($result->num_rows > 0) {
    $pedido = $result->fetch_assoc();
    $productos = json_decode($pedido['productos'], true);
} else {
    // Si no hay pedido pendiente, redirigir
    header('Location: PaginaDelivery1.php?error=no_pedido');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Métodos de Pago - Rattatuil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Lobster&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(180deg, #000 5%, #222 50%, #000 95%);
            font-family: 'Poppins', sans-serif;
            color: white;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(124, 58, 237, 0.3);
            border-radius: 24px;
            padding: 2rem;
            max-width: 500px;
            margin: 2rem auto;
        }
        .btn-mp {
            background: linear-gradient(135deg, #009EE3, #00A6D9);
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
        }
        .btn-mp:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px #009EE3;
        }
        .btn-mp:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        .volver {
            color: #9ca3af;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 1.5rem;
        }
        .volver:hover {
            color: #7c3aed;
        }
        .resumen-pedido {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>
    <div class="glass-card">
        <h1 class="text-3xl font-bold text-center mb-6" style="font-family: 'Lobster';">Métodos de Pago</h1>
        
        <!-- Resumen del pedido -->
        <div class="resumen-pedido">
            <h2 class="text-xl font-semibold mb-3 text-purple-400">Resumen de tu pedido</h2>
            <div class="space-y-2 mb-3">
                <?php foreach ($productos as $item): ?>
                <div class="flex justify-between text-sm">
                    <span><?php echo htmlspecialchars($item['nombre']); ?></span>
                    <span class="text-purple-300">$<?php echo number_format($item['precio'], 2); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="border-t border-white/10 pt-3 mt-3">
                <div class="flex justify-between font-bold">
                    <span>Total a pagar:</span>
                    <span class="text-purple-400 text-xl">$<?php echo number_format($pedido['total'], 2); ?></span>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">
                📍 Dirección: <?php echo htmlspecialchars($pedido['direccion']); ?>
            </p>
        </div>

        <p class="text-center mb-6 text-gray-300">
            Hacé clic en el botón para ser redirigido a Mercado Pago y pagar de forma segura.
        </p>

        <div class="space-y-4 mb-6">
            <div class="bg-white/5 p-4 rounded-xl">
                <h3 class="font-semibold text-purple-400 mb-2">Aceptamos:</h3>
                <ul class="space-y-2 text-sm">
                    <li class="flex items-center gap-2">
                        <span class="text-green-400">✓</span> Tarjetas de crédito y débito
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-green-400">✓</span> Efectivo (Rapipago, Pago Fácil)
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-green-400">✓</span> Transferencia bancaria
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="text-green-400">✓</span> Mercado Pago Wallet
                    </li>
                </ul>
            </div>
        </div>

        <div class="text-center">
            <form action="procesar_pago.php" method="POST" id="pagoForm">
                <input type="hidden" name="pedido_id" value="<?php echo $pedido['id']; ?>">
                <input type="hidden" name="items" value='<?php echo json_encode($productos); ?>'>
                <input type="hidden" name="direccion" value="<?php echo htmlspecialchars($pedido['direccion']); ?>">
                <input type="hidden" name="total" value="<?php echo $pedido['total']; ?>">
                
                <button type="submit" class="btn-mp" id="pagarBtn">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm-1-13v4h-2v-4h2zm0 6v4h-2v-4h2z"/>
                    </svg>
                    Pagar con Mercado Pago
                </button>
            </form>
        </div>

        <div class="text-center">
            <a href="PaginaDelivery1.php" class="volver">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Volver al inicio
            </a>
        </div>
    </div>

    <script>
    document.getElementById('pagoForm').addEventListener('submit', function(e) {
        const btn = document.getElementById('pagarBtn');
        btn.innerHTML = '⏳ Procesando...';
        btn.disabled = true;
    });
    </script>
</body>
</html>