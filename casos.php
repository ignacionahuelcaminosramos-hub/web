<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rattatuil · Documentación del sistema</title>
  <!-- Tailwind via CDN + custom smooth & glassmorphism -->
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      background: #0b0f17;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .glass-panel {
      background: rgba(18, 25, 40, 0.7);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border: 1px solid rgba(74, 144, 226, 0.15);
      border-radius: 2rem;
      box-shadow: 0 25px 40px -12px rgba(0, 0, 0, 0.7);
    }
    .glass-card {
      background: rgba(12, 20, 35, 0.65);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid rgba(0, 180, 255, 0.1);
      border-radius: 1.75rem;
      transition: all 0.15s ease;
    }
    .glass-card:hover {
      border-color: rgba(0, 191, 255, 0.25);
      background: rgba(20, 30, 50, 0.75);
    }
    .badge-critico {
      background: rgba(220, 38, 38, 0.2);
      color: #fca5a5;
      border: 1px solid rgba(248, 113, 113, 0.3);
    }
    .badge-alto {
      background: rgba(245, 158, 11, 0.15);
      color: #fcd34d;
      border: 1px solid rgba(245, 158, 11, 0.3);
    }
    .badge-moderado {
      background: rgba(16, 185, 129, 0.1);
      color: #6ee7b7;
      border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .burbuja-categoria {
      background: rgba(30, 41, 59, 0.7);
      border-radius: 999px;
      padding: 0.5rem 1.5rem;
      backdrop-filter: blur(4px);
      border: 1px solid rgba(56, 189, 248, 0.2);
      font-weight: 500;
    }
    hr {
      border-color: rgba(255,255,255,0.05);
    }
  </style>
</head>
<body class="text-gray-200 antialiased p-5 lg:p-8">

  <!-- contenedor principal estilo docs -->
  <div class="max-w-7xl mx-auto space-y-8">

    <!-- header con nombre y resumen glassmorphism -->
    <div class="glass-panel p-8 lg:p-10">
      <h1 class="text-5xl lg:text-6xl font-bold bg-gradient-to-r from-blue-300 via-sky-300 to-cyan-200 inline-block text-transparent bg-clip-text tracking-tight">Rattatuil</h1>
      <p class="text-2xl text-blue-200/80 mt-2 font-light">Sistema de delivery · gestión de pedidos y notificaciones</p>
      <div class="grid md:grid-cols-2 gap-8 mt-8 text-gray-300">
        <div>
          <p class="text-sky-200 font-semibold text-lg mb-1">📋 Resumen ejecutivo</p>
          <p class="leading-relaxed">Plataforma web para pedidos de comida con experiencia optimizada para clientes y panel de control completo para administradores. Categorías dinámicas, seguimiento en tiempo real, notificaciones push y gestión total de productos, usuarios y pedidos.</p>
        </div>
        <div>
          <p class="text-sky-200 font-semibold text-lg mb-1">🎯 Objetivo principal</p>
          <p class="leading-relaxed">Optimizar la cadena de delivery mediante interfaz intuitiva (burbujas de categorías, temporizadores visuales) y entregar control absoluto al negocio con estadísticas, CRUDs y envío de notificaciones personalizadas.</p>
        </div>
      </div>
    </div>

    <!-- 17. CASOS DE USO (tabla principal, imagen referencia) -->
    <div class="glass-panel p-7 lg:p-9">
      <div class="flex items-center gap-3 mb-6">
        <span class="text-4xl">📌</span>
        <h2 class="text-3xl font-semibold text-white tracking-tight">17. Casos de uso del sistema</h2>
        <span class="ml-auto text-xs bg-white/10 px-4 py-1.5 rounded-full text-sky-200 border border-white/20">actor · descripción</span>
      </div>

      <!-- tabla estilo documento con bordes suaves -->
      <div class="overflow-x-auto rounded-2xl border border-white/5">
        <table class="w-full text-sm text-left">
          <thead class="bg-sky-900/30 text-sky-100 text-sm uppercase tracking-wider">
            <tr>
              <th scope="col" class="px-6 py-4">Caso de uso</th>
              <th scope="col" class="px-6 py-4">Actor</th>
              <th scope="col" class="px-6 py-4">Descripción breve</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <!-- datos extraídos exactamente de la tabla imagen + completados -->
            <tr class="glass-card hover:bg-white/5 transition rounded-xl"><td class="px-6 py-3 font-medium">Registrar usuario</td><td class="px-6 py-3">Cliente/Admin</td><td class="px-6 py-3 text-gray-300">Registro mediante email con validaciones</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Iniciar sesión</td><td class="px-6 py-3">Cliente</td><td class="px-6 py-3 text-gray-300">Acceso al sistema con credenciales</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Ver menú</td><td class="px-6 py-3">Cliente</td><td class="px-6 py-3 text-gray-300">Visualización de productos por categorías dinámicas</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Hacer pedido</td><td class="px-6 py-3">Cliente</td><td class="px-6 py-3 text-gray-300">Selección de productos y confirmación</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Gestionar estado de pedido</td><td class="px-6 py-3">Admin</td><td class="px-6 py-3 text-gray-300">Cambio de estado y temporizador automático</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Ver historial</td><td class="px-6 py-3">Cliente/Admin</td><td class="px-6 py-3 text-gray-300">Lista de pedidos anteriores con detalles</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Gestionar productos</td><td class="px-6 py-3">Admin</td><td class="px-6 py-3 text-gray-300">CRUD completo de productos</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Gestionar categorías</td><td class="px-6 py-3">Admin</td><td class="px-6 py-3 text-gray-300">CRUD completo con activación y orden</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Gestionar usuarios</td><td class="px-6 py-3">Admin</td><td class="px-6 py-3 text-gray-300">CRUD, cambio de rol, bloqueo</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Enviar notificaciones</td><td class="px-6 py-3">Admin</td><td class="px-6 py-3 text-gray-300">Notificaciones masivas y personalizadas</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Ver notificaciones</td><td class="px-6 py-3">Cliente</td><td class="px-6 py-3 text-gray-300">Centro de notificaciones con marcado</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-6 py-3 font-medium">Editar perfil</td><td class="px-6 py-3">Cliente</td><td class="px-6 py-3 text-gray-300">Modificación de datos personales y foto</td></tr>
          </tbody>
        </table>
      </div>
      <p class="text-xs text-gray-500 mt-4 italic">Referencia: tabla original del documento (WhatsApp Image 17.31.33.jpeg)</p>
    </div>

    <!-- 13. CUADRO DE ADMINISTRACIÓN DE RIESGOS (dos imágenes coinciden) -->
    <div class="glass-panel p-7 lg:p-9">
      <div class="flex items-center gap-3 mb-6">
        <span class="text-4xl">⚠️</span>
        <h2 class="text-3xl font-semibold text-white tracking-tight">13. Cuadro de administración de riesgos</h2>
        <span class="ml-auto text-xs bg-white/10 px-4 py-1.5 rounded-full text-amber-200 border border-white/20">probabilidad · impacto · mitigación</span>
      </div>

      <div class="overflow-x-auto rounded-2xl border border-white/5">
        <table class="w-full text-sm text-left">
          <thead class="bg-amber-900/30 text-amber-100 text-sm uppercase tracking-wider">
            <tr>
              <th class="px-5 py-4">Riesgo</th>
              <th class="px-5 py-4">Probabilidad</th>
              <th class="px-5 py-4">Impacto</th>
              <th class="px-5 py-4">Nivel de riesgo</th>
              <th class="px-5 py-4">Medidas de mitigación</th>
              <th class="px-5 py-4">Responsable</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/5">
            <!-- filas exactas de las imágenes, con badge de colores y datos literal -->
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Fallos en la conexión del servidor</td><td>Media</td><td>Alto</td><td><span class="badge-critico px-3 py-1 rounded-full text-xs font-semibold">Crítico</span></td><td>Implementar recientes y mensajes de error claros</td><td>Equipo de Bañera</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Retraso en la entrega por parte del repartidor</td><td>Alta</td><td>Medio</td><td><span class="badge-alto px-3 py-1 rounded-full text-xs font-semibold">Alto</span></td><td>Temporizador en tiempo real para seguimiento</td><td>Equipo de Operaciones</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Problemas de seguridad y privacidad</td><td>Media</td><td>Alto</td><td><span class="badge-critico px-3 py-1 rounded-full text-xs">Crítico</span></td><td>Contraseñas hashesadas, validación de sesiones</td><td>Equipo de Seguridad</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Baja calidad o errores en la app</td><td>Media</td><td>Medio</td><td><span class="badge-moderado px-3 py-1 rounded-full text-xs">Moderado</span></td><td>Testing continuo, mensajes de error amigables</td><td>Equipo de Aplicaciones</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Cancelación frecuente de pedidos</td><td>Alta</td><td>Bajo</td><td><span class="badge-moderado px-3 py-1 rounded-full text-xs">Moderado</span></td><td>Gestión de estados (Cancelado) implementada</td><td>Equipo de Integración</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Mala experiencia del usuario (UX/UI)</td><td>Media</td><td>Medio</td><td><span class="badge-moderado px-3 py-1 rounded-full text-xs">Moderado</span></td><td>Diseño moderno, feedback visual, pruebas</td><td>Equipo de Usuarios</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Problemas con métodos de pago</td><td>Baja</td><td>Alto</td><td><span class="badge-moderado px-3 py-1 rounded-full text-xs">Moderado</span></td><td>(Pendiente para futura versión)</td><td>Equipo de Finanzas</td></tr>
            <tr class="glass-card hover:bg-white/5"><td class="px-5 py-3 font-medium">Problemas legales o regulatorios</td><td>Baja</td><td>Alto</td><td><span class="badge-moderado px-3 py-1 rounded-full text-xs">Moderado</span></td><td>Asesoría legal constante</td><td>Gerencia Legal</td></tr>
          </tbody>
        </table>
      </div>
      <div class="flex flex-wrap gap-6 mt-5 text-xs text-gray-400">
        <span>📸 Fuente: WhatsApp Image 17.31.06.jpeg / Screenshot_1171.png</span>
        <span class="flex items-center gap-2"><span class="inline-block w-3 h-3 rounded-full bg-red-400/50"></span> Crítico <span class="w-3 h-3 rounded-full bg-amber-400/50 ml-2"></span> Alto <span class="w-3 h-3 rounded-full bg-emerald-400/50 ml-2"></span> Moderado</span>
      </div>
    </div>

    <!-- extracto de insumos, costos e infraestructura (pincelada general) -->
    <div class="grid md:grid-cols-2 gap-6">
      <div class="glass-panel p-6">
        <h3 class="text-xl font-medium text-white flex items-center gap-2">⚙️ Requerimientos & infraestructura</h3>
        <ul class="list-disc list-inside mt-3 space-y-1 text-gray-300 text-sm">
          <li>PHP, JavaScript, TailwindCSS, MySQL</li>
          <li>Servidor Apache / nginx, certificado SSL gratuito</li>
          <li>Hosting estimado: $6000 – $12000 ARS/mes</li>
          <li>Base de datos en la nube (escalable)</li>
          <li>Diseño responsive, glassmorphism, AJAX</li>
        </ul>
      </div>
      <div class="glass-panel p-6">
        <h3 class="text-xl font-medium text-white flex items-center gap-2">📦 Módulos destacados</h3>
        <ul class="list-disc list-inside mt-3 space-y-1 text-gray-300 text-sm">
          <li>CRUD categorías dinámicas (orden, activación)</li>
          <li>Pedidos con temporizador + historial con badges</li>
          <li>Centro de notificaciones en tiempo real</li>
          <li>Panel administración con filtros y stats</li>
          <li>Edición de perfil con foto y validaciones</li>
        </ul>
      </div>
    </div>

    <!-- pie con observaciones y resumen de costos -->
    <div class="glass-panel p-6 flex flex-wrap justify-between items-center text-sm text-gray-400">
      <div class="flex items-center gap-4">
        <span class="bg-blue-500/10 text-blue-300 px-4 py-2 rounded-full">🕒 estimación 5–6 meses (1 persona)</span>
        <span class="bg-purple-500/10 text-purple-300 px-4 py-2 rounded-full">🔐 asesoría legal / tutoría CDTIC’s</span>
      </div>
      <div class="text-right">
        <span class="text-gray-500">costos mensuales aproximados:</span>
        <span class="font-mono text-white/80 ml-2">$28k – $90k ARS (hosting+pub+dom)</span>
      </div>
    </div>

    <!-- fin del documento ficticio, pero con estilo Rattatuil -->
    <div class="text-center text-gray-600 text-xs pt-4 border-t border-white/5">
      Rattatuil · documentación funcional · casos de uso y riesgos · versión 1.0 – (basado en imágenes provistas)
    </div>
  </div>
</body>
</html>