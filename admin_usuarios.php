<?php
// admin_usuarios.php
include __DIR__ . '/conectar.php';
session_start();

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
$session_nombre = $_SESSION['user_nombre'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? '';

if (empty($session_rol) || $session_rol !== 'admin') {
    header('Location: login.php');
    exit;
}

// Acciones de usuario
$accion = $_GET['accion'] ?? '';
$mensaje = '';

if ($accion === 'cambiar_rol' && isset($_GET['id']) && isset($_GET['rol'])) {
    $id = intval($_GET['id']);
    $nuevo_rol = $_GET['rol'];
    $roles_validos = ['admin', 'cliente'];
    
    if (in_array($nuevo_rol, $roles_validos)) {
        $stmt = $conexion->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
        $stmt->bind_param('si', $nuevo_rol, $id);
        if ($stmt->execute()) {
            $mensaje = "Rol actualizado correctamente";
        }
    }
}

if ($accion === 'eliminar' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    // No permitir eliminar al propio admin
    if ($id != $_SESSION['usuario_id']) {
        $stmt = $conexion->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $mensaje = "Usuario eliminado correctamente";
        }
    } else {
        $mensaje = "No puedes eliminarte a ti mismo";
    }
}

if ($accion === 'bloquear' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conexion->prepare("UPDATE usuarios SET estado = 'bloqueado' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $mensaje = "Usuario bloqueado";
}

if ($accion === 'activar' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conexion->prepare("UPDATE usuarios SET estado = 'activo' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $mensaje = "Usuario activado";
}

// Filtros y búsqueda
$buscar = $_GET['buscar'] ?? '';
$filtro_rol = $_GET['filtro_rol'] ?? '';
$order_by = $_GET['order_by'] ?? 'id DESC';

$allowed_order = ['id DESC', 'id ASC', 'nombre ASC', 'nombre DESC', 'email ASC', 'email DESC', 'fecha_registro DESC', 'fecha_registro ASC'];
if (!in_array($order_by, $allowed_order)) {
    $order_by = 'id DESC';
}

// Construir query
$query = "SELECT * FROM usuarios WHERE 1=1";

if (!empty($buscar)) {
    $buscar_escaped = $conexion->real_escape_string($buscar);
    $query .= " AND (nombre LIKE '%$buscar_escaped%' OR email LIKE '%$buscar_escaped%')";
}

if (!empty($filtro_rol)) {
    $filtro_rol_escaped = $conexion->real_escape_string($filtro_rol);
    $query .= " AND rol = '$filtro_rol_escaped'";
}

$query .= " ORDER BY $order_by";
$res = $conexion->query($query);

// Estadísticas
$stats = [
    'total' => $conexion->query("SELECT COUNT(*) as c FROM usuarios")->fetch_assoc()['c'],
    'admins' => $conexion->query("SELECT COUNT(*) as c FROM usuarios WHERE rol = 'admin'")->fetch_assoc()['c'],
    'clientes' => $conexion->query("SELECT COUNT(*) as c FROM usuarios WHERE rol = 'cliente' OR rol IS NULL")->fetch_assoc()['c'],
    'bloqueados' => $conexion->query("SELECT COUNT(*) as c FROM usuarios WHERE estado = 'bloqueado'")->fetch_assoc()['c'],
    'nuevos_hoy' => $conexion->query("SELECT COUNT(*) as c FROM usuarios WHERE DATE(fecha_registro) = CURDATE()")->fetch_assoc()['c']
];

// Obtener notificaciones no leídas
$notificaciones_query = "SELECT * FROM notificaciones WHERE para_rol = 'admin' AND leida = 0 ORDER BY creada DESC LIMIT 5";
$notificaciones = $conexion->query($notificaciones_query);
$total_no_leidas = $conexion->query("SELECT COUNT(*) as total FROM notificaciones WHERE para_rol = 'admin' AND leida = 0")->fetch_assoc()['total'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Usuarios - Rattatuil</title>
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
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(124, 58, 237, 0.8);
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
        
        .table-container {
            overflow-x: auto;
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: rgba(124, 58, 237, 0.3);
            color: white;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.9);
        }
        
        tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-admin {
            background: rgba(124, 58, 237, 0.3);
            color: #c4b5fd;
            border: 1px solid rgba(124, 58, 237, 0.5);
        }
        
        .badge-cliente {
            background: rgba(34, 197, 94, 0.3);
            color: #86efac;
            border: 1px solid rgba(34, 197, 94, 0.5);
        }
        
        .badge-activo {
            background: rgba(34, 197, 94, 0.3);
            color: #86efac;
        }
        
        .badge-bloqueado {
            background: rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 9999px;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            min-width: 20px;
            text-align: center;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(124, 58, 237, 0.5);
        }
        
        input, select {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            outline: none;
        }
        
        input:focus, select:focus {
            border-color: rgba(124, 58, 237, 0.8);
        }
        
        select option {
            background: #222;
            color: white;
        }
    </style>
</head>
<body class="text-white">

<!-- HEADER -->
<header class="fixed top-0 left-0 right-0 bg-black/80 backdrop-blur-md px-6 py-4 flex items-center justify-between z-50">
    <div class="flex items-center gap-4">
        <a href="administradores.php" class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-600 to-pink-600 flex items-center justify-center text-2xl font-bold hover:scale-105 transition">
            U
        </a>
        <h1 class="text-3xl font-semibold" style="font-family: 'Lobster';">Gestionar Usuarios</h1>
    </div>
    
    <div class="flex items-center gap-6">
        <!-- Notificaciones -->
        <div class="relative" id="notifications-container">
            <button id="notifications-btn" class="relative p-2 hover:bg-white/10 rounded-lg transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                </svg>
                <?php if ($total_no_leidas > 0): ?>
                <span class="notification-badge"><?php echo $total_no_leidas; ?></span>
                <?php endif; ?>
            </button>
            
            <!-- Panel de notificaciones -->
            <div id="notifications-panel" class="absolute right-0 mt-2 w-80 glass-card hidden z-50">
                <div class="p-4 border-b border-white/10">
                    <h3 class="font-semibold">Notificaciones</h3>
                </div>
                <div class="max-h-96 overflow-y-auto" id="notifications-list">
                    <?php if ($notificaciones && $notificaciones->num_rows > 0): ?>
                        <?php while($notif = $notificaciones->fetch_assoc()): ?>
                        <div class="notification-item p-3 border-b border-white/10 <?php echo $notif['leida'] ? '' : 'unread'; ?>" data-id="<?php echo $notif['id']; ?>">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-purple-600/20 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm"><?php echo htmlspecialchars($notif['mensaje']); ?></p>
                                    <p class="text-xs text-gray-400 mt-1"><?php echo date('d/m/Y H:i', strtotime($notif['creada'])); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-gray-400">
                            No hay notificaciones
                        </div>
                    <?php endif; ?>
                </div>
                <div class="p-3 border-t border-white/10 text-center">
                    <a href="admin_notificaciones.php" class="text-sm text-purple-400 hover:text-purple-300">Ver todas</a>
                </div>
            </div>
        </div>
        
        <div class="flex items-center gap-3">
            <div class="text-right">
                <div class="font-semibold"><?php echo htmlspecialchars($session_nombre); ?></div>
                <div class="text-sm text-gray-400">Administrador</div>
            </div>
            <div class="w-10 h-10 rounded-full bg-gradient-to-r from-purple-600 to-pink-600"></div>
        </div>
    </div>
</header>

<!-- MAIN CONTENT -->
<main class="pt-24 px-6 pb-8 max-w-7xl mx-auto">
    
    <?php if ($mensaje): ?>
    <div class="bg-green-600/20 border border-green-600/40 text-green-400 px-4 py-3 rounded-lg mb-6">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
    <?php endif; ?>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        <div class="stat-card rounded-xl p-4">
            <div class="text-sm text-gray-400">Total Usuarios</div>
            <div class="text-2xl font-bold"><?php echo $stats['total']; ?></div>
        </div>
        <div class="stat-card rounded-xl p-4">
            <div class="text-sm text-gray-400">Administradores</div>
            <div class="text-2xl font-bold text-purple-400"><?php echo $stats['admins']; ?></div>
        </div>
        <div class="stat-card rounded-xl p-4">
            <div class="text-sm text-gray-400">Clientes</div>
            <div class="text-2xl font-bold text-green-400"><?php echo $stats['clientes']; ?></div>
        </div>
        <div class="stat-card rounded-xl p-4">
            <div class="text-sm text-gray-400">Bloqueados</div>
            <div class="text-2xl font-bold text-red-400"><?php echo $stats['bloqueados']; ?></div>
        </div>
        <div class="stat-card rounded-xl p-4">
            <div class="text-sm text-gray-400">Nuevos hoy</div>
            <div class="text-2xl font-bold text-yellow-400"><?php echo $stats['nuevos_hoy']; ?></div>
        </div>
    </div>
    
    <!-- Navigation -->
    <div class="flex gap-4 mb-8">
        <a href="administradores.php" class="action-button flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver al Panel
        </a>
        <a href="admin_notificaciones.php" class="action-button flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            Notificaciones
        </a>
        <a href="admin_productos.php" class="action-button flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Productos
        </a>
    </div>
    
    <!-- Filters -->
    <div class="glass-card p-6 mb-8">
        <form method="get" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium mb-2">Buscar</label>
                <input type="text" name="buscar" placeholder="Nombre o email..." value="<?php echo htmlspecialchars($buscar); ?>">
            </div>
            
            <div class="w-48">
                <label class="block text-sm font-medium mb-2">Rol</label>
                <select name="filtro_rol">
                    <option value="">Todos</option>
                    <option value="admin" <?php echo $filtro_rol === 'admin' ? 'selected' : ''; ?>>Administradores</option>
                    <option value="cliente" <?php echo $filtro_rol === 'cliente' ? 'selected' : ''; ?>>Clientes</option>
                </select>
            </div>
            
            <div class="w-48">
                <label class="block text-sm font-medium mb-2">Ordenar por</label>
                <select name="order_by">
                    <option value="id DESC" <?php echo $order_by === 'id DESC' ? 'selected' : ''; ?>>Más recientes</option>
                    <option value="id ASC" <?php echo $order_by === 'id ASC' ? 'selected' : ''; ?>>Más antiguos</option>
                    <option value="nombre ASC" <?php echo $order_by === 'nombre ASC' ? 'selected' : ''; ?>>Nombre (A-Z)</option>
                    <option value="nombre DESC" <?php echo $order_by === 'nombre DESC' ? 'selected' : ''; ?>>Nombre (Z-A)</option>
                    <option value="email ASC" <?php echo $order_by === 'email ASC' ? 'selected' : ''; ?>>Email (A-Z)</option>
                </select>
            </div>
            
            <div class="flex gap-2">
                <button type="submit" class="action-button">Aplicar filtros</button>
                <a href="admin_usuarios.php" class="action-button">Limpiar</a>
            </div>
        </form>
    </div>
    
    <!-- Users Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Registro</th>
                    <th>Última conexión</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res && $res->num_rows > 0): ?>
                    <?php while($user = $res->fetch_assoc()): 
                        $es_admin = ($user['rol'] ?? 'cliente') === 'admin';
                        $estado = $user['estado'] ?? 'activo';
                        $foto = $user['foto_perfil'] ?? 'imagenes/fotoperfil.png';
                    ?>
                    <tr>
                        <td class="font-mono">#<?php echo str_pad($user['id'], 3, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="<?php echo htmlspecialchars($foto); ?>" 
                                     class="avatar"
                                     onerror="this.src='imagenes/fotoperfil.png'">
                                <div>
                                    <div class="font-medium"><?php echo htmlspecialchars($user['nombre'] ?? 'Sin nombre'); ?></div>
                                    <div class="text-xs text-gray-400">ID: <?php echo $user['id']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="badge <?php echo $es_admin ? 'badge-admin' : 'badge-cliente'; ?>">
                                <?php echo $es_admin ? 'Administrador' : 'Cliente'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $estado === 'activo' ? 'badge-activo' : 'badge-bloqueado'; ?>">
                                <?php echo ucfirst($estado); ?>
                            </span>
                        </td>
                        <td>
                            <div><?php echo date('d/m/Y', strtotime($user['fecha_registro'] ?? $user['creado'] ?? 'now')); ?></div>
                            <div class="text-xs text-gray-400"><?php echo date('H:i', strtotime($user['fecha_registro'] ?? $user['creado'] ?? 'now')); ?></div>
                        </td>
                        <td>
                            <?php if (!empty($user['ultima_conexion'])): ?>
                                <div><?php echo date('d/m/Y', strtotime($user['ultima_conexion'])); ?></div>
                                <div class="text-xs text-gray-400"><?php echo date('H:i', strtotime($user['ultima_conexion'])); ?></div>
                            <?php else: ?>
                                <span class="text-gray-500">Nunca</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex flex-col gap-2 min-w-[150px]">
                                <?php if ($user['id'] != $_SESSION['usuario_id']): ?>
                                    <div class="flex gap-2">
                                        <select onchange="cambiarRol(<?php echo $user['id']; ?>, this.value)" class="text-sm flex-1">
                                            <option value="cliente" <?php echo !$es_admin ? 'selected' : ''; ?>>Cliente</option>
                                            <option value="admin" <?php echo $es_admin ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                        
                                        <?php if ($estado === 'activo'): ?>
                                        <button onclick="bloquearUsuario(<?php echo $user['id']; ?>)" 
                                                class="bg-yellow-600/20 border border-yellow-600/40 text-yellow-400 px-2 py-1 rounded-lg hover:bg-yellow-600/40 transition text-sm">
                                            🔒
                                        </button>
                                        <?php else: ?>
                                        <button onclick="activarUsuario(<?php echo $user['id']; ?>)" 
                                                class="bg-green-600/20 border border-green-600/40 text-green-400 px-2 py-1 rounded-lg hover:bg-green-600/40 transition text-sm">
                                            ✅
                                        </button>
                                        <?php endif; ?>
                                        
                                        <button onclick="eliminarUsuario(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nombre']); ?>')" 
                                                class="bg-red-600/20 border border-red-600/40 text-red-400 px-2 py-1 rounded-lg hover:bg-red-600/40 transition text-sm">
                                            🗑️
                                        </button>
                                    </div>
                                    
                                    <button onclick="notificarUsuario(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nombre']); ?>')"
                                            class="bg-blue-600/20 border border-blue-600/40 text-blue-400 px-2 py-1 rounded-lg hover:bg-blue-600/40 transition text-sm w-full">
                                        Enviar notificación
                                    </button>
                                <?php else: ?>
                                    <span class="text-sm text-gray-400">Tu cuenta</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-8 text-gray-400">
                            No hay usuarios para mostrar
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Paginación simple -->
    <?php if ($res && $res->num_rows > 20): ?>
    <div class="mt-6 flex justify-center gap-2">
        <button class="px-4 py-2 bg-white/5 rounded-lg hover:bg-white/10 transition">Anterior</button>
        <button class="px-4 py-2 bg-purple-600 rounded-lg">1</button>
        <button class="px-4 py-2 bg-white/5 rounded-lg hover:bg-white/10 transition">2</button>
        <button class="px-4 py-2 bg-white/5 rounded-lg hover:bg-white/10 transition">3</button>
        <button class="px-4 py-2 bg-white/5 rounded-lg hover:bg-white/10 transition">Siguiente</button>
    </div>
    <?php endif; ?>
    
</main>

<!-- Modal para enviar notificaciones -->
<div id="notification-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center hidden z-50">
    <div class="glass-card p-6 max-w-md w-full">
        <h3 class="text-xl font-semibold mb-4" id="modal-title">Enviar notificación</h3>
        
        <form id="notification-form" action="enviar_notificacion.php" method="post">
            <input type="hidden" name="usuario_id" id="modal-usuario-id">
            <input type="hidden" name="tipo" value="usuario">
            <input type="hidden" name="para_rol" value="usuario_especifico">
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Título</label>
                <input type="text" name="titulo" required placeholder="Ej: Mensaje para el usuario" id="modal-titulo">
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Mensaje</label>
                <textarea name="mensaje" rows="3" required placeholder="Escribe el mensaje..." id="modal-mensaje"></textarea>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Tipo</label>
                <select name="tipo_notificacion">
                    <option value="info">Información</option>
                    <option value="promo">Promoción</option>
                    <option value="alerta">Alerta</option>
                    <option value="success">Éxito</option>
                </select>
            </div>
            
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeNotificationModal()" 
                        class="px-4 py-2 bg-white/10 rounded-lg hover:bg-white/20 transition">
                    Cancelar
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-purple-600 rounded-lg hover:bg-purple-700 transition">
                    Enviar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Notificaciones panel
const notificationsBtn = document.getElementById('notifications-btn');
const notificationsPanel = document.getElementById('notifications-panel');

if (notificationsBtn) {
    notificationsBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        notificationsPanel.classList.toggle('hidden');
    });
}

