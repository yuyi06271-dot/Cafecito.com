<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Consulta el avance y las estaciones de preparación de tus pedidos.">
  <title>Pedidos — Cafecito</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css?v=<?= (int) filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body>
  <?php render_header('pedidos'); ?>
  <main class="page-main communication-page" id="main-content">
    <div id="orders-workspace" hidden>
    <section class="communication-hero section-pad">
      <div>
        <span class="eyebrow"><span class="eyebrow-line"></span> SEGUIMIENTO EN TIEMPO REAL</span>
        <h1>Pedidos<br><em>Cafecito.</em></h1>
        <p id="orders-intro">Consulta el estado de preparación, recepción y entrega.</p>
      </div>
      <a class="button button-light" href="dudas.php">Mensajes y reportes <span aria-hidden="true">→</span></a>
    </section>

    <section class="communication-workspace section-pad">
      <div class="communication-panel" id="customer-orders-panel" hidden>
        <div class="communication-heading"><div><span class="eyebrow">TU CUENTA</span><h2>Mis pedidos</h2></div></div>
        <div class="workflow-orders" id="customer-order-list" aria-live="polite"></div>
      </div>

      <div class="communication-panel" id="operations-orders-panel" hidden>
        <div class="communication-heading">
          <div><span class="eyebrow" id="operations-eyebrow">PREPARACIÓN</span><h2 id="operations-title">Pedidos activos</h2></div>
          <span class="communication-status"><i></i> Actualización automática</span>
        </div>
        <div class="operations-notifications" id="operations-notifications" hidden></div>
        <div class="workflow-orders" id="operations-order-list" aria-live="polite"></div>
      </div>

      <div class="communication-panel" id="manager-staff-panel" hidden>
        <div class="communication-heading"><div><span class="eyebrow">PERSONAL OPERATIVO</span><h2>Equipo de turno</h2></div></div>
        <div class="manager-staff-list" id="manager-staff-list"></div>
      </div>

      <div class="communication-panel admin-performance-panel" id="admin-performance-panel" hidden>
        <div class="communication-heading"><div><span class="eyebrow">VISTA ADMINISTRATIVA EXCLUSIVA</span><h2>Rendimiento e historial</h2></div></div>
        <div class="performance-grid">
          <section><h3>Promedio por producto</h3><div id="performance-products"></div></section>
          <section><h3>Promedio por empleado</h3><div id="performance-employees"></div></section>
        </div>
        <h3>Historial completo de pedidos</h3>
        <div class="orders-history-list" id="orders-history"></div>
        <h3>Eventos de preparación y entrega</h3>
        <div class="orders-history-list" id="station-event-history"></div>
      </div>
    </section>
    </div>
  </main>
  <p class="communication-access-message" id="orders-access-message">Inicia sesión con una cuenta para consultar los pedidos.</p>
  <?php render_footer(); render_auth_dialog(); ?>
</body>
</html>
