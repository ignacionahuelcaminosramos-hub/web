<?php
// admin_notificaciones.php
include __DIR__ . '/conectar.php';
session_start();

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
$session_nombre = $_SESSION['user_nombre'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? '';

if (empty($session_rol) || $session_rol !== 'admin') {
    header('Location: login.php');
    exit;
}

// Obtener todas las notificaciones
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$filter = $_GET['filter'] ?? 'todas';
$where = "1=1";
if ($filter === 'no_leidas') {
    $where = "leida = 0";
} elseif ($filter === 'admin') {
    $where = "para_rol = 'admin'";
} elseif ($filter === 'clientes') {
    $where = "para_rol = 'clientes' OR para_rol = 'todos'";
}

$query = "SELECT * FROM notificaciones WHERE $where ORDER BY creada DESC LIMIT $offset, $limit";
$notificaciones = $conexion->query($query);

$total_query = "SELECT COUNT(*) as total FROM notificaciones WHERE $where";
$total_result = $conexion->query($total_query);
$total = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Estadísticas
$stats = [
    'total' => $conexion->query("SELECT COUNT(*) as c FROM notificaciones")->fetch_assoc()['c'],
    'no_leidas' => $conexion->query("SELECT COUNT(*) as c FROM notificaciones WHERE leida = 0")->fetch_assoc()['c'],
    'hoy' => $conexion->query("SELECT COUNT(*) as c FROM notificaciones WHERE DATE(creada) = CURDATE()")->fetch_assoc()['c']
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centro de Notificaciones - Rattatuil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Lobster&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(180deg, #000 5%, #222 50%, #000 95%);
            font-family: 'Poppins', sans-serif;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(0, 0, 0, 0.4));
            border: 1px solid rgba(124, 58, 237, 0.3);
        }
        
        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: background 0.2s ease;
        }
        
        .notification-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .notification-item.unread {
            background: rgba(124, 58, 237, 0.1);
            border-left: 4px solid #7c3aed;
        }
        
        .action-button {
            background: rgba(124, 58, 237, 0.2);
            border: 1px solid rgba(124, 58, 237, 0.4);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .action-button:hover {
            background: rgba(124, 58, 237, 0.4);
            border-color: rgba(124, 58, 237, 0.8);
        }
        
        .filter-active {
            background: rgba(124, 58, 237, 0.4);
            border-color: rgba(124, 58, 237, 0.8);
        }
    </style>
</head>
<body class="text-white">

<!-- HEADER -->
<header class="fixed top-0 left-0 right-0 bg-black/80 backdrop-blur-md px-6 py-4 flex items-center justify-between z-50">
    <div class="flex items-center gap-4">
        <a href="administradores.php" class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-600 to-pink-600 flex items-center justify-center text-2xl font-bold hover:scale-105 transition">
            N
        </a>
        <h1 class="text-3xl font-semibold" style="font-family: 'Lobster';">Centro de Notificaciones</h1>
    </div>
    
    <div class="flex items-center gap-6">
        <a href="admin_productos.php" class="action-button">
            ← Volver a Productos
        </a>
    </div>
</header>

<!-- MAIN CONTENT -->
<main class="pt-24 px-6 pb-8 max-w-7xl mx-auto">
    
    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card rounded-xl p-6">
            <div class="text-sm text-gray-400">Total notificaciones</div>
            <div class="text-3xl font-bold"><?php echo $stats['total']; ?></div>
        </div>
        <div class="stat-card rounded-xl p-6">
            <div class="text-sm text-gray-400">No leídas</div>
            <div class="text-3xl font-bold text-yellow-400"><?php echo $stats['no_leidas']; ?></div>
        </div>
        <div class="stat-card rounded-xl p-6">
            <div class="text-sm text-gray-400">Recibidas hoy</div>
            <div class="text-3xl font-bold text-green-400"><?php echo $stats['hoy']; ?></div>
        </div>
    </div>
    
    <!-- Create Notification -->
    <div class="glass-card p-6 mb-8">
        <h2 class="text-xl font-semibold mb-4">Crear nueva notificación</h2>
        
        <form action="enviar_notificacion.php" method="post" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="tipo" value="manual">
            
            <div>
                <label class="block text-sm font-medium mb-2">Para</label>
                <select name="para_rol" class="w-full">
                    <option value="todos">Todos los usuarios</option>
                    <option value="clientes">Solo clientes</option>
                    <option value="admins">Solo administradores</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Tipo</label>
                <select name="tipo_notificacion">
                    <option value="info">Información</option>
                    <option value="promo">Promoción</option>
                    <option value="alerta">Alerta</option>
                    <option value="success">Éxito</option>
                </select>
            </div>
            
            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-2">Título</label>
                <input type="text" name="titulo" required class="w-full" placeholder="Ej: Nueva promoción disponible">
            </div>
            
            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-2">Mensaje</label>
                <textarea name="mensaje" rows="3" required class="w-full" placeholder="Escribe el mensaje..."></textarea>
            </div>
            
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="action-button px-6 py-2">
                    Enviar notificación
                </button>
            </div>
        </form>
    </div>
    
    <!-- Filters -->
    <div class="flex gap-3 mb-6">
        <a href="?filter=todas" class="action-button <?php echo $filter === 'todas' ? 'filter-active' : ''; ?>">
            Todas
        </a>
        <a href="?filter=no_leidas" class="action-button <?php echo $filter === 'no_leidas' ? 'filter-active' : ''; ?>">
            No leídas
        </a>
        <a href="?filter=admin" class="action-button <?php echo $filter === 'admin' ? 'filter-active' : ''; ?>">
            Para admins
        </a>
        <a href="?filter=clientes" class="action-button <?php echo $filter === 'clientes' ? 'filter-active' : ''; ?>">
            Para clientes
        </a>
        
        <button onclick="marcarTodasLeidas()" class="action-button ml-auto">
            Marcar todas como leídas
        </button>
    </div>
    
    <!-- Notifications List -->
    <div class="glass-card overflow-hidden">
        <?php if ($notificaciones && $notificaciones->num_rows > 0): ?>
            <?php while($n = $notificaciones->fetch_assoc()): ?>
            <div class="notification-item <?php echo $n['leida'] ? '' : 'unread'; ?>" data-id="<?php echo $n['id']; ?>">
                <div class="flex items-start gap-4">
                    <!-- Icono según tipo -->
                    <div class="w-10 h-10 rounded-full 
                        <?php 
                        if ($n['tipo_notificacion'] === 'promo') echo 'bg-green-600/20';
                        elseif ($n['tipo_notificacion'] === 'alerta') echo 'bg-red-600/20';
                        elseif ($n['tipo_notificacion'] === 'success') echo 'bg-blue-600/20';
                        else echo 'bg-purple-600/20';
                        ?>
                        flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 
                            <?php 
                            if ($n['tipo_notificacion'] === 'promo') echo 'text-green-400';
                            elseif ($n['tipo_notificacion'] === 'alerta') echo 'text-red-400';
                            elseif ($n['tipo_notificacion'] === 'success') echo 'text-blue-400';
                            else echo 'text-purple-400';
                            ?>
                        " fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <?php if ($n['tipo_notificacion'] === 'promo'): ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"></path>
                            <?php elseif ($n['tipo_notificacion'] === 'alerta'): ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            <?php elseif ($n['tipo_notificacion'] === 'success'): ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            <?php else: ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            <?php endif; ?>
                        </svg>
                    </div>
                    
                    <!-- Contenido -->
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-1">
                            <span class="font-semibold"><?php echo htmlspecialchars($n['titulo'] ?? 'Notificación'); ?></span>
                            <span class="text-xs px-2 py-1 rounded-full 
                                <?php 
                                if ($n['para_rol'] === 'todos') echo 'bg-purple-600/30';
                                elseif ($n['para_rol'] === 'admins') echo 'bg-blue-600/30';
                                else echo 'bg-green-600/30';
                                ?>
                            ">
                                <?php echo $n['para_rol']; ?>
                            </span>
                        </div>
                        <p class="text-gray-300 mb-2"><?php echo htmlspecialchars($n['mensaje']); ?></p>
                        <div class="flex items-center gap-4 text-xs text-gray-400">
                            <span>📅 <?php echo date('d/m/Y H:i', strtotime($n['creada'])); ?></span>
                            <?php if (!$n['leida']): ?>
                            <button onclick="marcarLeida(<?php echo $n['id']; ?>)" class="text-purple-400 hover:text-purple-300">
                                Marcar como leída
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Acciones -->
                    <div class="flex gap-2">
                        <button onclick="eliminarNotificacion(<?php echo $n['id']; ?>)" 
                                class="text-red-400 hover:text-red-300 p-1">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            
            <!-- Paginación -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center gap-2 p-4">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>" 
                   class="px-3 py-1 rounded-lg <?php echo $i === $page ? 'bg-purple-600' : 'bg-white/10 hover:bg-white/20'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="text-center py-12 text-gray-400">
                No hay notificaciones para mostrar
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function marcarLeida(id) {
    fetch('marcar_notificacion.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({id: id})
    }).then(response => response.json())
      .then(data => {
          if (data.success) {
              const item = document.querySelector(`.notification-item[data-id="${id}"]`);
              if (item) {
                  item.classList.remove('unread');
              }
          }
      });
}

function marcarTodasLeidas() {
    if (confirm('¿Marcar todas las notificaciones como leídas?')) {
        fetch('marcar_notificaciones_leidas.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({todas: true})
        }).then(() => {
            location.reload();
        });
    }
}

function eliminarNotificacion(id) {
    if (confirm('¿Eliminar esta notificación?')) {
        fetch('eliminar_notificacion.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({id: id})
        }).then(() => {
            location.reload();
        });
    }
}
</script>

</body>
</html>