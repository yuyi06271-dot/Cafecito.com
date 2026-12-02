<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Envía comentarios a Cafecito o reporta insumos faltantes.">
  <title>Mensajes y reportes — Cafecito</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css?v=<?= (int) filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body>
  <?php render_header('dudas'); ?>
  <main class="page-main communication-page" id="main-content">
    <section class="communication-hero section-pad">
      <div>
        <span class="eyebrow"><span class="eyebrow-line"></span> COMUNICACIÓN DIRECTA</span>
        <h1>Estamos para<br><em>escucharte.</em></h1>
        <p id="communication-intro">Inicia sesión para enviar un mensaje o consultar tus herramientas de operación.</p>
      </div>
      <div class="communication-hero-art" aria-hidden="true">
        <span>✳</span><strong>c.</strong><small>CAFECITO</small>
      </div>
    </section>

    <section class="communication-workspace section-pad" id="communication-workspace">
      <section class="communication-panel" id="customer-report-panel" hidden>
        <div class="communication-heading">
          <div><span class="eyebrow">CONTACTO CON ADMINISTRACIÓN</span><h2>Cuéntanos qué ocurrió</h2></div>
        </div>
        <form class="message-form" id="customer-report-form">
          <label class="form-field-wide">Asunto
            <input name="subject" maxlength="160" placeholder="Queja, comentario, duda o sugerencia" required>
          </label>
          <label class="form-field-wide">Mensaje
            <textarea name="message" maxlength="4000" rows="7" placeholder="Escribe tu mensaje..." required></textarea>
          </label>
          <div class="message-form-footer">
            <small>El mensaje se guardará en el sistema y se notificará a administración por SMS.</small>
            <button class="button button-primary" type="submit">Enviar mensaje <span aria-hidden="true">→</span></button>
          </div>
        </form>
      </section>

      <section class="communication-panel" id="supply-report-panel" hidden>
        <div class="communication-heading">
          <div><span class="eyebrow">OPERACIÓN DE LA TIENDA</span><h2>Insumos faltantes</h2></div>
        </div>
        <form class="staff-report-form" id="supply-report-form">
          <label class="form-field-wide">Ingredientes e insumos por reponer
            <textarea name="message" maxlength="4000" rows="8" placeholder="Incluye el nombre del insumo y la cantidad necesaria..." required></textarea>
          </label>
          <div class="message-form-footer form-field-wide">
            <small>El reporte se guardará y notificará a administración por SMS. Solo administración puede consultar el historial.</small>
            <button class="button button-primary" type="submit">Enviar reporte <span aria-hidden="true">→</span></button>
          </div>
        </form>
      </section>

      <section class="communication-panel" id="admin-reports-panel" hidden>
        <div class="communication-heading">
          <div><span class="eyebrow">VISTA EXCLUSIVA DE ADMINISTRACIÓN</span><h2>Reportes Internos</h2></div>
        </div>
        <div class="internal-reports-list" id="admin-reports-list" aria-live="polite"></div>
      </section>

      <p class="communication-access-message" id="communication-access-message">
        Inicia sesión con una cuenta autorizada para acceder a esta sección.
      </p>
    </section>
  </main>
  <?php render_footer(); render_auth_dialog(); ?>
</body>
</html>
