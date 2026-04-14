<?php
// admin_productos.php
include __DIR__ . '/conectar.php';
session_start();

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
$session_nombre = $_SESSION['user_nombre'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? '';

if (empty($session_rol) || $session_rol !== 'admin') {
    header('Location: login.php');
    exit;
}

// Obtener categorías para los selectores
$categorias = $conexion->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY orden ASC, nombre ASC");

// Obtener productos
$res = $conexion->query("SELECT p.*, c.nombre as categoria_nombre 
                         FROM productos p 
                         LEFT JOIN categorias c ON p.categoria_id = c.id 
                         ORDER BY p.id DESC");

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
    <title>Gestionar Productos - Rattatuil</title>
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
        
        .product-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.1), rgba(0, 0, 0, 0.4));
            border: 1px solid rgba(124, 58, 237, 0.2);
            transition: all 0.3s ease;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            border-color: rgba(124, 58, 237, 0.8);
            box-shadow: 0 10px 30px -10px rgba(124, 58, 237, 0.5);
        }
        
        .action-button {
            background: rgba(124, 58, 237, 0.2);
            border: 1px solid rgba(124, 58, 237, 0.4);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .action-button:hover {
            background: rgba(124, 58, 237, 0.4);
            border-color: rgba(124, 58, 237, 0.8);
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
        
        .notification-item {
            transition: background 0.2s ease;
        }
        
        .notification-item:hover {
            background: rgba(124, 58, 237, 0.2);
        }
        
        .notification-item.unread {
            background: rgba(124, 58, 237, 0.1);
            border-left: 3px solid #7c3aed;
        }
        
        input, textarea, select {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            outline: none;
            width: 100%;
        }
        
        input:focus, textarea:focus, select:focus {
            border-color: rgba(124, 58, 237, 0.8);
        }
        
        .image-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 0.5rem;
            border: 2px solid rgba(124, 58, 237, 0.3);
        }
        
        .category-badge {
            background: rgba(124, 58, 237, 0.2);
            color: #c4b5fd;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            display: inline-block;
        }
    </style>
</head>
<body class="text-white">

<!-- HEADER -->
<header class="fixed top-0 left-0 right-0 bg-black/80 backdrop-blur-md px-6 py-4 flex items-center justify-between z-50">
    <div class="flex items-center gap-4">
        <a href="administradores.php" class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-600 to-pink-600 flex items-center justify-center text-2xl font-bold hover:scale-105 transition">
            P
        </a>
        <h1 class="text-3xl font-semibold" style="font-family: 'Lobster';">Gestionar Productos</h1>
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
    
    <!-- Navigation -->
    <div class="flex flex-wrap gap-4 mb-8">
        <a href="administradores.php" class="action-button">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver al Panel
        </a>
        <a href="admin_categorias.php" class="action-button">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l5 5a2 2 0 01.586 1.414V19a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"></path>
            </svg>
            Gestionar Categorías
        </a>
        <a href="admin_notificaciones.php" class="action-button">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            Notificaciones
        </a>
    </div>
    
    <!-- Add Product Form -->
    <div class="glass-card p-6 mb-8">
        <h2 class="text-2xl font-semibold mb-6 flex items-center gap-3">
            <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Agregar Nuevo Producto
        </h2>
        
        <form action="admin_product_action.php" method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <input type="hidden" name="accion" value="agregar">
            
            <div>
                <label class="block text-sm font-medium mb-2">Nombre del producto</label>
                <input type="text" name="nombre" required placeholder="Ej: Pizza Margherita">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Precio ($)</label>
                <input type="number" name="precio" step="0.01" required placeholder="0.00">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Tiempo de preparación (minutos)</label>
                <input type="number" name="tiempo_preparacion" step="1" required value="10" min="1">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Categoría</label>
                <select name="categoria_id" required>
                    <option value="">Seleccionar categoría</option>
                    <?php 
                    $categorias->data_seek(0);
                    while($cat = $categorias->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $cat['id']; ?>">
                        <?php echo htmlspecialchars($cat['nombre']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-2">Descripción</label>
                <textarea name="descripcion" rows="3" placeholder="Descripción del producto..."></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Imagen del producto</label>
                <input type="file" name="imagen" accept="image/*" id="product-image-input">
                <div class="mt-2" id="image-preview-container"></div>
            </div>
            
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="action-button px-6 py-3">
                    Agregar Producto
                </button>
            </div>
        </form>
    </div>
    
    <!-- Products List -->
    <div class="glass-card p-6">
        <h2 class="text-2xl font-semibold mb-6 flex items-center gap-3">
            <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
            Lista de Productos
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if ($res && $res->num_rows > 0): ?>
                <?php while($p = $res->fetch_assoc()): 
                    $categorias->data_seek(0);
                ?>
                <div class="product-card rounded-xl p-4">
                    <div class="relative mb-4">
                        <?php if(!empty($p['imagen'])): ?>
                        <img src="<?php echo htmlspecialchars($p['imagen']); ?>" 
                             class="w-full h-48 object-cover rounded-lg" 
                             alt="<?php echo htmlspecialchars($p['nombre']); ?>"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23999\' stroke-width=\'1\'%3E%3Crect x=\'2\' y=\'2\' width=\'20\' height=\'20\' rx=\'2.18\'/%3E%3Cline x1=\'18\' y1=\'2\' x2=\'18\' y2=\'22\'/%3E%3Cline x1=\'6\' y1=\'2\' x2=\'6\' y2=\'22\'/%3E%3C/svg%3E'">
                        <?php else: ?>
                        <div class="w-full h-48 bg-gradient-to-br from-purple-900/50 to-pink-900/50 rounded-lg flex items-center justify-center">
                            <svg class="w-16 h-16 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <?php endif; ?>
                        
                        <span class="absolute top-2 right-2 bg-purple-600 text-white px-2 py-1 rounded-full text-xs">
                            ID: #<?php echo str_pad($p['id'], 3, '0', STR_PAD_LEFT); ?>
                        </span>
                    </div>
                    
                    <h3 class="text-xl font-semibold mb-2"><?php echo htmlspecialchars($p['nombre']); ?></h3>
                    
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-2xl font-bold text-purple-400">$<?php echo number_format($p['precio'], 2); ?></span>
                        <span class="text-sm bg-white/10 px-3 py-1 rounded-full">
                            ⏱️ <?php echo intval($p['tiempo_preparacion'] ?? 10); ?> min
                        </span>
                    </div>
                    
                    <?php if(!empty($p['categoria_nombre'])): ?>
                    <div class="mb-3">
                        <span class="category-badge">
                            <?php echo htmlspecialchars($p['categoria_nombre']); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($p['descripcion'])): ?>
                    <p class="text-sm text-gray-400 mb-4"><?php echo htmlspecialchars($p['descripcion']); ?></p>
                    <?php endif; ?>
                    
                    <!-- Edit Form -->
                    <form action="admin_product_action.php" method="post" enctype="multipart/form-data" class="space-y-3">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                        
                        <input type="text" name="nombre" value="<?php echo htmlspecialchars($p['nombre']); ?>" 
                               class="text-sm" placeholder="Nombre">
                        
                        <div class="flex gap-2">
                            <input type="number" name="precio" step="0.01" value="<?php echo $p['precio']; ?>" 
                                   class="text-sm flex-1" placeholder="Precio">
                            <input type="number" name="tiempo_preparacion" value="<?php echo intval($p['tiempo_preparacion'] ?? 10); ?>" 
                                   class="text-sm w-20" placeholder="min">
                        </div>
                        
                        <select name="categoria_id" class="text-sm">
                            <option value="">Sin categoría</option>
                            <?php 
                            $categorias->data_seek(0);
                            while($cat = $categorias->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                <?php echo ($cat['id'] == $p['categoria_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nombre']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <textarea name="descripcion" rows="2" class="text-sm" 
                                  placeholder="Descripción"><?php echo htmlspecialchars($p['descripcion'] ?? ''); ?></textarea>
                        
                        <input type="file" name="imagen" accept="image/*" class="text-sm">
                        
                        <div class="flex gap-2">
                            <button type="submit" class="action-button text-sm flex-1">
                                Guardar cambios
                            </button>
                            
                            <button type="button" onclick="showNotificationModal(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['nombre']); ?>')"
                                    class="bg-blue-600/20 border border-blue-600/40 text-blue-400 px-3 py-1 rounded-lg hover:bg-blue-600/40 transition text-sm">
                                Notificar
                            </button>
                        </div>
                    </form>
                    
                    <!-- Delete Form -->
                    <form action="admin_product_action.php" method="post" class="mt-2" 
                          onsubmit="return confirm('¿Eliminar permanentemente <?php echo htmlspecialchars($p['nombre']); ?>?')">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                        <button type="submit" class="w-full bg-red-600/20 border border-red-600/40 text-red-400 px-3 py-2 rounded-lg hover:bg-red-600/40 transition text-sm">
                            Eliminar producto
                        </button>
                    </form>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-3 text-center py-12 text-gray-400">
                    No hay productos para mostrar
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modal para enviar notificaciones -->
<div id="notification-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center hidden z-50">
    <div class="glass-card p-6 max-w-md w-full">
        <h3 class="text-xl font-semibold mb-4" id="modal-title">Enviar notificación</h3>
        
        <form id="notification-form" action="enviar_notificacion.php" method="post">
            <input type="hidden" name="producto_id" id="modal-producto-id">
            <input type="hidden" name="tipo" value="producto">
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Para:</label>
                <select name="para_rol" class="w-full">
                    <option value="todos">Todos los usuarios</option>
                    <option value="clientes">Solo clientes</option>
                    <option value="admins">Solo administradores</option>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Título</label>
                <input type="text" name="titulo" required placeholder="Ej: Nueva promoción" id="modal-titulo">
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Mensaje</label>
                <textarea name="mensaje" rows="3" required placeholder="Escribe el mensaje..." id="modal-mensaje"></textarea>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Tipo de notificación</label>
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
// Previsualización de imagen
document.getElementById('product-image-input')?.addEventListener('change', function(e) {
    const preview = document.getElementById('image-preview-container');
    preview.innerHTML = '';
    
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'image-preview';
            preview.appendChild(img);
        }
        reader.readAsDataURL(this.files[0]);
    }
});

// Notificaciones panel
const notificationsBtn = document.getElementById('notifications-btn');
const notificationsPanel = document.getElementById('notifications-panel');

if (notificationsBtn) {
    notificationsBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        notificationsPanel.classList.toggle('hidden');
        
        // Marcar como leídas cuando se abre el panel
        if (!notificationsPanel.classList.contains('hidden')) {
            fetch('marcar_notificaciones_leidas.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({rol: 'admin'})
            }).then(() => {
                const badge = notificationsBtn.querySelector('.notification-badge');
                if (badge) badge.remove();
            });
        }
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

// Modal de notificaciones
function showNotificationModal(productId, productName) {
    document.getElementById('modal-producto-id').value = productId;
    document.getElementById('modal-title').textContent = `Notificar sobre: ${productName}`;
    document.getElementById('modal-titulo').value = `Actualización: ${productName}`;
    document.getElementById('modal-mensaje').value = `Hay novedades sobre ${productName}`;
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

// Auto-refresh cada minuto para nuevas notificaciones
setInterval(function() {
    fetch('check_notificaciones.php?rol=admin')
        .then(response => response.json())
        .then(data => {
            if (data.nuevas > 0) {
                const btn = document.getElementById('notifications-btn');
                let badge = btn.querySelector('.notification-badge');
                if (badge) {
                    badge.textContent = data.nuevas;
                } else {
                    badge = document.createElement('span');
                    badge.className = 'notification-badge';
                    badge.textContent = data.nuevas;
                    btn.appendChild(badge);
                }
            }
        });
}, 60000);
</script>

</body>
</html>