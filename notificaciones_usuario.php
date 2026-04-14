<?php
// notificaciones_usuario.php
include __DIR__ . '/conectar.php';
session_start();

$usuario_id = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$usuario_nombre = $_SESSION['user_nombre'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? 'Usuario';

if (!$usuario_id) {
    header('Location: login.php');
    exit;
}

// Obtener rol del usuario
$rol_query = $conexion->query("SELECT rol FROM usuarios WHERE id = $usuario_id");
$rol_data = $rol_query->fetch_assoc();
$es_admin = ($rol_data['rol'] ?? 'cliente') === 'admin';

// Obtener notificaciones del usuario
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Combinar notificaciones generales y personales
$query = "
    (SELECT 
        n.id,
        n.titulo,
        n.mensaje,
        n.tipo_notificacion,
        n.creada,
        un.leida,
        'personal' as tipo
    FROM notificaciones n
    JOIN usuario_notificaciones un ON n.id = un.notificacion_id
    WHERE un.usuario_id = $usuario_id)
    
    UNION ALL
    
    (SELECT 
        n.id,
        n.titulo,
        n.mensaje,
        n.tipo_notificacion,
        n.creada,
        n.leida,
        'general' as tipo
    FROM notificaciones n
    WHERE (n.para_rol = 'todos' OR n.para_rol = 'clientes')
    AND n.leida = 0
    AND n.id NOT IN (SELECT notificacion_id FROM usuario_notificaciones WHERE usuario_id = $usuario_id))
    
    ORDER BY creada DESC
    LIMIT $offset, $limit
";

$notificaciones = $conexion->query($query);

// Contar total para paginación
$count_query = "
    SELECT COUNT(*) as total FROM (
        SELECT n.id FROM notificaciones n
        JOIN usuario_notificaciones un ON n.id = un.notificacion_id
        WHERE un.usuario_id = $usuario_id
        UNION ALL
        SELECT n.id FROM notificaciones n
        WHERE (n.para_rol = 'todos' OR n.para_rol = 'clientes')
        AND n.leida = 0
        AND n.id NOT IN (SELECT notificacion_id FROM usuario_notificaciones WHERE usuario_id = $usuario_id)
    ) as combined
";
$count_result = $conexion->query($count_query);
$total = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Notificaciones - Rattatuil</title>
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
        
        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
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
            text-decoration: none;
        }
        
        .action-button:hover {
            background: rgba(124, 58, 237, 0.4);
            border-color: rgba(124, 58, 237, 0.8);
        }
        
        .back-home {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #7c3aed;
            color: white;
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.4);
            transition: all 0.3s ease;
            z-index: 50;
        }
        
        .back-home:hover {
            transform: scale(1.1);
            background: #6d28d9;
        }
    </style>
</head>
<body class="text-white">

<!-- Header -->
<header class="fixed top-0 left-0 right-0 bg-black/80 backdrop-blur-md px-6 py-4 flex items-center justify-between z-40">
    <div class="flex items-center gap-4">
        <a href="PaginaDelivery1.php" class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-600 to-pink-600 flex items-center justify-center text-2xl font-bold hover:scale-105 transition">
            N
        </a>
        <h1 class="text-3xl font-semibold" style="font-family: 'Lobster';">Mis Notificaciones</h1>
    </div>
    
    <div class="flex items-center gap-4">
        <span class="text-sm text-gray-300"><?php echo htmlspecialchars($usuario_nombre); ?></span>
        <a href="PaginaDelivery1.php" class="action-button">
            Volver al Inicio
        </a>
    </div>
</header>

<!-- Main Content -->
<main class="pt-24 px-6 pb-8 max-w-4xl mx-auto">
    
    <!-- Título y acciones -->
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-semibold">Centro de Notificaciones</h2>
        <button onclick="marcarTodasLeidas()" class="action-button">
            Marcar todas como leídas
        </button>
    </div>
    
    <!-- Lista de notificaciones -->
    <div class="glass-card overflow-hidden">
        <?php if ($notificaciones && $notificaciones->num_rows > 0): ?>
            <?php while($n = $notificaciones->fetch_assoc()): 
                $clase_tipo = '';
                $icono = '';
                
                switch($n['tipo_notificacion']) {
                    case 'promo':
                        $clase_tipo = 'bg-green-600/20 text-green-400';
                        $icono = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"></path>';
                        break;
                    case 'alerta':
                        $clase_tipo = 'bg-red-600/20 text-red-400';
                        $icono = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>';
                        break;
                    case 'success':
                        $clase_tipo = 'bg-blue-600/20 text-blue-400';
                        $icono = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>';
                        break;
                    default:
                        $clase_tipo = 'bg-purple-600/20 text-purple-400';
                        $icono = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>';
                }
            ?>
            <div class="notification-item <?php echo $n['leida'] ? '' : 'unread'; ?>" 
                 data-id="<?php echo $n['id']; ?>"
                 onclick="marcarLeida(<?php echo $n['id']; ?>)">
                
                <div class="flex gap-4">
                    <!-- Icono -->
                    <div class="w-12 h-12 rounded-full <?php echo $clase_tipo; ?> flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <?php echo $icono; ?>
                        </svg>
                    </div>
                    
                    <!-- Contenido -->
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-1">
                            <span class="font-semibold text-lg"><?php echo htmlspecialchars($n['titulo']); ?></span>
                            <?php if ($n['tipo'] === 'personal'): ?>
                            <span class="text-xs px-2 py-1 bg-purple-600/30 rounded-full">Personal</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-gray-300 mb-2"><?php echo htmlspecialchars($n['mensaje']); ?></p>
                        <div class="flex items-center gap-4 text-xs text-gray-400">
                            <span>📅 <?php echo date('d/m/Y H:i', strtotime($n['creada'])); ?></span>
                            <?php if (!$n['leida']): ?>
                            <span class="text-purple-400">● Nueva</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            
            <!-- Paginación -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center gap-2 p-4">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" 
                   class="px-3 py-1 rounded-lg <?php echo $i === $page ? 'bg-purple-600' : 'bg-white/10 hover:bg-white/20'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="text-center py-16">
                <svg class="w-24 h-24 mx-auto text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13.5V8.5C20 6.01 17.99 4 15.5 4H8.5C6.01 4 4 6.01 4 8.5v5C4 15.99 6.01 18 8.5 18h7c2.49 0 4.5-2.01 4.5-4.5z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12h.01M12 12h.01M9 12h.01"></path>
                </svg>
                <h3 class="text-xl font-semibold mb-2">No tienes notificaciones</h3>
                <p class="text-gray-400">Cuando recibas notificaciones, aparecerán aquí</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Botón flotante para volver al inicio -->
<a href="PaginaDelivery1.php" class="back-home">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
    </svg>
</a>

<script>
function marcarLeida(id) {
    fetch('marcar_notificacion.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({id: id})
    })
    .then(response => response.json())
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
            body: JSON.stringify({})
        }).then(() => {
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
        });
    }
}

// Auto-refresh cada minuto
setInterval(function() {
    location.reload();
}, 60000);
</script>

</body>
</html>