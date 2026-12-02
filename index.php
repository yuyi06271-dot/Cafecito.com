<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Cafecito: café de especialidad, pastelería artesanal y momentos para disfrutar sin prisa.">
  <title>Cafecito — Un rincón para disfrutar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <?php render_header('inicio'); ?>
  <main id="main-content">
    <section class="hero" id="inicio">
      <div class="hero-content">
        <span class="eyebrow"><span class="eyebrow-line"></span> CAFÉ HECHO CON CARIÑO</span>
        <h1>Un buen café<br>lo <em>cambia todo.</em></h1>
        <p>Tu pausa favorita está aquí. Café de especialidad, algo rico y ese ratito que es solo para ti.</p>
        <div class="hero-actions"><a class="button button-primary" href="menu.php">Descubre el menú <span aria-hidden="true">→</span></a><a class="text-link" href="nosotros.php">Conoce Cafecito <span aria-hidden="true">↗</span></a></div>
        <div class="hero-note"><div class="avatar-stack"><span>☕</span><span>♡</span><span>✿</span></div><div><strong>Un lugar para volver</strong><small>Preparado con amor, todos los días</small></div></div>
      </div>
      <div class="hero-visual" role="img" aria-label="Taza de café junto a un croissant recién horneado">
        <div class="hero-photo"></div><div class="photo-label"><span class="photo-label-icon">✳</span><span>Tu momento<br><strong>favorito del día</strong></span></div>
        <div class="floating-stamp"><span>CAFÉ<br>CON<br>AMOR</span><span class="stamp-star">✳</span></div>
      </div>
      <a class="scroll-cue" href="menu.php"><span class="scroll-line"></span> DESCUBRE NUESTRO MENÚ</a>
    </section>
    <section class="home-promotions section-pad" id="home-promotions" aria-label="Ofertas y anuncios" hidden>
      <div class="home-promotion-track" id="home-promotion-track" aria-live="polite"></div>
      <div class="home-promotion-controls" id="home-promotion-controls" hidden>
        <button type="button" class="promotion-arrow" id="promotion-previous" aria-label="Anuncio anterior">←</button>
        <div class="promotion-dots" id="promotion-dots" aria-label="Elegir anuncio"></div>
        <button type="button" class="promotion-arrow" id="promotion-next" aria-label="Anuncio siguiente">→</button>
      </div>
    </section>
    <section class="home-highlight section-pad">
      <div><span class="eyebrow">UN POQUITO DE FELICIDAD</span><h2>Tu pausa favorita<br>está <em>más cerca.</em></h2></div>
      <a class="button button-primary" href="menu.php">Explorar el menú <span aria-hidden="true">→</span></a>
    </section>
    <section class="home-hours section-pad" id="horarios" aria-label="Horarios de atención">
      <div><span class="eyebrow">HORARIOS</span><h2>Te esperamos<br><em>todos los días.</em></h2></div>
      <div class="home-hours-detail"><p><span aria-hidden="true">◷</span> Lun–Dom · 8:00 a. m. – 8:00 p. m.</p><p><span aria-hidden="true">⌖</span> Calle Bonita 123, Centro</p></div>
    </section>
  </main>
  <?php render_footer(); render_auth_dialog(); ?>
</body>
</html>
