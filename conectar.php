<?php
// Establecer la conexión a la base de datos
$servidor = "localhost";
$usuario = "root";
$contraseña = "";  
$base_de_datos = "delivery_app";

$conexion = new mysqli($servidor, $usuario, $contraseña, $base_de_datos);

if ($conexion->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Conexión fallida: '.$conexion->connect_error]);
    exit;
}
?>
