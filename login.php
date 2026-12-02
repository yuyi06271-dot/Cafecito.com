<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cafecito — Iniciar sesión</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <?php render_header('inicio'); ?>
  <main id="main-content"></main>
  <?php render_footer(); render_auth_dialog(); ?>
  <script>window.addEventListener('load',()=>{const b=document.querySelector('#auth-dialog'); if(b && typeof b.showModal==='function') b.showModal();});</script>
</body>
</html>
