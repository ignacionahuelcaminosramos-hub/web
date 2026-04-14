<?php
// index.php - Registro de usuario (CORREGIDO)
session_start();
include('conectar.php');

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password_raw = $_POST['contraseña'] ?? '';
    
    // 1. Validar campos vacíos
    if (empty($nombre) || empty($email) || empty($password_raw)) {
        $mensaje = "Todos los campos son obligatorios.";
        $tipo_mensaje = "error";
    }
    // 2. Validar formato de email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El formato del email no es válido.";
        $tipo_mensaje = "error";
    }
    // 3. Validar que sea @gmail.com
    elseif (!preg_match('/@gmail\.com$/', $email)) {
        $mensaje = "El email debe ser @gmail.com";
        $tipo_mensaje = "error";
    }
    // 4. Validar longitud de contraseña
    elseif (strlen($password_raw) < 6) {
        $mensaje = "La contraseña debe tener al menos 6 caracteres.";
        $tipo_mensaje = "error";
    }
    else {
        // Verificar si el email ya existe
        $check = $conexion->prepare("SELECT id FROM usuarios WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $mensaje = "El correo <b>$email</b> ya está registrado.";
            $tipo_mensaje = "error";
        } else {
            // Hash de contraseña
            $password = password_hash($password_raw, PASSWORD_DEFAULT);
            
            // Insertar nuevo usuario con rol 'cliente' por defecto
            $sql = $conexion->prepare("INSERT INTO usuarios (nombre, email, contraseña, rol, fecha_registro) VALUES (?, ?, ?, 'cliente', NOW())");
            $sql->bind_param("sss", $nombre, $email, $password);

            if ($sql->execute()) {
                // Redirigir al login con mensaje de éxito
                header('Location: login.php?registro=exitoso');
                exit;
            } else {
                $mensaje = "Error al registrar usuario: " . $conexion->error;
                $tipo_mensaje = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registro - Rattatuil</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Lobster&display=swap" rel="stylesheet">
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
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .register-container {
      background: rgba(255, 255, 255, 0.03);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(124, 58, 237, 0.3);
      border-radius: 24px;
      padding: 2.5rem;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    }
    
    h1 {
      font-family: 'Lobster', cursive;
      color: white;
      text-align: center;
      font-size: 2.5rem;
      margin-bottom: 1.5rem;
      text-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
    }
    
    .form-group {
      margin-bottom: 1.5rem;
    }
    
    label {
      display: block;
      color: #cbd5e1;
      font-size: 0.9rem;
      font-weight: 500;
      margin-bottom: 0.5rem;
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
    
    button {
      width: 100%;
      padding: 0.75rem;
      background: linear-gradient(135deg, #7c3aed, #a855f7);
      border: none;
      border-radius: 12px;
      color: white;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 10px 20px -5px rgba(124, 58, 237, 0.4);
    }
    
    button:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px -5px rgba(124, 58, 237, 0.6);
    }
    
    .mensaje {
      padding: 1rem;
      border-radius: 12px;
      margin-bottom: 1.5rem;
      font-weight: 500;
      text-align: center;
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
    
    .login-link {
      text-align: center;
      margin-top: 1.5rem;
      color: #9ca3af;
    }
    
    .login-link a {
      color: #7c3aed;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }
    
    .login-link a:hover {
      color: #a855f7;
    }
    
    .hint {
      font-size: 0.8rem;
      color: #6b7280;
      margin-top: 0.25rem;
    }
  </style>
</head>
<body>
  <div class="register-container">
    <h1>Rattatuil</h1>
    <h2 style="color: white; text-align: center; margin-bottom: 1.5rem; font-size: 1.2rem;">Crear Cuenta</h2>

    <?php if (!empty($mensaje)): ?>
      <div class="mensaje <?php echo $tipo_mensaje; ?>">
        <?php echo $mensaje; ?>
      </div>
    <?php endif; ?>

    <form action="index.php" method="POST">
      <div class="form-group">
        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" required 
               placeholder="Ej: Juan Pérez"
               value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
      </div>

      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required 
               placeholder="ejemplo@gmail.com"
               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <div class="hint">Debe ser @gmail.com</div>
      </div>

      <div class="form-group">
        <label for="contraseña">Contraseña</label>
        <input type="password" id="contraseña" name="contraseña" required 
               placeholder="Mínimo 6 caracteres">
        <div class="hint">Mínimo 6 caracteres</div>
      </div>

      <button type="submit">Registrarse</button>
    </form>
    
    <div class="login-link">
      ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
    </div>
  </div>
</body>
</html>

<?php
if (isset($conexion)) {
    $conexion->close();
}
?>