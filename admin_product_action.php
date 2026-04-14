<?php
// admin_product_action.php
include __DIR__ . '/conectar.php';
session_start();

// Verificar si es admin
$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;
if (empty($session_rol) || $session_rol !== 'admin') {
    header('Location: login.php');
    exit;
}

$accion = $_POST['accion'] ?? '';

// Crear directorio de imágenes si no existe
$upload_dir = __DIR__ . '/imagenes/productos/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

function procesarImagen($archivo, $nombre_producto) {
    global $upload_dir;
    
    if (isset($archivo) && $archivo['error'] === UPLOAD_ERR_OK) {
        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        $nombre_archivo = preg_replace('/[^a-zA-Z0-9]/', '_', $nombre_producto) . '_' . time() . '.' . $extension;
        $ruta_destino = $upload_dir . $nombre_archivo;
        
        // Validar que sea una imagen
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($archivo['tmp_name']);
        
        if (in_array($file_type, $allowed_types)) {
            if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                return 'imagenes/productos/' . $nombre_archivo;
            }
        }
    }
    return null;
}

// AGREGAR PRODUCTO
if ($accion === 'agregar') {
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $categoria_id = $_POST['categoria_id'] ?? null; // CORREGIDO: ahora usa categoria_id
    $descripcion = $_POST['descripcion'] ?? '';
    $tiempo_preparacion = $_POST['tiempo_preparacion'] ?? 10;
    
    // Procesar imagen
    $ruta_imagen = 'imagenes/default-product.png';
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $nueva_ruta = procesarImagen($_FILES['imagen'], $nombre);
        if ($nueva_ruta) {
            $ruta_imagen = $nueva_ruta;
        }
    }
    
    // CORREGIDO: Ahora inserta categoria_id correctamente
    $stmt = $conexion->prepare("INSERT INTO productos (nombre, precio, categoria_id, descripcion, tiempo_preparacion, imagen, stock) VALUES (?, ?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("sdiss s", $nombre, $precio, $categoria_id, $descripcion, $tiempo_preparacion, $ruta_imagen);
    //           tipos:    s     d        i           s             i               s
    
    if ($stmt->execute()) {
        // Crear notificación para el nuevo producto
        $producto_id = $conexion->insert_id;
        $titulo = "¡Nuevo producto!";
        $mensaje = "Hemos agregado '$nombre' a nuestro menú. ¡Pruébalo ya!";
        
        $notif_stmt = $conexion->prepare("INSERT INTO notificaciones (titulo, mensaje, para_rol, tipo_notificacion, producto_id) VALUES (?, ?, 'todos', 'info', ?)");
        $notif_stmt->bind_param("ssi", $titulo, $mensaje, $producto_id);
        $notif_stmt->execute();
        
        $_SESSION['mensaje'] = "Producto agregado correctamente";
        $_SESSION['tipo_mensaje'] = "success";
    } else {
        $_SESSION['mensaje'] = "Error al agregar producto: " . $conexion->error;
        $_SESSION['tipo_mensaje'] = "error";
    }
    $stmt->close();
    
    header('Location: admin_productos.php');
    exit;
}

// EDITAR PRODUCTO
if ($accion === 'editar') {
    $id = $_POST['id'] ?? 0;
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $categoria_id = $_POST['categoria_id'] ?? null; // CORREGIDO
    $descripcion = $_POST['descripcion'] ?? '';
    $tiempo_preparacion = $_POST['tiempo_preparacion'] ?? 10;
    
    // Obtener imagen actual
    $query = $conexion->query("SELECT imagen FROM productos WHERE id = $id");
    $producto_actual = $query->fetch_assoc();
    $ruta_imagen = $producto_actual['imagen'] ?? 'imagenes/default-product.png';
    
    // Procesar nueva imagen si se subió
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $nueva_ruta = procesarImagen($_FILES['imagen'], $nombre);
        if ($nueva_ruta) {
            // Eliminar imagen anterior si no es la default
            if ($ruta_imagen != 'imagenes/default-product.png' && file_exists(__DIR__ . '/' . $ruta_imagen)) {
                unlink(__DIR__ . '/' . $ruta_imagen);
            }
            $ruta_imagen = $nueva_ruta;
        }
    }
    
    // CORREGIDO: Actualizar todos los campos incluyendo categoria_id y descripcion
    $stmt = $conexion->prepare("UPDATE productos SET nombre = ?, precio = ?, categoria_id = ?, descripcion = ?, tiempo_preparacion = ?, imagen = ? WHERE id = ?");
    $stmt->bind_param("sdisssi", $nombre, $precio, $categoria_id, $descripcion, $tiempo_preparacion, $ruta_imagen, $id);
    
    if ($stmt->execute()) {
        $_SESSION['mensaje'] = "Producto actualizado correctamente";
        $_SESSION['tipo_mensaje'] = "success";
    } else {
        $_SESSION['mensaje'] = "Error al actualizar: " . $conexion->error;
        $_SESSION['tipo_mensaje'] = "error";
    }
    $stmt->close();
    
    header('Location: admin_productos.php');
    exit;
}

// ELIMINAR PRODUCTO
if ($accion === 'eliminar') {
    $id = $_POST['id'] ?? 0;
    
    // Obtener imagen antes de eliminar
    $query = $conexion->query("SELECT imagen, nombre FROM productos WHERE id = $id");
    $producto = $query->fetch_assoc();
    
    // Eliminar archivo de imagen si no es la default
    if ($producto && $producto['imagen'] != 'imagenes/default-product.png' && file_exists(__DIR__ . '/' . $producto['imagen'])) {
        unlink(__DIR__ . '/' . $producto['imagen']);
    }
    
    $stmt = $conexion->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['mensaje'] = "Producto eliminado correctamente";
        $_SESSION['tipo_mensaje'] = "success";
    } else {
        $_SESSION['mensaje'] = "Error al eliminar: " . $conexion->error;
        $_SESSION['tipo_mensaje'] = "error";
    }
    $stmt->close();
    
    header('Location: admin_productos.php');
    exit;
}

header('Location: admin_productos.php');
?>