<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Conoce la historia y la experiencia de Cafecito, un rincón para disfrutar con calma.">
  <title>Nosotros — Cafecito</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <?php render_header('nosotros'); ?>
  <main class="page-main" id="main-content">
    <section class="story-section story-page">
      <div class="story-image" role="img" aria-label="Interior acogedor de una cafetería"></div>
      <div class="story-content"><span class="eyebrow">MÁS QUE UNA TAZA</span><h1>Un rinconcito<br>para <em>sentirte bien.</em></h1><p>En Cafecito creemos que los días se disfrutan mejor con calma, buena compañía y algo rico en la mesa. Seleccionamos nuestro café con cuidado y lo preparamos como si fuera para alguien de casa.</p><p>Cada detalle está pensado para que encuentres un momento de tranquilidad: una bebida preparada al instante, algo recién horneado y un lugar donde siempre eres bienvenido.</p><a class="button button-primary" href="menu.php">Descubre el menú <span aria-hidden="true">→</span></a><div class="story-signature">Hecho con ♥, para ti</div></div>
    </section>
    <section class="story-values section-pad">
      <span class="eyebrow">LO QUE NOS MUEVE</span>
      <div class="values-grid">
        <article><span aria-hidden="true">☕</span><h2>Café con cuidado</h2><p>Elegimos ingredientes que hacen especial cada sorbo.</p></article>
        <article><span aria-hidden="true">♡</span><h2>Hecho para compartir</h2><p>Un espacio cálido para encontrarse, descansar y disfrutar.</p></article>
        <article><span aria-hidden="true">✳</span><h2>Sin prisa</h2><p>Tu momento merece disfrutarse a tu propio ritmo.</p></article>
      </div>
    </section>
  </main>
  <?php render_footer(); render_auth_dialog(); ?>
</body>
</html>
