<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Visita Cafecito en Calle Bonita 123. Abrimos todos los días de 8 a. m. a 8 p. m.">
  <title>Visítanos — Cafecito</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <?php render_header('visitanos'); ?>
  <main class="page-main visit-page" id="main-content">
    <section class="visit-section section-pad">
      <div class="visit-card"><div><span class="eyebrow">TU MESA TE ESPERA</span><h1>¿Nos tomamos<br>un <em>cafecito?</em></h1><p>Ven por el café. Quédate por el momento.</p></div><div class="visit-details"><p><span>⌖</span> Calle Bonita 123, Centro</p><p><span>◷</span> Lun–Dom · 8:00 a. m. – 8:00 p. m.</p><a class="button button-primary" href="https://maps.google.com/?q=cafeteria" target="_blank" rel="noreferrer">Cómo llegar <span aria-hidden="true">↗</span></a></div><div class="visit-flower" aria-hidden="true">✳</div></div>
    </section>
    <section class="visit-extra section-pad">
      <div><span class="eyebrow">TE ESPERAMOS</span><h2>Un café rico,<br><em>muy cerquita.</em></h2><p>Ven a visitarnos, pide tu favorito y disfruta un ratito para ti.</p><a class="text-link" href="menu.php">Mira el menú <span aria-hidden="true">↗</span></a></div>
      <div class="visit-note"><span aria-hidden="true">☼</span><p>Abierto todos los días</p><strong>8:00 a. m. — 8:00 p. m.</strong></div>
    </section>
  </main>
  <?php render_footer(); render_auth_dialog(); ?>
</body>
</html>
