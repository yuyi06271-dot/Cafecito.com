<?php
declare(strict_types=1);

function render_header(string $activePage): void
{
    $pages = [
        'inicio' => ['index.php', 'Inicio'],
        'menu' => ['menu.php', 'Nuestro menú'],
        'nosotros' => ['nosotros.php', 'Nosotros'],
        'horarios' => ['index.php#horarios', 'Horarios'],
        'pedidos' => ['pedidos.php', 'Pedidos'],
    'dudas' => ['dudas.php', 'Dudas y comentarios'],
    'admin' => ['admin.php', 'Administración'],
  ];
    ?>
    <a class="skip-link" href="#main-content">Saltar al contenido</a>
    <header class="site-header">
      <a class="brand" href="index.php" aria-label="Cafecito, inicio"><span class="brand-mark">c.</span><span>cafecito<span class="brand-dot">.</span></span></a>
      <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false"><span></span><span></span></button>
      <nav class="main-nav" aria-label="Navegación principal">
        <?php foreach ($pages as $key => [$url, $label]): ?>
          <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"<?= $key === 'admin' ? ' id="admin-nav-link" hidden' : '' ?><?= $key === 'pedidos' ? ' id="orders-nav-link" hidden' : '' ?><?= $activePage === $key ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="account-actions">
    <button class="profile-trigger" id="account-button" type="button" aria-haspopup="true" aria-expanded="false">
      <span class="profile-avatar" id="profile-avatar"></span>
      <span class="profile-name" id="profile-name">Iniciar sesión</span>
      <span class="profile-caret">▾</span>
    </button>
    <div class="profile-dropdown" id="profile-dropdown" hidden>
      <div class="profile-header">
        <span class="profile-avatar large" id="profile-avatar-large"></span>
        <div class="profile-fullname" id="profile-fullname"></div>
        <div class="profile-role" id="profile-role"></div>
      </div>
      <a class="profile-action admin-panel-link" id="admin-panel-link" href="admin.php" hidden>Panel de Administración</a>
      <a class="profile-option" href="pedidos.php">Mis pedidos</a>
      <hr class="profile-divider">
      <a class="profile-option" href="#" id="profile-link">Perfil</a>
      <button class="profile-option" id="logout-button" type="button">Cerrar sesión</button>
    </div>
  </div>
    </header>
    <?php
}

function render_footer(): void
{
    ?>
    <footer class="site-footer">
      <a class="brand footer-brand" href="index.php"><span class="brand-mark">c.</span><span>cafecito<span class="brand-dot">.</span></span></a>
      <p>Un sorbito de felicidad, todos los días.</p>
      <span class="copyright">© 2025 Cafecito. Hecho con cariño.</span>
    </footer>
    <div class="toast" role="status" aria-live="polite"></div>
    <?php
}

function render_auth_dialog(): void
{
    ?>
    <dialog class="auth-dialog" id="auth-dialog" aria-labelledby="auth-title">
      <button class="dialog-close" id="close-auth" type="button" aria-label="Cerrar">×</button>
      <span class="eyebrow">BIENVENIDO A CAFECITO</span>
      <h2 id="auth-title">Inicia sesión</h2>
      <form id="auth-form">
        <label>Correo electrónico<input name="email" type="email" autocomplete="email" maxlength="190" required></label>
        <label>Contraseña<input name="password" type="password" autocomplete="current-password" minlength="10" maxlength="72" required></label>
        <label class="register-only" hidden>Nombre<input name="name" autocomplete="name" maxlength="100"></label>
        <button class="button button-primary" type="submit" id="auth-submit">Iniciar sesión <span aria-hidden="true">→</span></button>
      </form>
      <p class="auth-switch"><span id="auth-switch-prompt">¿Aún no tienes cuenta?</span> <button id="auth-switch" type="button">Crear cuenta de cliente</button></p>
      <p class="auth-hint">Las cuentas de administrador y barista las crea el administrador del sistema.</p>
    </dialog>
    <script type="module" src="script.js?v=<?= (int) filemtime(__DIR__ . '/script.js') ?>"></script>
    <?php
}
