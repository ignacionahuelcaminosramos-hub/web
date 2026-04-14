<?php
// enviar_notificacion.php
include __DIR__ . '/conectar.php';
session_start();

$session_rol = $_SESSION['rol'] ?? $_SESSION['user_rol'] ?? $_SESSION['usuario_rol'] ?? null;

// Verificar permisos (solo admins pueden enviar notificaciones)
if (empty($session_rol) || $session_rol !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = $_POST['titulo'] ?? '';
    $mensaje = $_POST['mensaje'] ?? '';
    $para_rol = $_POST['para_rol'] ?? 'todos';
    $tipo_notificacion = $_POST['tipo_notificacion'] ?? 'info';
    $producto_id = isset($_POST['producto_id']) ? intval($_POST['producto_id']) : null;
    $tipo = $_POST['tipo'] ?? 'manual';
    
    if (empty($titulo) || empty($mensaje)) {
        header('Location: admin_notificaciones.php?error=1');
        exit;
    }
    
    // Insertar notificación
    $stmt = $conexion->prepare("INSERT INTO notificaciones (titulo, mensaje, para_rol, tipo_notificacion, producto_id, creada, leida) VALUES (?, ?, ?, ?, ?, NOW(), 0)");
    $stmt->bind_param('ssssi', $titulo, $mensaje, $para_rol, $tipo_notificacion, $producto_id);
    
    if ($stmt->execute()) {
        // Si es para todos o clientes, también guardar en tabla usuario_notificaciones
        if ($para_rol === 'todos' || $para_rol === 'clientes') {
            $notificacion_id = $stmt->insert_id;
            
            // Obtener todos los usuarios clientes
            $usuarios = $conexion->query("SELECT id FROM usuarios WHERE rol = 'cliente' OR rol IS NULL");
            while ($user = $usuarios->fetch_assoc()) {
                $insert = $conexion->prepare("INSERT INTO usuario_notificaciones (usuario_id, notificacion_id, leida) VALUES (?, ?, 0)");
                $insert->bind_param('ii', $user['id'], $notificacion_id);
                $insert->execute();
            }
        }
        
        // Si es para admins
        if ($para_rol === 'todos' || $para_rol === 'admins') {
            $notificacion_id = $stmt->insert_id;
            $admins = $conexion->query("SELECT id FROM usuarios WHERE rol = 'admin'");
            while ($admin = $admins->fetch_assoc()) {
                $insert = $conexion->prepare("INSERT INTO usuario_notificaciones (usuario_id, notificacion_id, leida) VALUES (?, ?, 0)");
                $insert->bind_param('ii', $admin['id'], $notificacion_id);
                $insert->execute();
            }
        }
        
        header('Location: admin_notificaciones.php?success=1');
    } else {
        header('Location: admin_notificaciones.php?error=1');
    }
    exit;
}

header('Location: admin_notificaciones.php');
exit;
?>