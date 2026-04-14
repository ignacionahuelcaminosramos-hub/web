<?php
// administradores.php
include __DIR__ . '/conectar.php';
session_start();
date_default_timezone_set('America/Argentina/Buenos_Aires');

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
$session_nombre = $_SESSION['user_nombre'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? '';

if (empty($session_rol) || $session_rol !== 'admin') {
    header('Location: login.php');
    exit;
}

// Asegurar zona horaria de MySQL
$conexion->query("SET time_zone = '-03:00'");

// Función para calcular tiempo restante
function calcularTiempoRestante($hora_inicio, $tiempo_estandar) {
    if (empty($hora_inicio) || $tiempo_estandar <= 0) {
        return '-';
    }
    
    $inicio = strtotime($hora_inicio);
    $fin = $inicio + ($tiempo_estandar * 60);
    $ahora = time();
    
    if ($ahora >= $fin) {
        return '0 min 0 s';
    }
    
    $minutos_restantes = floor(($fin - $ahora) / 60);
    $segundos_restantes = ($fin - $ahora) % 60;
    
    return $minutos_restantes . ' min ' . $segundos_restantes . ' s';
}

// Procesar filtros
$estado_filtro = isset($_GET['estado']) ? $_GET['estado'] : '';
$orden_filtro = isset($_GET['orden']) ? $_GET['orden'] : 'fecha DESC';

// Construir la consulta con filtros
$where = "WHERE 1=1";
if (!empty($estado_filtro)) {
    $estado_filtro_escaped = $conexion->real_escape_string($estado_filtro);
    $where .= " AND p.estado = '$estado_filtro_escaped'";
}

$order_by = "ORDER BY ";
switch ($orden_filtro) {
    case 'fecha ASC':
        $order_by .= "p.fecha ASC";
        break;
    case 'estado':
        $order_by .= "
            CASE 
                WHEN p.estado = 'Pendiente' THEN 1
                WHEN p.estado = 'En preparación' THEN 2
                WHEN p.estado = 'En camino' THEN 3
                ELSE 4
            END,
            p.fecha DESC";
        break;
    case 'fecha DESC':
    default:
        $order_by .= "p.fecha DESC";
        break;
}

// Obtener pedidos con cliente
$pedidos_query = "
    SELECT p.*, 
           COALESCE(u.nombre, CONCAT('Cliente #', p.id_cliente)) as cliente_nombre
    FROM pedidos p 
    LEFT JOIN usuarios u ON p.id_cliente = u.id 
    $where
    $order_by
    LIMIT 50
";
$pedidos = $conexion->query($pedidos_query);

// Estadísticas con todos los estados
$stats = [
    'total' => $conexion->query("SELECT COUNT(*) as total FROM pedidos")->fetch_assoc()['total'],
    'pendientes' => $conexion->query("SELECT COUNT(*) as total FROM pedidos WHERE estado = 'Pendiente'")->fetch_assoc()['total'],
    'preparacion' => $conexion->query("SELECT COUNT(*) as total FROM pedidos WHERE estado = 'En preparación'")->fetch_assoc()['total'],
    'en_camino' => $conexion->query("SELECT COUNT(*) as total FROM pedidos WHERE estado = 'En camino'")->fetch_assoc()['total'],
    'entregados_hoy' => $conexion->query("SELECT COUNT(*) as total FROM pedidos WHERE estado = 'Entregado' AND DATE(fecha) = CURDATE()")->fetch_assoc()['total']
];

// Obtener notificaciones no leídas
$notificaciones_query = "SELECT * FROM notificaciones WHERE para_rol IN ('admin', 'todos') AND leida = 0 ORDER BY creada DESC LIMIT 10";
$notificaciones = $conexion->query($notificaciones_query);
$total_no_leidas = $conexion->query("SELECT COUNT(*) as total FROM notificaciones WHERE para_rol IN ('admin', 'todos') AND leida = 0")->fetch_assoc()['total'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador - Rattatuil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Lobster&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #000000 100%);
            font-family: 'Poppins', sans-serif;
            color: white;
            overflow-x: hidden;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.1), rgba(0, 0, 0, 0.3));
            border: 1px solid rgba(124, 58, 237, 0.2);
            border-radius: 20px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(124, 58, 237, 0.5);
            box-shadow: 0 10px 30px -10px rgba(124, 58, 237, 0.3);
        }
        
        .action-button {
            background: rgba(124, 58, 237, 0.1);
            border: 1px solid rgba(124, 58, 237, 0.3);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .action-button:hover {
            background: rgba(124, 58, 237, 0.2);
            border-color: rgba(124, 58, 237, 0.8);
            transform: scale(1.02);
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 20px;
            margin: 1.5rem 0;
            background: rgba(0, 0, 0, 0.3);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1300px;
        }
        
        th {
            background: rgba(124, 58, 237, 0.2);
            padding: 1rem 1.5rem;
            font-weight: 600;
            text-align: left;
            color: #e0e0e0;
            border-bottom: 2px solid rgba(124, 58, 237, 0.3);
            white-space: nowrap;
        }
        
        td {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
        }
        
        tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
            min-width: 120px;
        }
        
        .status-pendiente {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .status-preparacion {
            background: rgba(124, 58, 237, 0.15);
            color: #c4b5fd;
            border: 1px solid rgba(124, 58, 237, 0.3);
        }
        
        .status-camino {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .status-entregado {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .status-cancelado {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .product-list {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .filter-section {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            border-radius: 9999px;
            padding: 0.25rem 0.5rem;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: 280px;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            padding: 2rem 1rem;
            overflow-y: auto;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        
        .timer {
            font-family: monospace;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .timer-urgente {
            color: #f87171;
            animation: pulse 1s infinite;
        }
        
        .timer-normal {
            color: #fbbf24;
        }
        
        .timer-tranquilo {
            color: #34d399;
        }
        
        .delete-btn {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .delete-btn:hover {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.8);
            color: #ef4444;
            transform: scale(1.05);
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        @media (max-width: 1024px) {
            .sidebar {
                position: static;
                width: 100%;
                border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            }
            
            .main-content {
                margin-left: 0;
            }
        }

        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            z-index: 9999;
            animation: slideIn 0.3s ease;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        }

        .toast-success {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .toast-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            box-shadow: 0 10px 20px -5px rgba(124,58,237,0.4);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(124,58,237,0.6);
        }
        
        select, input {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            color: white;
            outline: none;
            transition: all 0.3s ease;
        }
        
        select:focus, input:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
        }
        
        select option {
            background: #1a1a1a;
            color: white;
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold" style="font-family: 'Lobster';">Rattatuil</h1>
        <p class="text-sm text-gray-400 mt-2">Panel Administrador</p>
    </div>
    
    <div class="flex items-center gap-3 p-4 glass-card mb-6">
        <div class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-600 to-pink-600 flex items-center justify-center text-xl font-bold">
            <?php echo strtoupper(substr($session_nombre, 0, 1)); ?>
        </div>
        <div>
            <div class="font-semibold"><?php echo htmlspecialchars($session_nombre); ?></div>
            <div class="text-xs text-gray-400">Administrador</div>
        </div>
    </div>
    
    <nav class="space-y-2">
        <a href="administradores.php" class="flex items-center gap-3 p-3 rounded-xl bg-purple-600/20 border border-purple-600/40 text-white">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            Dashboard
        </a>
        <a href="admin_productos.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Gestionar Comidas
        </a>
        <a href="admin_usuarios.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            Usuarios
        </a>
        <a href="admin_notificaciones.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition relative">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            Notificaciones
            <?php if ($total_no_leidas > 0): ?>
            <span class="absolute left-20 top-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                <?php echo $total_no_leidas; ?>
            </span>
            <?php endif; ?>
        </a>
        <a href="logout.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-red-600/10 hover:text-red-400 transition mt-8">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
            </svg>
            Salir
        </a>
    </nav>
</div>

<!-- MAIN CONTENT -->
<main class="main-content">

    <!-- STATS CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        <div class="stat-card">
            <p class="text-sm text-gray-400 mb-2">Total Pedidos</p>
            <p class="text-3xl font-bold text-purple-400"><?php echo $stats['total']; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-sm text-gray-400 mb-2">Pendientes</p>
            <p class="text-3xl font-bold text-yellow-400"><?php echo $stats['pendientes']; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-sm text-gray-400 mb-2">En preparación</p>
            <p class="text-3xl font-bold text-purple-400"><?php echo $stats['preparacion']; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-sm text-gray-400 mb-2">En camino</p>
            <p class="text-3xl font-bold text-blue-400"><?php echo $stats['en_camino']; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-sm text-gray-400 mb-2">Entregados hoy</p>
            <p class="text-3xl font-bold text-green-400"><?php echo $stats['entregados_hoy']; ?></p>
        </div>
    </div>

    <!-- FILTROS CORREGIDOS -->
    <div class="glass-card p-6 mb-8">
        <form method="GET" action="administradores.php" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium mb-2 text-gray-400">Filtrar por estado</label>
                <select name="estado" class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2.5 text-white focus:border-purple-500 outline-none">
                    <option value="">Todos los estados</option>
                    <option value="Pendiente" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="En preparación" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'En preparación') ? 'selected' : ''; ?>>En preparación</option>
                    <option value="En camino" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'En camino') ? 'selected' : ''; ?>>En camino</option>
                    <option value="Entregado" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'Entregado') ? 'selected' : ''; ?>>Entregado</option>
                    <option value="Cancelado" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'Cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                </select>
            </div>
            
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium mb-2 text-gray-400">Ordenar por</label>
                <select name="orden" class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2.5 text-white focus:border-purple-500 outline-none">
                    <option value="fecha DESC" <?php echo (!isset($_GET['orden']) || $_GET['orden'] == 'fecha DESC') ? 'selected' : ''; ?>>Más recientes</option>
                    <option value="fecha ASC" <?php echo (isset($_GET['orden']) && $_GET['orden'] == 'fecha ASC') ? 'selected' : ''; ?>>Más antiguos</option>
                    <option value="estado" <?php echo (isset($_GET['orden']) && $_GET['orden'] == 'estado') ? 'selected' : ''; ?>>Por estado</option>
                </select>
            </div>
            
            <div class="flex gap-2">
                <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-white font-medium">
                    Aplicar filtros
                </button>
                <a href="administradores.php" class="bg-white/10 hover:bg-white/20 px-6 py-2.5 rounded-xl text-white font-medium transition">
                    Limpiar
                </a>
            </div>
        </form>
    </div>

    <!-- NOTIFICACIONES -->
    <?php if ($notificaciones && $notificaciones->num_rows > 0): ?>
    <div class="glass-card p-6 mb-6">
        <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            Notificaciones recientes
        </h3>
        <div class="grid gap-3">
            <?php while($notif = $notificaciones->fetch_assoc()): ?>
            <div class="flex items-start gap-3 p-3 bg-white/5 rounded-xl notification-item cursor-pointer hover:bg-white/10 transition" data-notificacion-id="<?php echo $notif['id']; ?>">
                <div class="w-8 h-8 rounded-full bg-purple-600/20 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium"><?php echo htmlspecialchars($notif['titulo']); ?></p>
                    <p class="text-xs text-gray-400"><?php echo htmlspecialchars($notif['mensaje']); ?></p>
                    <p class="text-xs text-gray-500 mt-1"><?php echo date('d/m/Y H:i', strtotime($notif['creada'])); ?></p>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TABLA DE PEDIDOS -->
    <div class="glass-card p-6">
        <h2 class="text-2xl font-semibold mb-6 flex items-center gap-3">
            <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            Pedidos
        </h2>
        
        <div class="table-container">
            <table id="tabla-pedidos">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Dirección</th>
                        <th>Productos</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Tiempo est.</th>
                        <th>Tiempo rest.</th>
                        <th>Acciones</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pedidos && $pedidos->num_rows > 0): ?>
                        <?php while($p = $pedidos->fetch_assoc()): 
                            // Decodificar productos
                            $productos = json_decode($p['productos'], true);
                            if (is_array($productos)) {
                                $nombres = array_column($productos, 'nombre');
                                $productos_lista = implode(', ', $nombres);
                            } else {
                                $productos_lista = $p['productos'];
                            }
                            
                            // Asegurar que tiempo_estandar tenga un valor
                            $tiempo_estandar = intval($p['tiempo_estandar'] ?? 10);
                            $hora_inicio = $p['hora_inicio'] ?? null;
                            $tiempo_restante = calcularTiempoRestante($hora_inicio, $tiempo_estandar);
                            
                            // Clase para el badge de estado
                            $estado_class = '';
                            if ($p['estado'] == 'Pendiente') $estado_class = 'status-pendiente';
                            elseif ($p['estado'] == 'En preparación') $estado_class = 'status-preparacion';
                            elseif ($p['estado'] == 'En camino') $estado_class = 'status-camino';
                            elseif ($p['estado'] == 'Entregado') $estado_class = 'status-entregado';
                            elseif ($p['estado'] == 'Cancelado') $estado_class = 'status-cancelado';
                            
                            // Datos para el temporizador en JS
                            $hora_inicio_ts = !empty($p['hora_inicio']) ? strtotime($p['hora_inicio']) : 0;
                            $tiempo_estandar_seg = $tiempo_estandar * 60;
                        ?>
                        <tr data-id="<?php echo $p['id']; ?>" data-estado="<?php echo $p['estado']; ?>">
                            <td class="font-mono">#<?php echo str_pad($p['id'], 3, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($p['cliente_nombre'] ?? 'Cliente #' . $p['id_cliente']); ?></td>
                            <td class="max-w-[200px] truncate"><?php echo htmlspecialchars($p['direccion']); ?></td>
                            <td class="product-list" title="<?php echo htmlspecialchars($productos_lista); ?>">
                                <?php echo htmlspecialchars(substr($productos_lista, 0, 40)) . (strlen($productos_lista) > 40 ? '...' : ''); ?>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($p['fecha'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $estado_class; ?>">
                                    <?php echo $p['estado']; ?>
                                </span>
                            </td>
                            <td><?php echo $tiempo_estandar; ?> min</td>
                            <td class="timer" 
                                data-inicio="<?php echo $hora_inicio_ts; ?>" 
                                data-duracion="<?php echo $tiempo_estandar_seg; ?>"
                                data-estado="<?php echo $p['estado']; ?>">
                                <?php echo $tiempo_restante; ?>
                            </td>
                            <td>
                                <select class="estado-select bg-black/60 border border-white/10 rounded-lg px-3 py-1.5 text-sm w-32" 
                                        onchange="cambiarEstado(<?php echo $p['id']; ?>, this.value)">
                                    <option value="Pendiente" <?php echo $p['estado'] == 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="En preparación" <?php echo $p['estado'] == 'En preparación' ? 'selected' : ''; ?>>En preparación</option>
                                    <option value="En camino" <?php echo $p['estado'] == 'En camino' ? 'selected' : ''; ?>>En camino</option>
                                    <option value="Entregado" <?php echo $p['estado'] == 'Entregado' ? 'selected' : ''; ?>>Entregado</option>
                                    <option value="Cancelado" <?php echo $p['estado'] == 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </td>
                            <td>
                                <button onclick="eliminarPedido(<?php echo $p['id']; ?>)" 
                                        class="delete-btn p-2 rounded-lg transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-8 text-gray-400">
                                No hay pedidos para mostrar
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
// Variable para controlar el intervalo del temporizador
let timerInterval;

// Función para mostrar notificaciones toast
function mostrarNotificacion(mensaje, tipo) {
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${tipo}`;
    toast.textContent = mensaje;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Función para obtener la clase CSS del estado
function getStatusClass(estado) {
    switch(estado) {
        case 'Pendiente': return 'status-pendiente';
        case 'En preparación': return 'status-preparacion';
        case 'En camino': return 'status-camino';
        case 'Entregado': return 'status-entregado';
        case 'Cancelado': return 'status-cancelado';
        default: return '';
    }
}

// Función para actualizar todos los temporizadores en tiempo real
function actualizarTemporizadores() {
    const ahora = Math.floor(Date.now() / 1000); // Timestamp actual en segundos
    
    document.querySelectorAll('.timer').forEach(td => {
        const inicio = parseInt(td.dataset.inicio) || 0;
        const duracion = parseInt(td.dataset.duracion) || 0;
        const estado = td.dataset.estado;
        
        // Solo actualizar si está en preparación o en camino y tiene datos válidos
        if ((estado !== 'En preparación' && estado !== 'En camino') || inicio === 0 || duracion === 0) {
            return;
        }
        
        const fin = inicio + duracion;
        const restante = fin - ahora;
        
        if (restante <= 0) {
            td.textContent = '0 min 0 s';
            td.classList.add('timer-urgente');
            td.classList.remove('timer-tranquilo', 'timer-normal');
        } else {
            const minutos = Math.floor(restante / 60);
            const segundos = restante % 60;
            td.textContent = minutos + ' min ' + (segundos < 10 ? '0' + segundos : segundos) + ' s';
            
            // Cambiar color según el tiempo restante
            td.classList.remove('timer-tranquilo', 'timer-normal', 'timer-urgente');
            if (restante < 300) { // menos de 5 minutos
                td.classList.add('timer-urgente');
            } else if (restante < 600) { // menos de 10 minutos
                td.classList.add('timer-normal');
            } else {
                td.classList.add('timer-tranquilo');
            }
        }
    });
}

// Iniciar temporizadores al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    console.log('🕒 Iniciando temporizadores en tiempo real...');
    
    // Actualizar inmediatamente
    actualizarTemporizadores();
    
    // Luego cada segundo
    if (timerInterval) clearInterval(timerInterval);
    timerInterval = setInterval(actualizarTemporizadores, 1000);
});

// Función para cambiar estado
function cambiarEstado(pedidoId, nuevoEstado) {
    const select = event.target;
    select.disabled = true;
    
    // Guardar el valor original por si hay error
    const valorOriginal = select.value;
    
    fetch('actualizar_estado_pedido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: pedidoId,
            estado: nuevoEstado
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Error en la respuesta del servidor');
        }
        return response.json();
    })
    .then(data => {
        select.disabled = false;
        
        if (data.success) {
            const fila = document.querySelector(`tr[data-id="${pedidoId}"]`);
            if (fila) {
                fila.dataset.estado = nuevoEstado;
                
                // Actualizar el badge de estado
                const badge = fila.querySelector('.status-badge');
                badge.className = 'status-badge';
                badge.classList.add(getStatusClass(nuevoEstado));
                badge.textContent = nuevoEstado;
                
                // Si es preparación y recibimos datos, actualizar el timer
                if (nuevoEstado === 'En preparación' && data.timestamp_inicio) {
                    const timer = fila.querySelector('.timer');
                    timer.dataset.inicio = data.timestamp_inicio;
                    timer.dataset.estado = nuevoEstado;
                    console.log('✅ Timer actualizado para pedido #' + pedidoId);
                    
                    // Forzar actualización inmediata
                    actualizarTemporizadores();
                }
            }
            
            mostrarNotificacion('Estado actualizado correctamente', 'success');
        } else {
            mostrarNotificacion('Error al actualizar el estado', 'error');
            select.value = valorOriginal;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        select.disabled = false;
        mostrarNotificacion('Error de conexión', 'error');
        select.value = valorOriginal;
    });
}

// Función para eliminar pedido
function eliminarPedido(pedidoId) {
    if (!confirm('¿Estás seguro de eliminar este pedido? Esta acción no se puede deshacer.')) {
        return;
    }
    
    fetch('eliminar_pedido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: pedidoId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const fila = document.querySelector(`tr[data-id="${pedidoId}"]`);
            if (fila) {
                fila.remove();
                mostrarNotificacion('Pedido eliminado correctamente', 'success');
            }
        } else {
            mostrarNotificacion('Error al eliminar el pedido', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Error de conexión', 'error');
    });
}

// Función para aplicar filtros (respaldo por si el formulario no funciona)
function aplicarFiltros() {
    document.querySelector('form').submit();
}

// Limpiar intervalo al salir de la página
window.addEventListener('beforeunload', function() {
    if (timerInterval) {
        clearInterval(timerInterval);
    }
});

// Marcar notificaciones como leídas al hacer clic
document.querySelectorAll('.notification-item').forEach(item => {
    item.addEventListener('click', function() {
        const id = this.dataset.notificacionId;
        fetch('marcar_notificacion.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.style.opacity = '0.5';
            }
        });
    });
});
</script>

</body>
</html>