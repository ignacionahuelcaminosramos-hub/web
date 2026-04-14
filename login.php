<?php
include('conectar.php');

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM usuarios WHERE email = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();

        if (password_verify($password, $usuario['contraseña'])) {
            session_start();
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['direccion'] = $usuario['direccion'];
            $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
            $_SESSION['rol'] = $usuario['rol']; // 🔹 Guardamos el rol

            // 🔹 Redirigir según el rol
            if ($usuario['rol'] === 'admin') {
                header('Location: administradores.php');
            } else {
                header('Location: PaginaDelivery1.php');
            }
            exit();
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "Usuario no encontrado.";
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Sesión</title>

<style>
body {
    font-family: 'Poppins', sans-serif;
    background: url('imagenes/A1.png') no-repeat center center fixed;
    background-size: cover;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}
.container {
    background: rgba(255,255,255,0.95);
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    width: 100%;
    max-width: 400px;
}
h1 {
    text-align: center;
    font-size: 2rem;
    color: #7e22ce;
    margin-bottom: 20px;
}
label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #4b5563;
}
input[type="email"],
input[type="password"] {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 6px;
    border: 1px solid #d1d5db;
    outline: none;
    transition: border-color 0.3s;
}
input[type="email"]:focus,
input[type="password"]:focus {
    border-color: #7e22ce;
}
button {
    width: 100%;
    padding: 12px;
    background: #7e22ce;
    color: white;
    font-weight: 600;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.3s;
}
button:hover {
    background: #9333ea;
}
.error {
    color: red;
    text-align: center;
    margin-bottom: 10px;
}
p {
    text-align: center;
    margin-top: 15px;
}
a {
    color: #7e22ce;
    font-weight: 600;
}
</style>

</head>
<body>
<div class="container">
<h1>Iniciar Sesión</h1>

<?php if (!empty($error)): ?>
  <p class="error"><?php echo $error; ?></p>
<?php endif; ?>

<form action="login.php" method="POST">
  <label for="email">Email:</label>
  <input type="email" id="email" name="email" required>

  <label for="password">Contraseña:</label>
  <input type="password" id="password" name="password" required>

  <button type="submit">Iniciar Sesión</button>
</form>

<p>¿No tienes una cuenta? <a href="index.php">Regístrate aquí</a></p>
</div>
</body>
</html>
