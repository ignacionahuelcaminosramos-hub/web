<?php
session_start();
include('conectar.php');
date_default_timezone_set('America/Argentina/Buenos_Aires');
$conexion->query("SET time_zone = '-03:00'"); // Argentina UTC-3

$usuario_id = $_SESSION['usuario_id'] ?? null;

// Si no hay usuario en sesión, redirigir al login
if (!$usuario_id) {
    header('Location: login.php');
    exit;
}

// Obtener información del usuario
$stmt = $conexion->prepare("SELECT nombre, email FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Historial de Pedidos - Rattatuil</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Lobster&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<style>
  body { 
    font-family: 'Poppins', sans-serif; 
    background: linear-gradient(180deg, #000 5%, #222 50%, #000 95%);
    min-height: 100vh;
    color: white;
  }
  
  .pedido-card { 
    background: rgba(124, 58, 237, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(124, 58, 237, 0.3);
    color: white; 
    padding: 20px; 
    margin-bottom: 15px; 
    border-radius: 16px; 
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    transition: all 0.3s ease;
  }
  
  .pedido-card:hover {
    transform: translateY(-2px);
    border-color: rgba(124, 58, 237, 0.8);
    box-shadow: 0 12px 25px rgba(124, 58, 237, 0.3);
  }
  
  .pedido-card ul { 
    margin-top: 10px; 
    margin-left: 20px; 
    list-style: disc;
    color: rgba(255,255,255,0.8);
  }
  
  .pedido-card li { 
    margin-bottom: 4px; 
  }
  
  .status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-left: 10px;
  }
  
  .status-pendiente {
    background: rgba(245, 158, 11, 0.2);
    color: #fbbf24;
    border: 1px solid rgba(245, 158, 11, 0.3);
  }
  
  .status-preparacion {
    background: rgba(124, 58, 237, 0.2);
    color: #c4b5fd;
    border: 1px solid rgba(124, 58, 237, 0.3);
  }
  
  .status-camino {
    background: rgba(59, 130, 246, 0.2);
    color: #60a5fa;
    border: 1px solid rgba(59, 130, 246, 0.3);
  }
  
  .status-entregado {
    background: rgba(16, 185, 129, 0.2);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.3);
  }
  
  .status-cancelado {
    background: rgba(239, 68, 68, 0.2);
    color: #f87171;
    border: 1px solid rgba(239, 68, 68, 0.3);
  }
  
  .volver-btn {
    background: rgba(124, 58, 237, 0.2);
    border: 1px solid rgba(124, 58, 237, 0.4);
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
  
  .volver-btn:hover {
    background: rgba(124, 58, 237, 0.4);
    transform: scale(1.02);
  }
</style>
</head>
<body class="p-6">

<div class="max-w-4xl mx-auto">
    
    <div class="flex justify-between items-center mb-8">
        <a href="PaginaDelivery1.php" class="volver-btn">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver
        </a>
        <h1 class="text-4xl font-bold" style="font-family: 'Lobster';">Mi Historial</h1>
        <div class="w-20"></div> <!-- Espaciador -->
    </div>
    
    <div class="mb-6">
        <p class="text-gray-400">Cliente: <span class="text-white font-semibold"><?php echo htmlspecialchars($usuario['nombre'] ?? ''); ?></span></p>
    </div>

<?php
// Obtener pedidos del usuario USANDO id_cliente = usuario_id
$stmt = $conexion->prepare("SELECT id, productos, total, fecha, direccion, estado FROM pedidos WHERE id_cliente = ? ORDER BY fecha DESC");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<div class='text-center py-12 bg-white/5 rounded-xl'>";
    echo "<p class='text-gray-400 text-lg'>No tienes pedidos realizados aún.</p>";
    echo "<a href='PaginaDelivery1.php' class='inline-block mt-4 text-purple-400 hover:text-purple-300'>¡Hacer mi primer pedido!</a>";
    echo "</div>";
} else {
    while ($pedido = $result->fetch_assoc()) {
        $productos = json_decode($pedido['productos'], true);
        
        // Clase para el badge de estado
        $estado_class = '';
        if ($pedido['estado'] == 'Pendiente') $estado_class = 'status-pendiente';
        elseif ($pedido['estado'] == 'En preparación') $estado_class = 'status-preparacion';
        elseif ($pedido['estado'] == 'En camino') $estado_class = 'status-camino';
        elseif ($pedido['estado'] == 'Entregado') $estado_class = 'status-entregado';
        elseif ($pedido['estado'] == 'Cancelado') $estado_class = 'status-cancelado';
        
        // Formatear fecha
        $fecha = date('d/m/Y H:i', strtotime($pedido['fecha']));
        
        echo "<div class='pedido-card'>";
        echo "<div class='flex justify-between items-start mb-3'>";
        echo "<p class='font-semibold text-lg'>Pedido #" . str_pad($pedido['id'], 3, '0', STR_PAD_LEFT) . "</p>";
        echo "<span class='status-badge $estado_class'>{$pedido['estado']}</span>";
        echo "</div>";
        
        echo "<p class='text-sm text-gray-300 mb-2'>Fecha: $fecha</p>";
        echo "<p class='text-sm text-gray-300 mb-3'>Dirección: {$pedido['direccion']}</p>";
        
        echo "<p class='font-medium mt-3 mb-2 text-purple-300'>Productos:</p>";
        echo "<ul class='space-y-1'>";
        if (is_array($productos)) {
            foreach ($productos as $item) {
                $nombre = $item['nombre'] ?? 'Producto';
                $precio = floatval($item['precio'] ?? 0);
                echo "<li class='flex justify-between'>";
                echo "<span>$nombre</span>";
                echo "<span class='text-purple-300'>$" . number_format($precio, 2) . "</span>";
                echo "</li>";
            }
        }
        echo "</ul>";
        
        echo "<div class='mt-4 pt-3 border-t border-white/10 flex justify-between items-center'>";
        echo "<span class='font-medium'>Total:</span>";
        echo "<span class='text-xl font-bold text-purple-400'>$" . number_format($pedido['total'], 2) . "</span>";
        echo "</div>";
        
        echo "</div>";
    }
}

$stmt->close();
$conexion->close();
?>

</div>

</body>
</html>