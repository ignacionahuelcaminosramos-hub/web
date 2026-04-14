<?php
// admin_categorias.php
include __DIR__ . '/conectar.php';
session_start();

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
$session_nombre = $_SESSION['user_nombre'] ?? $_SESSION['usuario_nombre'] ?? $_SESSION['nombre'] ?? '';

if (empty($session_rol) || $session_rol !== 'admin') {
    header('Location: login.php');
    exit;
}

// Crear directorios necesarios con permisos correctos
$directorios_necesarios = [
    __DIR__ . '/uploads',
    __DIR__ . '/uploads/categorias',
    __DIR__ . '/imagenes'
];

foreach ($directorios_necesarios as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
        chmod($dir, 0777); // Asegurar permisos
    }
}

// Procesar acciones
$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$mensaje = '';
$error = '';

if ($accion === 'agregar') {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $orden = intval($_POST['orden'] ?? 0);
    
    // Validar nombre
    if (empty($nombre)) {
        $error = "El nombre de la categoría es obligatorio";
    } else {
        // Procesar icono
        $icono = 'imagenes/default_category.png';
        
        if (isset($_FILES['icono']) && $_FILES['icono']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['icono']['name'], PATHINFO_EXTENSION));
            $ext_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($ext, $ext_permitidas)) {
                $nombre_archivo = 'cat_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $ruta_uploads = 'uploads/categorias/' . $nombre_archivo;
                $ruta_completa = __DIR__ . '/' . $ruta_uploads;
                
                // Intentar mover el archivo
                if (move_uploaded_file($_FILES['icono']['tmp_name'], $ruta_completa)) {
                    $icono = $ruta_uploads;
                    chmod($ruta_completa, 0644); // Permisos para el archivo
                    
                    // También copiar a imagenes/ para compatibilidad
                    copy($ruta_completa, __DIR__ . '/imagenes/' . $nombre_archivo);
                } else {
                    $error = "Error al subir el archivo. Verifica permisos del directorio uploads/categorias/";
                }
            } else {
                $error = "Tipo de archivo no permitido. Use: " . implode(', ', $ext_permitidas);
            }
        }
        
        if (empty($error)) {
            $stmt = $conexion->prepare("INSERT INTO categorias (nombre, descripcion, icono, orden) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('sssi', $nombre, $descripcion, $icono, $orden);
            
            if ($stmt->execute()) {
                $mensaje = "Categoría agregada correctamente";
            } else {
                $error = "Error al guardar en la base de datos: " . $conexion->error;
            }
            $stmt->close();
        }
    }
}

if ($accion === 'editar' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $orden = intval($_POST['orden'] ?? 0);
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    if (empty($nombre)) {
        $error = "El nombre de la categoría es obligatorio";
    } else {
        // Obtener icono actual
        $query = $conexion->query("SELECT icono FROM categorias WHERE id = $id");
        $icono_actual = $query->fetch_assoc()['icono'] ?? 'imagenes/default_category.png';
        $icono = $icono_actual;
        
        // Procesar nuevo icono si se subió uno
        if (isset($_FILES['icono']) && $_FILES['icono']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['icono']['name'], PATHINFO_EXTENSION));
            $ext_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($ext, $ext_permitidas)) {
                $nombre_archivo = 'cat_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $ruta_uploads = 'uploads/categorias/' . $nombre_archivo;
                $ruta_completa = __DIR__ . '/' . $ruta_uploads;
                
                if (move_uploaded_file($_FILES['icono']['tmp_name'], $ruta_completa)) {
                    $icono = $ruta_uploads;
                    chmod($ruta_completa, 0644);
                    
                    // Copiar a imagenes/
                    copy($ruta_completa, __DIR__ . '/imagenes/' . $nombre_archivo);
                    
                    // Eliminar icono anterior si no es el default
                    if ($icono_actual != 'imagenes/default_category.png' && file_exists(__DIR__ . '/' . $icono_actual)) {
                        unlink(__DIR__ . '/' . $icono_actual);
                    }
                } else {
                    $error = "Error al subir el archivo";
                }
            } else {
                $error = "Tipo de archivo no permitido";
            }
        }
        
        if (empty($error)) {
            $stmt = $conexion->prepare("UPDATE categorias SET nombre = ?, descripcion = ?, icono = ?, orden = ?, activo = ? WHERE id = ?");
            $stmt->bind_param('sssiii', $nombre, $descripcion, $icono, $orden, $activo, $id);
            
            if ($stmt->execute()) {
                $mensaje = "Categoría actualizada correctamente";
            } else {
                $error = "Error al actualizar: " . $conexion->error;
            }
            $stmt->close();
        }
    }
}

