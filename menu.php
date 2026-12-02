<?php
declare(strict_types=1);
require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Explora el menú de Cafecito y ordena tus bebidas y productos favoritos.">
  <script>window.CAFECITO_STRIPE_PUBLIC_KEY = <?= json_encode(getenv('CAFECITO_STRIPE_PUBLIC_KEY') ?: '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="https://js.stripe.com/v3/" defer></script>
  <title>Nuestro menú — Cafecito</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css?v=<?= (int) filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body>
  <?php render_header('menu'); ?>
  <main class="page-main" id="main-content">
    <div class="menu-layout">
      <section class="menu-section section-pad" id="menu">
        <div class="menu-intro">
          <div class="menu-intro-copy">
            <span class="eyebrow"><span class="eyebrow-line"></span> PREPARADO CON CARIÑO</span>
            <h1>Nuestro<br><em>menú.</em></h1>
            <p>Un antojo para cada momento. Elige algo rico y deja que nosotros pongamos el cariño.</p>
            <a class="menu-intro-link" href="#category-nav">Explora las categorías <span aria-hidden="true">↓</span></a>
          </div>
          <div class="menu-intro-art" aria-hidden="true">
            <span class="menu-intro-sparkle sparkle-one">✳</span>
            <span class="menu-intro-cup">☕</span>
            <span class="menu-intro-bean bean-one">●</span>
            <span class="menu-intro-bean bean-two">●</span>
            <span class="menu-intro-stamp">HECHO<br>CON<br>AMOR</span>
          </div>
          <div class="menu-intro-footer"><span>☼ &nbsp;Tu pausa favorita</span><span><strong id="menu-category-count">7</strong> categorías para disfrutar</span></div>
        </div>
        <nav class="category-nav" id="category-nav" aria-label="Categorías del menú"></nav>
        <div class="menu-categories" id="menu-categories"></div>
        <div class="menu-footer"><span>☼</span> Ingredientes frescos. Mucho cariño. Cero prisas.</div>
      </section>
      <aside class="order-panel" id="order-panel" aria-labelledby="cart-title">
        <div class="order-panel-heading">
          <div><span class="eyebrow">TU SELECCIÓN</span><h2 id="cart-title">Tu pedido</h2></div>
          <span class="cart-count" id="cart-count">0</span>
        </div>
        <p class="cart-empty" id="cart-empty">Aún no agregas productos. Elige algo rico del menú para comenzar.</p>
        <ul id="cart-items" aria-live="polite"></ul>
        <div class="order-panel-summary">
          <p class="order-total" id="cart-total">Total: $0.00</p>
          <p class="checkout-note">Paga de forma segura con tarjeta para enviar tu pedido a preparación.</p>
          <button class="button button-primary checkout-button" id="place-order" type="button" disabled>Pagar con tarjeta <span aria-hidden="true">→</span></button>
        </div>
      </aside>
    </div>
      <dialog class="customization-dialog" id="customization-dialog" aria-labelledby="customization-dialog-title">
        <form id="product-customization-form">
          <button class="dialog-close" id="close-customization" type="button" aria-label="Cerrar">×</button>
          <span class="eyebrow">HECHO A TU GUSTO</span>
          <h2 id="customization-dialog-title">Personalizar producto</h2>
          <p class="customization-product-name" id="customization-product-name"></p>
          <div class="customization-question-fields" id="customization-question-fields"></div>
          <p class="customization-surcharge-total" id="customization-surcharge-total"></p>
          <div class="customization-dialog-actions">
            <button class="button button-light" id="cancel-customization" type="button">Cancelar</button>
            <button class="button button-primary" type="submit">Agregar al pedido <span aria-hidden="true">→</span></button>
          </div>
        </form>
      </dialog>
      <section class="account-panel account-panel-page" id="account-panel" aria-live="polite" hidden>
        <h3 id="welcome-message"></h3><h4>Mis pedidos</h4><ul id="order-history"></ul>
      </section>
  </main>
  <dialog class="auth-dialog payment-dialog" id="payment-dialog" aria-labelledby="payment-title">
    <button class="dialog-close" id="close-payment" type="button" aria-label="Cerrar">×</button>
    <span class="eyebrow">PAGO SEGURO</span>
    <h2 id="payment-title">Finaliza tu pedido</h2>
    <form id="payment-form">
      <label>Teléfono mexicano (10 dígitos)
        <input name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="tel-national" required>
      </label>
      <label>¿Cómo recibirás tu pedido?
        <select name="service_type" required>
          <option value="">Selecciona una opción</option>
          <option value="recoger">Para recoger</option>
          <option value="comer_ahi">Comer ahí</option>
        </select>
      </label>
      <label>¿Cómo deseas pagar?
        <select name="payment_method" required>
          <option value="card">Tarjeta</option>
          <option value="cash">Efectivo en sucursal</option>
        </select>
      </label>
      <div id="stripe-payment-element" class="stripe-payment-element" hidden></div>
      <p class="payment-error" id="payment-error" role="status" aria-live="polite"></p>
      <button class="button button-light" id="prepare-payment" type="button">Continuar con efectivo</button>
      <button class="button button-primary" id="confirm-payment" type="submit" hidden>Pagar con tarjeta</button>
    </form>
  </dialog>
  <?php render_footer(); render_auth_dialog(); ?>
  <dialog class="receipt-dialog" id="receipt-dialog" aria-labelledby="receipt-title">
    <div class="receipt-actions">
      <button class="button button-light" id="close-receipt" type="button">Cerrar</button>
      <button class="button button-primary" id="print-receipt" type="button">Imprimir comprobante <span aria-hidden="true">▤</span></button>
    </div>
    <article class="receipt-paper" id="receipt-paper">
      <header class="receipt-header">
        <span class="receipt-brand-mark">c.</span>
        <h2 id="receipt-title">Cafecito</h2>
        <p>Un sorbito de felicidad, todos los días.</p>
      </header>
      <div class="receipt-rule"></div>
      <div class="receipt-meta">
        <p><span>Comprobante</span><strong id="receipt-number"></strong></p>
        <p><span>Fecha y hora</span><strong id="receipt-date"></strong></p>
        <p><span>Cliente</span><strong id="receipt-customer"></strong></p>
        <p><span>Teléfono</span><strong id="receipt-phone"></strong></p>
        <p><span>Entrega</span><strong id="receipt-service"></strong></p>
        <p><span>Forma de pago</span><strong id="receipt-method"></strong></p>
      </div>
      <div class="receipt-rule"></div>
      <ul class="receipt-items" id="receipt-items"></ul>
      <div class="receipt-rule"></div>
      <p class="receipt-total"><span>Total</span><strong id="receipt-total"></strong></p>
      <p class="receipt-payment-note" id="receipt-payment-note"></p>
      <p class="receipt-thanks">¡Gracias por tu compra! ☕</p>
    </article>
  </dialog>
</body>
</html>