document.addEventListener('click', function() {
    if (notificationsPanel && !notificationsPanel.classList.contains('hidden')) {
        notificationsPanel.classList.add('hidden');
    }
});

if (notificationsPanel) {
    notificationsPanel.addEventListener('click', function(e) {
        e.stopPropagation();
    });
}

// Funciones para acciones de usuario
function cambiarRol(userId, nuevoRol) {
    if (confirm('¿Cambiar el rol de este usuario?')) {
        window.location.href = `admin_usuarios.php?accion=cambiar_rol&id=${userId}&rol=${nuevoRol}`;
    }
}

function bloquearUsuario(userId) {
    if (confirm('¿Bloquear este usuario?')) {
        window.location.href = `admin_usuarios.php?accion=bloquear&id=${userId}`;
    }
}

function activarUsuario(userId) {
    if (confirm('¿Activar este usuario?')) {
        window.location.href = `admin_usuarios.php?accion=activar&id=${userId}`;
    }
}

function eliminarUsuario(userId, nombre) {
    if (confirm(`¿Eliminar permanentemente a ${nombre}?`)) {
        window.location.href = `admin_usuarios.php?accion=eliminar&id=${userId}`;
    }
}

function notificarUsuario(userId, nombre) {
    document.getElementById('modal-usuario-id').value = userId;
    document.getElementById('modal-title').textContent = `Notificar a: ${nombre}`;
    document.getElementById('modal-titulo').value = `Mensaje para ${nombre}`;
    document.getElementById('modal-mensaje').value = '';
    document.getElementById('notification-modal').classList.remove('hidden');
}

function closeNotificationModal() {
    document.getElementById('notification-modal').classList.add('hidden');
}

// Cerrar modal con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeNotificationModal();
    }
});
</script>

</body>
</html>