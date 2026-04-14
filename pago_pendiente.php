<?php
// pago_pendiente.php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pago Pendiente - Rattatuil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Lobster&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(180deg, #000 5%, #222 50%, #000 95%); color: white; font-family: 'Poppins'; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(245,158,11,0.3); border-radius: 24px; padding: 2.5rem; max-width: 500px; text-align: center; }
        .btn { background: linear-gradient(135deg, #7c3aed, #a855f7); color: white; padding: 12px 30px; border-radius: 50px; text-decoration: none; display: inline-block; margin-top: 1.5rem; }
    </style>
</head>
<body>
    <div class="card">
        <div class="text-6xl mb-4">⏳</div>
        <h1 class="text-3xl font-bold mb-4" style="font-family: 'Lobster';">Pago Pendiente</h1>
        <p class="mb-4">Tu pago está siendo procesado. Te notificaremos cuando se confirme.</p>
        <a href="PaginaDelivery1.php" class="btn">Volver al inicio</a>
    </div>
</body>
</html>