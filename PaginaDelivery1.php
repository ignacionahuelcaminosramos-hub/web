<?php
session_start();
date_default_timezone_set('America/Argentina/Buenos_Aires');

include('conectar.php');

// --- Datos del usuario solo si hay sesión ---
$usuario_id = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : null;
$usuario = null;
if ($usuario_id) {
    $conexion->query("UPDATE usuarios SET ultima_actividad = NOW(), online = TRUE WHERE id = $usuario_id");
}
if ($usuario_id) {
    $stmt = $conexion->prepare("SELECT nombre, email, direccion, foto_perfil, ultima_generacion_cupon FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $usuario = $res->fetch_assoc();
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['email'] = $usuario['email'];
        $_SESSION['direccion'] = $usuario['direccion'];
        $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
    }
    $stmt->close();
}

// --- Obtener categorías activas para las burbujas ---
$categorias_query = $conexion->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY orden ASC, nombre ASC");
$categorias = [];
while ($cat = $categorias_query->fetch_assoc()) {
    $categorias[] = $cat;
}

// --- Obtener número de notificaciones no leídas ---
$notificaciones_no_leidas = 0;
if ($usuario_id) {
    $notif_query = $conexion->query("
        SELECT COUNT(*) as total FROM (
            SELECT un.id FROM usuario_notificaciones un 
            WHERE un.usuario_id = $usuario_id AND un.leida = 0
            UNION ALL
            SELECT n.id FROM notificaciones n 
            WHERE (n.para_rol = 'todos' OR n.para_rol = 'clientes') 
            AND n.leida = 0
            AND n.id NOT IN (SELECT notificacion_id FROM usuario_notificaciones WHERE usuario_id = $usuario_id)
        ) as notif
    ");
    $notif_data = $notif_query->fetch_assoc();
    $notificaciones_no_leidas = $notif_data['total'] ?? 0;
}

// --- Variables que pueden usarse en JS de forma segura ---
$usuario_id_js = $usuario_id ? $usuario_id : 0;
$direccion_js = isset($_SESSION['direccion']) ? $_SESSION['direccion'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta charset="UTF-8" />
  <title>Rattatuil Delivery</title>

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Lobster&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>

  <style>
    body {
      margin: 0;
      padding: 0;
      min-height: 100vh;
      background: linear-gradient(180deg, #000 5%, #222 50%, #000 95%);
      font-family: 'Poppins', sans-serif;
      overflow-x: hidden;
    }

    /* ESTILO ORIGINAL DE LAS BURBUJAS - MEJORADO ESTÉTICAMENTE */
    .burbujas-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 25px;
      justify-content: center;
      margin: 25px 0 35px 0;
      position: relative;
      min-height: 120px;
    }

    .food-button {
      position: relative;
      overflow: visible;
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
      cursor: pointer;
      width: 190px;
      height: 80px;
      border-radius: 16px;
      display: inline-block;
      border: none;
      outline: none;
      flex-shrink: 0;
      box-shadow: 0 10px 20px -5px rgba(0,0,0,0.5);
    }

    .food-button::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      border-radius: 16px;
      border: 2px solid transparent;
      background: linear-gradient(135deg, #7c3aed, #c026d3) border-box;
      -webkit-mask: linear-gradient(#fff 0 0) padding-box, linear-gradient(#fff 0 0);
      -webkit-mask-composite: destination-out;
      mask-composite: exclude;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .food-button:hover::before {
      opacity: 1;
    }

    .food-button span.label {
      display: block;
      width: 100%;
      text-align: center;
      background: rgba(0,0,0,0.65);
      backdrop-filter: blur(2px);
      padding: 8px 6px;
      box-sizing: border-box;
      color: #fff;
      font-weight: 600;
      text-transform: capitalize;
      position: relative;
      z-index: 2;
      border-radius: 0 0 16px 16px;
      letter-spacing: 0.5px;
      font-size: 14px;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .food-button.collapsed { 
      height: 80px; 
      width: 190px;
    }
    
    .food-button.expanded { 
      height: 330px; 
      width: 300px; 
      z-index: 100; 
      position: relative;
      margin-bottom: 250px;
      box-shadow: 0 20px 30px -10px rgba(124,58,237,0.5);
    }

    .dropdown-content {
      position: absolute;
      top: 80px;
      left: 0;
      right: 0;
      background: rgba(255,255,255,0.98);
      backdrop-filter: blur(10px);
      border-radius: 0 0 20px 20px;
      max-height: 260px;
      overflow-y: auto;
      padding: 12px;
      opacity: 0;
      transform: translateY(-15px);
      pointer-events: none;
      transition: opacity 0.3s ease, transform 0.3s ease;
      z-index: 101;
      box-shadow: 0 20px 30px -5px rgba(0,0,0,0.4);
      border: 1px solid rgba(124,58,237,0.2);
    }

    .food-button.expanded .dropdown-content {
      opacity: 1;
      transform: translateY(0);
      pointer-events: auto;
    }

    /* Personalización del scrollbar */
    .dropdown-content::-webkit-scrollbar {
      width: 6px;
    }
    
    .dropdown-content::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }
    
    .dropdown-content::-webkit-scrollbar-thumb {
      background: #7c3aed;
      border-radius: 10px;
    }
    
    .dropdown-content::-webkit-scrollbar-thumb:hover {
      background: #6d28d9;
    }

    .dropdown-item {
      padding: 10px;
      border-radius: 12px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      cursor: pointer;
      transition: all 0.2s ease;
      border-bottom: 1px solid rgba(124,58,237,0.1);
      margin-bottom: 4px;
    }
    
    .dropdown-item:last-child {
      border-bottom: none;
      margin-bottom: 0;
    }

    .dropdown-item img { 
      width: 48px; 
      height: 48px; 
      object-fit: cover; 
      border-radius: 10px; 
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    .dropdown-item:hover { 
      background: linear-gradient(135deg, #7c3aed, #a855f7);
      color: #fff;
      transform: translateX(5px);
      box-shadow: 0 4px 12px rgba(124,58,237,0.3);
    }
    
    .dropdown-item:hover img {
      border: 2px solid white;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .dropdown-item:hover .precio-item {
      color: white;
    }

    /* panel usuario mejorado */
    #apps-iframe-container {
      position: absolute;
      display: none;
      width: 320px;
      background: rgba(20,20,30,0.98);
      backdrop-filter: blur(15px);
      border: 1px solid rgba(124,58,237,0.3);
      border-radius: 20px;
      padding: 16px;
      box-shadow: 0 20px 40px -10px rgba(124,58,237,0.4);
      z-index: 1000;
      animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    header { 
      position: fixed; 
      top: 0; 
      left: 0; 
      right: 0; 
      z-index: 50;
      border-bottom: 1px solid rgba(124,58,237,0.2);
    }

    main {
      padding-top: 100px;
      max-width: 1100px;
      margin: 0 auto;
      padding-left: 20px;
      padding-right: 20px;
    }

    #order-list li { 
      display: flex; 
      justify-content: space-between; 
      align-items: center; 
      gap: 8px; 
      background: linear-gradient(90deg, rgba(124,58,237,0.1), rgba(0,0,0,0.2));
      padding: 12px 16px;
      border-radius: 12px;
      margin-bottom: 8px;
      border-left: 4px solid #7c3aed;
      transition: all 0.2s ease;
    }
    
    #order-list li:hover {
      background: linear-gradient(90deg, rgba(124,58,237,0.15), rgba(0,0,0,0.25));
      transform: translateX(5px);
    }
    
    #order-list button.remove { 
      background: #e11d48; 
      color: #fff; 
      padding: 6px 12px; 
      border-radius: 8px; 
      border: none; 
      cursor: pointer;
      font-size: 12px;
      font-weight: 600;
      transition: all 0.2s ease;
      box-shadow: 0 4px 8px rgba(225,29,72,0.3);
    }
    
    #order-list button.remove:hover {
      background: #be123c;
      transform: scale(1.05);
    }
    
    .notification-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      background: linear-gradient(135deg, #dc3545, #b91c1c);
      color: white;
      border-radius: 9999px;
      padding: 0.25rem 0.5rem;
      font-size: 0.75rem;
      min-width: 22px;
      text-align: center;
      font-weight: 700;
      box-shadow: 0 4px 8px rgba(220,53,69,0.4);
      border: 2px solid rgba(255,255,255,0.2);
    }

    .btn-primary {
      background: linear-gradient(135deg, #7c3aed, #a855f7);
      box-shadow: 0 10px 20px -5px rgba(124,58,237,0.4);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .btn-primary::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      width: 0;
      height: 0;
      border-radius: 50%;
      background: rgba(255,255,255,0.2);
      transform: translate(-50%, -50%);
      transition: width 0.6s, height 0.6s;
    }

    .btn-primary:hover::after {
      width: 300px;
      height: 300px;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px -5px rgba(124,58,237,0.6);
    }

    .btn-primary:active {
      transform: translateY(0);
    }

    .direccion-container {
      background: rgba(124,58,237,0.1);
      padding: 15px;
      border-radius: 16px;
      border: 1px solid rgba(124,58,237,0.2);
      backdrop-filter: blur(5px);
    }

    .total-container {
      background: linear-gradient(135deg, #7c3aed, #6d28d9);
      box-shadow: 0 15px 30px -10px rgba(124,58,237,0.5);
      border: 1px solid rgba(255,255,255,0.1);
      transition: all 0.3s ease;
    }
  </style>
</head>
<body>

<!-- HEADER MEJORADO -->
<header class="w-full bg-black/80 backdrop-blur-md text-white px-6 py-4 flex items-center gap-4 shadow-lg">
  <button id="user-btn" aria-label="usuario"
    class="w-16 h-16 rounded-full border-2 border-purple-500 shadow-lg hover:scale-110 transition-all duration-300 hover:border-purple-400"
    style="background-image: url('<?php echo isset($_SESSION['foto_perfil']) ? htmlspecialchars($_SESSION['foto_perfil']) : 'imagenes/A1.png'; ?>'); background-size: cover; background-position: center;">
  </button>

  <!-- Botón de notificaciones mejorado -->
  <button id="notifications-user-btn" aria-label="notificaciones" class="relative hover:scale-110 transition-all duration-300 group">
    <div class="absolute inset-0 bg-purple-600 rounded-full opacity-0 group-hover:opacity-20 transition-opacity duration-300"></div>
    <svg class="w-8 h-8 text-white group-hover:text-purple-300 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
    </svg>
    <?php if ($notificaciones_no_leidas > 0): ?>
    <span class="notification-badge animate-pulse"><?php echo $notificaciones_no_leidas; ?></span>
    <?php endif; ?>
  </button>

  <h1 class="text-4xl font-semibold tracking-wide flex-1 text-center hover:scale-105 transition-transform duration-300" style="font-family: 'Lobster'; text-shadow: 0 4px 12px rgba(124,58,237,0.3);">
    Rattatuil
  </h1>
</header>

<!-- PANEL USUARIO MEJORADO -->
<div id="apps-iframe-container" role="dialog" aria-hidden="true">
  <div class="flex items-center gap-4 mb-4">
    <div class="relative">
      <img src="<?php echo isset($_SESSION['foto_perfil']) ? htmlspecialchars($_SESSION['foto_perfil']) : 'imagenes/fotoperfil.png'; ?>"
        class="w-16 h-16 rounded-full border-2 border-purple-500 object-cover" alt="avatar"
        onerror="this.src='imagenes/fotoperfil.png'">
      <div class="absolute bottom-0 right-0 w-4 h-4 bg-green-500 rounded-full border-2 border-black"></div>
    </div>
    <div class="flex-1">
      <?php if (isset($_SESSION['nombre'])): ?>
        <div class="font-bold text-white text-lg"><?php echo htmlspecialchars($_SESSION['nombre']); ?></div>
        <div class="text-xs text-gray-400 truncate flex items-center gap-1">
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
          <?php echo htmlspecialchars($_SESSION['email']); ?>
        </div>
      <?php else: ?>
        <div class="font-bold text-white text-lg">Invitado</div>
        <div class="text-xs text-gray-400">No has iniciado sesión</div>
      <?php endif; ?>
    </div>
  </div>

  <hr class="border-purple-500/20 my-4">

  <div class="flex flex-col gap-2">
    <?php if (isset($_SESSION['nombre'])): ?>
      <a href="logout.php" class="bg-red-600/20 hover:bg-red-600 text-red-400 hover:text-white px-4 py-3 rounded-xl text-center transition-all duration-300 border border-red-600/30 hover:border-red-600 flex items-center justify-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
        Cerrar sesión
      </a>
    <?php else: ?>
      <a href="login.php" class="bg-green-600/20 hover:bg-green-600 text-green-400 hover:text-white px-4 py-3 rounded-xl text-center transition-all duration-300 border border-green-600/30 hover:border-green-600 flex items-center justify-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
        Iniciar sesión
      </a>
    <?php endif; ?>
    
    <a href="historial.php" class="bg-white/5 hover:bg-purple-600/20 text-white px-4 py-3 rounded-xl text-center transition-all duration-300 border border-white/10 hover:border-purple-500/50 flex items-center justify-center gap-2">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
      Historial de pedidos
    </a>
    <a href="metodo_pago.php" class="bg-white/5 hover:bg-purple-600/20 text-white px-4 py-3 rounded-xl text-center transition-all duration-300 border border-white/10 hover:border-purple-500/50 flex items-center justify-center gap-2">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
      Método de pago
    </a>
    <a href="editar_perfil.php" class="bg-white/5 hover:bg-purple-600/20 text-white px-4 py-3 rounded-xl text-center transition-all duration-300 border border-white/10 hover:border-purple-500/50 flex items-center justify-center gap-2">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
      Editar perfil
    </a>
    
    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
    <a href="administradores.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-3 rounded-xl text-center transition-all duration-300 mt-2 flex items-center justify-center gap-2 shadow-lg shadow-purple-600/30">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
      Panel Admin
    </a>
    <?php endif; ?>
  </div>
</div>

<!-- CONTENIDO PRINCIPAL -->
<main>
  
  <!-- BURBUJAS DE COMIDA - CON GRID CORREGIDO -->
  <div class="burbujas-grid">
    <?php foreach ($categorias as $categoria): 
      $nombre = $categoria['nombre'];
      $icono = !empty($categoria['icono']) ? $categoria['icono'] : 'imagenes/default_category.png';
      $id = preg_replace('/[^a-z0-9]/', '', strtolower($nombre));
    ?>
    <button type="button" 
            id="btn-<?php echo $id; ?>" 
            class="food-button collapsed category-btn" 
            data-categoria="<?php echo htmlspecialchars($nombre); ?>"
            style="background-image: url('<?php echo htmlspecialchars($icono); ?>'); background-size: cover; background-position: center; background-repeat: no-repeat;">
        <span class="label"><?php echo htmlspecialchars(ucfirst($nombre)); ?></span>
        <div class="dropdown-content">
          <div style="padding: 15px; text-align: center; color: #7c3aed; font-weight: 500;">Cargando productos...</div>
        </div>
    </button>
    <?php endforeach; ?>
  </div>

  <!-- Dirección de entrega mejorada -->
  <div class="direccion-container" style="color: #fff; margin-bottom: 20px;">
    <label style="font-weight: 600; display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
      <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
      </svg>
      Dirección de entrega
    </label>
    <div style="display: flex; align-items: center; gap: 10px; margin-top: 6px; flex-wrap: wrap;">
      <span style="font-weight: 500; color: #fff; background: rgba(255,255,255,0.1); padding: 8px 15px; border-radius: 50px; border: 1px solid rgba(255,255,255,0.1);">
        <?php echo isset($_SESSION['direccion']) && $_SESSION['direccion'] !== "" ? htmlspecialchars($_SESSION['direccion']) : "No definida"; ?>
      </span>
      <a href="editar_perfil.php" class="btn-primary" style="background: #7c3aed; color: #fff; padding: 8px 20px; border-radius: 50px; text-decoration: none; font-size: 14px; font-weight: 500; display: inline-flex; align-items: center; gap: 5px;">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
        Cambiar
      </a>
    </div>
  </div>

  <!-- Botón de pedido mejorado -->
  <div style="margin: 25px 0;">
    <button id="submit-order" class="btn-primary" style="background: linear-gradient(135deg, #7c3aed, #a855f7); color: #fff; padding: 12px 30px; border-radius: 50px; border: none; font-weight: 600; cursor: pointer; font-size: 16px; display: inline-flex; align-items: center; gap: 10px;">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
      Realizar Pedido
    </button>
  </div>

  <!-- Lista de productos seleccionados mejorada -->
  <section style="margin-top: 30px;">
    <h3 style="color: #fff; margin-bottom: 15px; font-weight: 600; font-size: 1.2rem; display: flex; align-items: center; gap: 8px;">
      <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
      🛒 Productos en tu pedido:
    </h3>
    <ul id="order-list" style="color: #fff; list-style: none; padding-left: 0;"></ul>
  </section>

  <!-- Total mejorado -->
  <div id="total-container" class="total-container" style="margin-top: 20px; background: linear-gradient(135deg, #7c3aed, #6d28d9); color: #fff; padding: 15px 25px; border-radius: 16px; font-weight: 700; font-size: 1.3rem; display: flex; align-items: center; justify-content: space-between;">
    <span>Total:</span>
    <span>$<span id="total-price" class="text-2xl">0.00</span></span>
  </div>
</main>

<script>
// --- Variables del servidor en JS ---
const USUARIO_ID = <?php echo json_encode($usuario_id_js); ?>;
const DIRECCION = <?php echo json_encode($direccion_js); ?>;

let totalPrice = 0;
const addedItems = [];

function formatMoney(v) { 
  return Number(v).toFixed(2); 
}

// Agregar item al pedido (mejorado visualmente)
function addItem(nombre, precio) {
  precio = parseFloat(precio);
  const orderList = document.getElementById('order-list');

  const li = document.createElement('li');
  
  const span = document.createElement('span');
  span.innerHTML = `<span style="font-weight: 600;">${nombre}</span> <span style="color: #a78bfa;">$${formatMoney(precio)}</span>`;

  const removeBtn = document.createElement('button');
  removeBtn.className = 'remove';
  removeBtn.innerHTML = '✕';
  removeBtn.setAttribute('aria-label', 'Eliminar producto');
  
  removeBtn.onclick = () => {
    orderList.removeChild(li);
    totalPrice -= precio;
    updateTotal();
    const idx = addedItems.findIndex(i => i.nombre === nombre && i.precio === precio);
    if (idx > -1) addedItems.splice(idx, 1);
  };

  li.appendChild(span);
  li.appendChild(removeBtn);
  orderList.appendChild(li);

  totalPrice += precio;
  addedItems.push({ nombre, precio });
  updateTotal();
}

function updateTotal() {
  document.getElementById('total-price').textContent = formatMoney(totalPrice);
}

// --- Cargar opciones para cada categoría (mejorado) ---
async function loadOptions(categoria, buttonEl) {
  const dropdown = buttonEl.querySelector('.dropdown-content');
  dropdown.innerHTML = '<div style="padding: 20px; text-align: center;"><div style="display: inline-block; width: 30px; height: 30px; border: 3px solid #7c3aed; border-top-color: transparent; border-radius: 50%; animation: spin 1s linear infinite;"></div><div style="margin-top: 10px; color: #7c3aed;">Cargando productos...</div></div>';
  
  // Agregar animación spin si no existe
  if (!document.querySelector('#spin-animation')) {
    const style = document.createElement('style');
    style.id = 'spin-animation';
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);
  }
  
  try {
    const res = await fetch('get_opciones.php?tipo=' + encodeURIComponent(categoria));
    if (!res.ok) throw new Error('Error en respuesta');
    const data = await res.json();
    
    if (data.error) { 
      dropdown.innerHTML = `<div style="padding: 20px; text-align: center; color: #ef4444; background: rgba(239,68,68,0.1); border-radius: 10px;">${data.error}</div>`; 
      return; 
    }
    
    if (!Array.isArray(data) || data.length === 0) { 
      dropdown.innerHTML = '<div style="padding: 20px; text-align: center; color: #9ca3af;">No hay productos disponibles</div>'; 
      return; 
    }

    dropdown.innerHTML = '';
    data.forEach(item => {
      const div = document.createElement('div');
      div.className = 'dropdown-item';
      
      const defaultImage = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'48\' height=\'48\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23999\' stroke-width=\'1\'%3E%3Crect x=\'2\' y=\'2\' width=\'20\' height=\'20\' rx=\'2.18\'/%3E%3Cline x1=\'18\' y1=\'2\' x2=\'18\' y2=\'22\'/%3E%3Cline x1=\'6\' y1=\'2\' x2=\'6\' y2=\'22\'/%3E%3C/svg%3E';
      
      div.innerHTML = `
        <div style="display:flex; align-items:center; gap:12px; flex:1;">
          <img src="${item.imagen || defaultImage}" 
               alt="${item.nombre}"
               onerror="this.src='${defaultImage}'"
               style="width:50px; height:50px; object-fit:cover; border-radius:10px;">
          <div>
            <div style="font-weight:600; font-size:14px;">${item.nombre}</div>
            <div style="font-size:12px; color:#666; margin-top:2px;">${item.descripcion ? item.descripcion.substring(0, 30) + (item.descripcion.length > 30 ? '...' : '') : ''}</div>
          </div>
        </div>
        <div style="font-weight:700; color:#7c3aed; background: rgba(124,58,237,0.1); padding: 4px 10px; border-radius: 20px;">$${Number(item.precio).toFixed(2)}</div>
      `;
      
      div.onclick = (e) => {
        e.stopPropagation();
        addItem(item.nombre, item.precio);
        buttonEl.classList.remove('expanded');
        buttonEl.classList.add('collapsed');
      };
      
      dropdown.appendChild(div);
    });

  } catch (err) {
    console.error(err);
    dropdown.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444; background: rgba(239,68,68,0.1); border-radius: 10px;">Error de conexión</div>';
  }
}

// --- Toggle dropdowns (igual que antes) ---
document.querySelectorAll('.category-btn').forEach(btn => {
  btn.addEventListener('click', async function(e) {
    e.stopPropagation();
    const isExpanded = this.classList.contains('expanded');
    
    document.querySelectorAll('.food-button.expanded').forEach(b => { 
      b.classList.remove('expanded'); 
      b.classList.add('collapsed'); 
    });
    
    if (isExpanded) {
      this.classList.remove('expanded');
      this.classList.add('collapsed');
      return;
    }
    
    this.classList.remove('collapsed');
    this.classList.add('expanded');
    
    const categoria = this.dataset.categoria;
    const dropdown = this.querySelector('.dropdown-content');
    
    if (!dropdown.dataset.loaded) {
      await loadOptions(categoria, this);
      dropdown.dataset.loaded = '1';
    }
  });
});

// --- Enviar pedido (GUARDAR SOLAMENTE, NO PAGAR) ---
document.getElementById('submit-order').addEventListener('click', async function() {
    if (!USUARIO_ID || USUARIO_ID === 0) { 
        alert('❌ Necesitás iniciar sesión para realizar un pedido.'); 
        window.location.href = 'login.php';
        return; 
    }
    
    if (addedItems.length === 0) { 
        alert('❌ Agregá al menos un producto a tu pedido.'); 
        return; 
    }

    if (!DIRECCION || DIRECCION === "No definida") {
        alert('❌ Necesitás definir una dirección de entrega.');
        window.location.href = 'editar_perfil.php';
        return;
    }

    // Mostrar indicador de carga
    const btn = this;
    const originalText = btn.innerHTML;
    btn.innerHTML = '⏳ Guardando pedido...';
    btn.disabled = true;

    try {
        // Guardar el pedido en la base de datos
        const response = await fetch('guardar_pedido.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                items: addedItems,
                direccion: DIRECCION,
                total: totalPrice
            })
        });

        const data = await response.json();

        if (data.success) {
            // Guardar el ID del pedido en sessionStorage para usarlo después
            sessionStorage.setItem('ultimo_pedido_id', data.pedido_id);
            
            // Limpiar el carrito visual
            document.getElementById('order-list').innerHTML = '';
            addedItems.length = 0;
            totalPrice = 0;
            updateTotal();
            
            // Redirigir a la página de métodos de pago
            window.location.href = 'metodo_pago.php';
        } else {
            alert('❌ Error al guardar el pedido: ' + data.message);
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error de conexión al guardar el pedido');
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});


// --- Panel de usuario ---
const userBtn = document.getElementById('user-btn');
const userPanel = document.getElementById('apps-iframe-container');

userBtn.addEventListener('click', function(e) {
  e.stopPropagation();
  const rect = userBtn.getBoundingClientRect();
  const padding = 8;
  const panelWidth = 320;
  const viewportW = window.innerWidth;
  
  let left = rect.right + padding;
  if (left + panelWidth > viewportW) {
    left = rect.left - panelWidth - padding;
  }
  
  userPanel.style.left = `${left}px`;
  userPanel.style.top = `${rect.bottom + 8}px`;
  userPanel.style.display = userPanel.style.display === 'block' ? 'none' : 'block';
});

document.addEventListener('click', () => { 
  userPanel.style.display = 'none'; 
});

// --- Notificaciones ---
const notifUserBtn = document.getElementById('notifications-user-btn');
if (notifUserBtn) {
  notifUserBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    window.location.href = 'notificaciones_usuario.php';
  });
}

// Check notificaciones cada 30 segundos
setInterval(function() {
  if (USUARIO_ID) {
    fetch('check_notificaciones.php')
      .then(response => response.json())
      .then(data => {
        const btn = document.getElementById('notifications-user-btn');
        let badge = btn.querySelector('.notification-badge');
        
        if (data.nuevas > 0) {
          if (badge) {
            badge.textContent = data.nuevas;
          } else {
            badge = document.createElement('span');
            badge.className = 'notification-badge';
            badge.textContent = data.nuevas;
            btn.appendChild(badge);
          }
        } else if (badge) {
          badge.remove();
        }
      });
  }
}, 30000);
</script>

</body>
</html>