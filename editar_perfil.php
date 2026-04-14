<?php
session_start();
include('conectar.php');
date_default_timezone_set('America/Argentina/Buenos_Aires');

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$mensaje = "";
$tipo_mensaje = "";

// Obtener datos del usuario
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $password_actual = $_POST['password_actual'];
    $password_nueva = $_POST['password_nueva'];

    $foto_nombre = $usuario['foto_perfil'];

    // Procesar imagen
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
        $directorio = "imagenes/";
        
        // Crear directorio si no existe
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        $extension = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        $nuevo_nombre = "user_" . $usuario_id . "_" . time() . "." . $extension;
        $ruta = $directorio . $nuevo_nombre;

        $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 2 * 1024 * 1024; // 2MB

        if ($_FILES['foto_perfil']['size'] > $max_size) {
            $mensaje = "La imagen no debe superar los 2MB.";
            $tipo_mensaje = "error";
        } elseif (in_array($extension, $permitidos)) {
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $ruta)) {
                // Eliminar imagen anterior si no es la default
                if (!empty($usuario['foto_perfil']) && $usuario['foto_perfil'] != 'imagenes/fotoperfil.png' && file_exists($usuario['foto_perfil'])) {
                    unlink($usuario['foto_perfil']);
                }
                $foto_nombre = $ruta;
                $_SESSION['foto_perfil'] = $foto_nombre;
            } else {
                $mensaje = "Error al subir la imagen.";
                $tipo_mensaje = "error";
            }
        } else {
            $mensaje = "Formato no permitido. Use: JPG, PNG, GIF, WEBP";
            $tipo_mensaje = "error";
        }
    }

    // Validaciones
    if (empty($nombre) || empty($email) || empty($telefono)) {
        $mensaje = "Los campos nombre, email y teléfono son obligatorios.";
        $tipo_mensaje = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El email no es válido.";
        $tipo_mensaje = "error";
    } elseif (!preg_match('/^[0-9]+$/', $telefono)) {
        $mensaje = "El teléfono solo debe contener números.";
        $tipo_mensaje = "error";
    } elseif (!empty($direccion) && strlen($direccion) > 255) {
        $mensaje = "La dirección es demasiado larga.";
        $tipo_mensaje = "error";
    } else {

        // Verificar email duplicado
        $sql_check = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        $stmt_check = $conexion->prepare($sql_check);
        $stmt_check->bind_param("si", $email, $usuario_id);
        $stmt_check->execute();
        $r_check = $stmt_check->get_result();

        if ($r_check->num_rows > 0) {
            $mensaje = "Ese email ya está registrado por otro usuario.";
            $tipo_mensaje = "error";
        } else {

            // Actualizar con cambio de contraseña
            if (!empty($password_nueva)) {
                if (empty($password_actual)) {
                    $mensaje = "Debes ingresar tu contraseña actual para cambiarla.";
                    $tipo_mensaje = "error";
                } elseif (!password_verify($password_actual, $usuario['contraseña'])) {
                    $mensaje = "Contraseña actual incorrecta.";
                    $tipo_mensaje = "error";
                } elseif (strlen($password_nueva) < 6) {
                    $mensaje = "La nueva contraseña debe tener al menos 6 caracteres.";
                    $tipo_mensaje = "error";
                } else {
                    $hashed = password_hash($password_nueva, PASSWORD_DEFAULT);
                    $sql_update = "UPDATE usuarios SET nombre=?, email=?, telefono=?, direccion=?, contraseña=?, foto_perfil=? WHERE id=?";
                    $stmt_up = $conexion->prepare($sql_update);
                    $stmt_up->bind_param("ssssssi", $nombre, $email, $telefono, $direccion, $hashed, $foto_nombre, $usuario_id);
                    
                    if ($stmt_up->execute()) {
                        $mensaje = "Perfil actualizado correctamente.";
                        $tipo_mensaje = "success";
                        $_SESSION['nombre'] = $nombre;
                        $_SESSION['email'] = $email;
                        $_SESSION['direccion'] = $direccion;
                        $_SESSION['foto_perfil'] = $foto_nombre;
                    } else {
                        $mensaje = "Error al actualizar el perfil.";
                        $tipo_mensaje = "error";
                    }
                }
            } 
            // Actualizar sin cambio de contraseña
            else {
                $sql_update = "UPDATE usuarios SET nombre=?, email=?, telefono=?, direccion=?, foto_perfil=? WHERE id=?";
                $stmt_up = $conexion->prepare($sql_update);
                $stmt_up->bind_param("sssssi", $nombre, $email, $telefono, $direccion, $foto_nombre, $usuario_id);
                
                if ($stmt_up->execute()) {
                    $mensaje = "Perfil actualizado correctamente.";
                    $tipo_mensaje = "success";
                    $_SESSION['nombre'] = $nombre;
                    $_SESSION['email'] = $email;
                    $_SESSION['direccion'] = $direccion;
                    $_SESSION['foto_perfil'] = $foto_nombre;
                } else {
                    $mensaje = "Error al actualizar el perfil.";
                    $tipo_mensaje = "error";
                }
            }
        }
    }
    
    // Refrescar datos del usuario
    $sql = "SELECT * FROM usuarios WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $usuario = $resultado->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Perfil - Rattatuil</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Lobster&display=swap" rel="stylesheet">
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
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            padding: 2rem;
            max-width: 600px;
            margin: 2rem auto;
        }
        
        .profile-pic-container {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
        }
        
        .profile-pic {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #7c3aed;
            box-shadow: 0 0 20px rgba(124, 58, 237, 0.3);
            transition: all 0.3s ease;
        }
        
        .profile-pic:hover {
            transform: scale(1.02);
            border-color: #a855f7;
            box-shadow: 0 0 30px rgba(124, 58, 237, 0.5);
        }
        
        .edit-icon {
            position: absolute;
            bottom: 0;
            right: 0;
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.2rem;
            border: 2px solid white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        
        .edit-icon:hover {
            transform: scale(1.1);
            background: linear-gradient(135deg, #8b5cf6, #c026d3);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #cbd5e1;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }
        
        input {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        input:focus {
            outline: none;
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
        }
        
        input[readonly] {
            background: rgba(255, 255, 255, 0.05);
            cursor: not-allowed;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 1rem;
            box-shadow: 0 10px 20px -5px rgba(124, 58, 237, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(124, 58, 237, 0.6);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .volver-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #9ca3af;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
        }
        
        .volver-link:hover {
            color: #7c3aed;
            transform: translateX(-5px);
        }
        
        .mensaje {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            animation: slideDown 0.3s ease;
        }
        
        .mensaje.success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
        }
        
        .mensaje.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .password-hint {
            font-size: 0.8rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        
        header {
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(124, 58, 237, 0.2);
            padding: 1rem 2rem;
            font-size: 1.5rem;
            font-family: 'Lobster', cursive;
            color: white;
            text-align: center;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>

<header>
    Rattatuil - Editar Perfil
</header>

<div class="glass-card">
    
    <h1 class="text-3xl font-bold text-center mb-6" style="font-family: 'Lobster';">Mi Perfil</h1>

    <?php if (!empty($mensaje)): ?>
        <div class="mensaje <?php echo $tipo_mensaje; ?>">
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="profileForm">

        <div class="profile-pic-container">
            <img src="<?php 
                $foto = !empty($usuario['foto_perfil']) ? $usuario['foto_perfil'] : 'imagenes/fotoperfil.png';
                echo htmlspecialchars($foto); 
            ?>" class="profile-pic" id="profilePreview">

            <label for="foto_perfil" class="edit-icon" title="Cambiar foto">✏</label>
            <input type="file" name="foto_perfil" id="foto_perfil" accept="image/*" hidden>
        </div>

        <div class="form-group">
            <label>Nombre completo</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required 
                   placeholder="Ej: Juan Pérez">
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>"
                   required pattern="[a-zA-Z0-9._%+-]+@gmail\.com$" 
                   placeholder="ejemplo@gmail.com">
            <p class="password-hint">Debe ser @gmail.com</p>
        </div>

        <div class="form-group">
            <label>Teléfono</label>
            <input type="tel" name="telefono" value="<?php echo htmlspecialchars($usuario['telefono']); ?>"
                   required pattern="[0-9]+" placeholder="1234567890">
            <p class="password-hint">Solo números</p>
        </div>

        <div class="form-group">
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?php echo htmlspecialchars($usuario['direccion']); ?>"
                   placeholder="Calle, número, ciudad">
        </div>

        <div class="border-t border-white/10 my-6 pt-4">
            <h3 class="text-lg font-semibold mb-4 text-purple-400">Cambiar contraseña</h3>
            <p class="text-sm text-gray-400 mb-4">Deja estos campos vacíos si no deseas cambiar tu contraseña.</p>
            
            <div class="form-group">
                <label>Contraseña actual</label>
                <input type="password" name="password_actual" placeholder="••••••••">
            </div>

            <div class="form-group">
                <label>Nueva contraseña</label>
                <input type="password" name="password_nueva" placeholder="Mínimo 6 caracteres">
                <p class="password-hint">Mínimo 6 caracteres</p>
            </div>
        </div>

        <button type="submit" class="btn-primary">
            Guardar Cambios
        </button>

    </form>

    <div class="text-center">
        <a href="PaginaDelivery1.php" class="volver-link">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver al inicio
        </a>
    </div>
</div>

<script>
// Previsualización de imagen
document.getElementById('foto_perfil').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profilePreview').src = e.target.result;
        }
        reader.readAsDataURL(this.files[0]);
    }
});

// Validación en tiempo real
document.getElementById('profileForm').addEventListener('submit', function(e) {
    const passwordNueva = document.querySelector('input[name="password_nueva"]').value;
    const passwordActual = document.querySelector('input[name="password_actual"]').value;
    
    if (passwordNueva && !passwordActual) {
        e.preventDefault();
        alert('Debes ingresar tu contraseña actual para cambiarla.');
    }
    
    if (passwordNueva && passwordNueva.length < 6) {
        e.preventDefault();
        alert('La nueva contraseña debe tener al menos 6 caracteres.');
    }
});
</script>

</body>
</html>