if ($accion === 'eliminar' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Verificar si hay productos usando esta categoría
    $check = $conexion->query("SELECT COUNT(*) as total FROM productos WHERE categoria_id = $id");
    $total = $check->fetch_assoc()['total'];
    
    if ($total > 0) {
        $error = "No se puede eliminar: hay $total productos en esta categoría";
    } else {
        // Obtener icono para eliminar
        $query = $conexion->query("SELECT icono FROM categorias WHERE id = $id");
        $icono = $query->fetch_assoc()['icono'] ?? '';
        
        if ($conexion->query("DELETE FROM categorias WHERE id = $id")) {
            // Eliminar archivo de icono si no es el default
            if ($icono && $icono != 'imagenes/default_category.png' && file_exists(__DIR__ . '/' . $icono)) {
                unlink(__DIR__ . '/' . $icono);
            }
            $mensaje = "Categoría eliminada";
        } else {
            $error = "Error al eliminar: " . $conexion->error;
        }
    }
}

// Obtener categorías
$categorias = $conexion->query("SELECT * FROM categorias ORDER BY orden ASC, nombre ASC");

// Obtener notificaciones no leídas
$total_no_leidas = $conexion->query("SELECT COUNT(*) as total FROM notificaciones WHERE para_rol = 'admin' AND leida = 0")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Categorías - Rattatuil</title>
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
        
        .category-card {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.1), rgba(0, 0, 0, 0.4));
            border: 1px solid rgba(124, 58, 237, 0.2);
            transition: all 0.3s ease;
        }
        
        .category-card:hover {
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
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .action-button:hover {
            background: rgba(124, 58, 237, 0.4);
            border-color: rgba(124, 58, 237, 0.8);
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
        
        .preview-icon {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid rgba(124, 58, 237, 0.5);
        }
        
        .mensaje {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .mensaje.success {
            background: rgba(34, 197, 94, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.4);
            color: #86efac;
        }
        
        .mensaje.error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }
    </style>
</head>
<body class="text-white">

<header class="fixed top-0 left-0 right-0 bg-black/80 backdrop-blur-md px-6 py-4 flex items-center justify-between z-50">
    <div class="flex items-center gap-4">
        <a href="administradores.php" class="w-12 h-12 rounded-full bg-gradient-to-r from-purple-600 to-pink-600 flex items-center justify-center text-2xl font-bold hover:scale-105 transition">
            C
        </a>
        <h1 class="text-3xl font-semibold" style="font-family: 'Lobster';">Gestionar Categorías</h1>
    </div>
    
    <div class="flex items-center gap-6">
        <a href="admin_productos.php" class="action-button">← Volver a Productos</a>
    </div>
</header>

<main class="pt-24 px-6 pb-8 max-w-7xl mx-auto">
    
    <?php if ($mensaje): ?>
    <div class="mensaje success">
        <?php echo htmlspecialchars($mensaje); ?>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="mensaje error">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    
    <!-- Diagnóstico de directorios -->
    <div class="glass-card p-4 mb-6 text-sm">
        <h3 class="font-semibold mb-2">📁 Diagnóstico de directorios:</h3>
        <?php
        $dirs = [
            '/uploads' => __DIR__ . '/uploads',
            '/uploads/categorias' => __DIR__ . '/uploads/categorias',
            '/imagenes' => __DIR__ . '/imagenes'
        ];
        
        foreach ($dirs as $nombre => $ruta):
            $existe = is_dir($ruta);
            $escribible = $existe ? is_writable($ruta) : false;
        ?>
        <div class="flex items-center gap-2 <?php echo $existe && $escribible ? 'text-green-400' : 'text-red-400'; ?>">
            <span>📁 <?php echo $nombre; ?>:</span>
            <span><?php echo $existe ? '✅ Existe' : '❌ No existe'; ?></span>
            <span><?php echo $escribible ? '✏️ Escribible' : '🔒 No escribible'; ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Formulario para nueva categoría -->
    <div class="glass-card p-6 mb-8">
        <h2 class="text-2xl font-semibold mb-6">Agregar Nueva Categoría</h2>
        
        <form action="admin_categorias.php" method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <input type="hidden" name="accion" value="agregar">
            
            <div>
                <label class="block text-sm font-medium mb-2">Nombre de la categoría *</label>
                <input type="text" name="nombre" required placeholder="Ej: Carnes, Pastas, Bebidas...">
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Orden de aparición</label>
                <input type="number" name="orden" value="0" min="0">
                <p class="text-xs text-gray-400 mt-1">Números más bajos aparecen primero</p>
            </div>
            
            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-2">Descripción</label>
                <textarea name="descripcion" rows="2" placeholder="Descripción de la categoría..."></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Icono de la categoría</label>
                <input type="file" name="icono" accept="image/jpeg,image/png,image/gif,image/webp">
                <p class="text-xs text-gray-400 mt-1">Formatos: JPG, PNG, GIF, WEBP | Tamaño recomendado: 64x64px</p>
            </div>
            
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="action-button px-6 py-3">
                    Crear Categoría
                </button>
            </div>
        </form>
    </div>
    
    <!-- Lista de categorías -->
    <div class="glass-card p-6">
        <h2 class="text-2xl font-semibold mb-6">Categorías Existentes</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if ($categorias && $categorias->num_rows > 0): ?>
                <?php while ($cat = $categorias->fetch_assoc()): ?>
                <div class="category-card rounded-xl p-4">
                    <div class="flex items-center gap-4 mb-4">
                        <img src="<?php echo htmlspecialchars($cat['icono']); ?>" 
                             class="preview-icon"
                             onerror="this.src='imagenes/default_category.png'">
                        <div>
                            <h3 class="text-xl font-semibold"><?php echo htmlspecialchars($cat['nombre']); ?></h3>
                            <span class="text-sm <?php echo $cat['activo'] ? 'text-green-400' : 'text-red-400'; ?>">
                                <?php echo $cat['activo'] ? '● Activo' : '○ Inactivo'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if (!empty($cat['descripcion'])): ?>
                    <p class="text-sm text-gray-400 mb-4"><?php echo htmlspecialchars($cat['descripcion']); ?></p>
                    <?php endif; ?>
                    
                    <div class="text-sm text-gray-400 mb-4">
                        Orden: <?php echo $cat['orden']; ?> | ID: <?php echo $cat['id']; ?>
                    </div>
                    
                    <!-- Formulario de edición -->
                    <form action="admin_categorias.php" method="post" enctype="multipart/form-data" class="space-y-3">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                        
                        <input type="text" name="nombre" value="<?php echo htmlspecialchars($cat['nombre']); ?>" 
                               class="text-sm" placeholder="Nombre" required>
                        
                        <div class="flex gap-2">
                            <input type="number" name="orden" value="<?php echo $cat['orden']; ?>" 
                                   class="text-sm w-24" placeholder="Orden">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="activo" <?php echo $cat['activo'] ? 'checked' : ''; ?>>
                                Activo
                            </label>
                        </div>
                        
                        <textarea name="descripcion" rows="2" class="text-sm" 
                                  placeholder="Descripción"><?php echo htmlspecialchars($cat['descripcion']); ?></textarea>
                        
                        <div>
                            <label class="block text-xs text-gray-400 mb-1">Nuevo icono (opcional)</label>
                            <input type="file" name="icono" accept="image/*" class="text-sm">
                        </div>
                        
                        <div class="flex gap-2">
                            <button type="submit" class="action-button text-sm flex-1">
                                Guardar cambios
                            </button>
                            
                            <a href="?accion=eliminar&id=<?php echo $cat['id']; ?>" 
                               class="bg-red-600/20 border border-red-600/40 text-red-400 px-3 py-2 rounded-lg hover:bg-red-600/40 transition text-sm"
                               onclick="return confirm('¿Eliminar categoría <?php echo htmlspecialchars($cat['nombre']); ?>?')">
                                Eliminar
                            </a>
                        </div>
                    </form>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-3 text-center py-8 text-gray-400">
                    No hay categorías creadas aún
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>