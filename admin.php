<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
start_app_session();
if ((current_user()['role'] ?? null) !== 'admin') {
    header('Location: menu.php');
    exit;
}

require __DIR__ . '/site_layout.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Administra los productos, precios e inventario de Cafecito.">
  <title>Administración — Cafecito</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css?v=<?= (int) filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body>
  <?php render_header('admin'); ?>
  <main class="page-main admin-page" id="main-content">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navegación de administración" hidden>
      <div class="admin-sidebar-heading">
        <span class="eyebrow">HERRAMIENTAS</span>
        <strong>Administración</strong>
      </div>
      <nav class="admin-sidebar-nav">
        <a class="admin-sidebar-link is-active" href="#admin-dashboard" data-admin-section="admin-dashboard"><span>01</span><strong>Resumen</strong><i aria-hidden="true">→</i></a>
        <a class="admin-sidebar-link" href="#product-form" data-admin-section="product-form"><span>02</span><strong>Agregar producto</strong><i aria-hidden="true">→</i></a>
        <a class="admin-sidebar-link" href="#customization-admin" data-admin-section="customization-admin"><span>03</span><strong>Preguntas y extras</strong><i aria-hidden="true">→</i></a>
        <a class="admin-sidebar-link" href="#inventory-section" data-admin-section="inventory-section"><span>04</span><strong>Inventario</strong><i aria-hidden="true">→</i></a>
        <a class="admin-sidebar-link" href="#announcements" data-admin-section="announcements"><span>05</span><strong>Ofertas y anuncios</strong><i aria-hidden="true">→</i></a>
        <a class="admin-sidebar-link" href="#staff-management" data-admin-section="staff-management"><span>06</span><strong>Personal</strong><i aria-hidden="true">→</i></a>
        <a class="admin-sidebar-link" href="#sales-history" data-admin-section="sales-history"><span>07</span><strong>Historial de ventas</strong><i aria-hidden="true">→</i></a>
      </nav>
    </aside>
    <section class="admin-section section-pad" aria-labelledby="admin-title">
      <div class="admin-page-intro">
        <div>
          <span class="eyebrow"><span class="eyebrow-line"></span> ESPACIO DE ADMINISTRACIÓN</span>
          <h1>Productos e<br><em>inventario.</em></h1>
          <p>Administra el catálogo, actualiza los precios y agrega nuevos favoritos al menú. Usa los accesos rápidos para ir directamente a cada apartado.</p>
        </div>
        <div class="admin-page-art" aria-hidden="true"><span>✳</span><strong>c.</strong><small>CAFECITO</small></div>
      </div>
      <section class="admin-dashboard" id="admin-dashboard" aria-labelledby="admin-dashboard-title" hidden>
        <div class="admin-dashboard-heading">
          <div><span class="eyebrow">RESUMEN DEL NEGOCIO</span><h2 id="admin-dashboard-title">Hoy en Cafecito</h2><p>Indicadores de ventas, pedidos, productos y existencias.</p></div>
          <span class="admin-dashboard-period">Actualizado al cargar</span>
        </div>
        <div class="admin-metrics">
          <article class="admin-metric"><span class="admin-metric-icon" aria-hidden="true">◷</span><span class="admin-metric-label">Pedidos pendientes</span><strong id="dashboard-pending-orders">—</strong><small>Pedidos recibidos por atender</small></article>
          <article class="admin-metric"><span class="admin-metric-icon" aria-hidden="true">$</span><span class="admin-metric-label">Ventas de hoy</span><strong id="dashboard-sales-today">—</strong><small id="dashboard-orders-today">0 pedidos hoy</small></article>
          <article class="admin-metric"><span class="admin-metric-icon" aria-hidden="true">☕</span><span class="admin-metric-label">Productos activos</span><strong id="dashboard-active-products">—</strong><small>Disponibles en el menú</small></article>
          <article class="admin-metric admin-metric-warning"><span class="admin-metric-icon" aria-hidden="true">!</span><span class="admin-metric-label">Poco stock</span><strong id="dashboard-low-stock-count">—</strong><small>5 unidades o menos</small></article>
        </div>
        <div class="admin-dashboard-charts">
          <article class="admin-chart-card">
            <div class="admin-chart-heading"><div><h3>Ventas de los últimos 7 días</h3><p>Importe vendido por día</p></div><span class="admin-chart-key"><i aria-hidden="true"></i> Ventas</span></div>
            <div class="admin-sales-chart" id="dashboard-sales-chart" role="img" aria-label="Gráfica de ventas de los últimos siete días"></div>
          </article>
          <article class="admin-chart-card">
            <div class="admin-chart-heading"><div><h3>Más vendidos</h3><p>Unidades en los últimos 7 días</p></div></div>
            <div class="admin-products-chart" id="dashboard-products-chart" role="img" aria-label="Productos más vendidos en los últimos siete días"></div>
          </article>
        </div>
        <section class="admin-low-stock" aria-labelledby="dashboard-low-stock-title">
          <div class="admin-chart-heading"><div><h3 id="dashboard-low-stock-title">Existencias por revisar</h3><p>Productos con cinco unidades o menos.</p></div><a class="admin-stock-link" href="#inventory-section">Ir al inventario <span aria-hidden="true">→</span></a></div>
          <div class="admin-low-stock-list" id="dashboard-low-stock-list"></div>
        </section>
      </section>
      <section class="admin-tools" id="admin-tools" aria-labelledby="admin-title" hidden>
        <div class="admin-panel-heading">
          <div><span class="eyebrow">CATÁLOGO DE CAFECITO</span><h2 id="admin-title">Gestiona tus productos</h2><p>Agrega productos, administra el inventario y define precios.</p></div>
          <span class="admin-panel-mark" aria-hidden="true">✳</span>
        </div>
        <form id="product-form" class="product-form" enctype="multipart/form-data">
          <div class="product-form-heading"><span class="form-step">01</span><div><h3>Agregar producto</h3><p>Completa la información para publicarlo en el menú.</p></div></div>
          <label class="photo-upload" for="product-photo">
            <span class="photo-preview" id="photo-preview"><span aria-hidden="true">＋</span></span>
            <span class="photo-upload-copy"><strong>Foto del producto</strong><small>JPG, PNG o WebP · máximo 5 MB</small><span class="photo-upload-button">Elegir foto</span></span>
            <input id="product-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
          </label>
          <label>Nombre del producto<input name="name" maxlength="100" placeholder="Ej. Cappuccino de la casa" required></label>
          <label>Clave del producto<input name="product_key" maxlength="64" pattern="[A-Za-z0-9._\-]{2,64}" placeholder="Ej. CAF-CAP-001" required></label>
          <label>Existencias iniciales<input name="stock_quantity" type="number" min="0" max="999999" step="1" placeholder="Ej. 20" required><small>La cantidad se descontará al confirmar cada pedido.</small></label>
          <label id="single-price-field">Precio<input name="price" type="number" min="0.01" max="9999.99" step="0.01" required></label>
          <fieldset id="drink-prices-field" class="drink-prices-field form-field-wide" hidden>
            <legend>Precios por tamaño</legend>
            <p>Asigna un precio para cada tamaño de la bebida.</p>
            <div class="drink-price-inputs">
              <label>Chico<input name="small_price" type="number" min="0.01" max="9999.99" step="0.01"></label>
              <label>Mediano<input name="medium_price" type="number" min="0.01" max="9999.99" step="0.01"></label>
              <label>Grande<input name="large_price" type="number" min="0.01" max="9999.99" step="0.01"></label>
            </div>
          </fieldset>
          <label>Categoría<select name="category" required>
            <option value="">Selecciona una categoría</option>
            <option value="Bebidas calientes">Bebidas calientes</option>
            <option value="Frappuccino">Frappuccino</option>
            <option value="Bebidas frías">Bebidas frías</option>
            <option value="Bebidas base té">Bebidas base té</option>
            <option value="Mercancía">Mercancía</option>
            <option value="Alimentos">Alimentos</option>
            <option value="Postres">Postres</option>
          </select></label>
          <label class="form-field-wide">Descripción<textarea name="description" maxlength="180" rows="3" placeholder="Describe brevemente el producto..." required></textarea></label>
          <label class="form-field-wide">Ingredientes<textarea name="ingredients" maxlength="1000" rows="3" placeholder="Separa los ingredientes con comas..." required></textarea></label>
          <div class="product-form-footer"><p>La información del producto se guardará en el inventario y se mostrará en el menú.</p><button class="button button-primary" type="submit">Guardar producto <span aria-hidden="true">→</span></button></div>
        </form>
          <section class="customization-admin" id="customization-admin" aria-labelledby="customization-admin-title">
          <div class="inventory-heading">
            <div><span class="eyebrow">PERSONALIZACIÓN DEL MENÚ</span><h3 id="customization-admin-title">Preguntas y extras</h3></div>
          </div>
          <p class="customization-admin-intro">Asigna cada pregunta a uno o varios productos y define sus respuestas. Cada respuesta puede sumar un costo extra; los clientes pueden elegir varias.</p>
          <form id="customization-question-form" class="customization-question-form">
            <input name="id" type="hidden">
            <fieldset class="customization-products-editor form-field-wide" aria-describedby="customization-product-help">
              <legend>Productos que compartirán esta pregunta</legend>
              <div id="customization-product-list" class="customization-product-list"></div>
              <p class="customization-product-help" id="customization-product-help">Marca todos los productos donde los clientes podrán responder esta pregunta.</p>
            </fieldset>
            <label class="form-field-wide">Pregunta<input name="prompt" maxlength="160" placeholder="Ej. Tipo de leche" required></label>
            <fieldset class="customization-options-editor form-field-wide">
              <legend>Respuestas y costo extra</legend>
              <div id="customization-option-fields"></div>
              <button class="inventory-price-save" id="add-customization-option" type="button">＋ Añadir respuesta</button>
            </fieldset>
            <div class="product-form-footer form-field-wide">
              <button class="button button-light" id="cancel-customization-edit" type="button" hidden>Cancelar edición</button>
              <button class="button button-primary" type="submit">Guardar pregunta <span aria-hidden="true">→</span></button>
            </div>
          </form>
          <div class="customization-question-list" id="customization-question-list"></div>
        </section>
        <section class="inventory-section" id="inventory-section" aria-labelledby="inventory-title">
          <div class="inventory-heading"><div><span class="eyebrow">CATÁLOGO COMPLETO</span><h3 id="inventory-title">Inventario</h3></div><span id="inventory-count" class="inventory-count"></span></div>
          <div class="inventory-list" id="inventory-list"></div>
        </section>
      </section>
    </section>
    <section class="admin-section admin-promotions-section section-pad" id="announcements" aria-labelledby="banner-section-title">
      <div class="admin-page-intro">
        <div>
          <span class="eyebrow"><span class="eyebrow-line"></span> INICIO DE CAFECITO</span>
          <h1 id="banner-section-title">Ofertas y<br><em>anuncios.</em></h1>
          <p>Publica novedades y promociones para tus clientes. Puedes editarlas, pausarlas y volver a activarlas cuando quieras.</p>
        </div>
        <div class="admin-page-art" aria-hidden="true"><span>✳</span><strong>c.</strong><small>CAFECITO</small></div>
      </div>
      <section class="admin-tools banner-admin" id="banner-tools" aria-labelledby="banner-admin-title" hidden>
        <div class="admin-panel-heading">
          <div><span class="eyebrow">PROMOCIONES DE CAFECITO</span><h2 id="banner-admin-title">Gestiona tus anuncios</h2><p>Solo los anuncios publicados aparecen en el inicio.</p></div>
          <span class="admin-panel-mark" aria-hidden="true">✳</span>
        </div>
        <form id="banner-form" class="banner-form" enctype="multipart/form-data">
          <input name="id" type="hidden">
          <div class="banner-preview" id="banner-preview" aria-live="polite">
            <span class="banner-preview-badge">VISTA PREVIA</span>
            <div class="banner-preview-copy">
              <span class="banner-preview-eyebrow">NOVEDADES DE CAFECITO</span>
              <strong>Tu próxima pausa favorita</strong>
              <span>El anuncio aparecerá aquí mientras lo editas.</span>
              <span class="banner-preview-cta">Descubre más →</span>
            </div>
            <div class="banner-preview-image" aria-hidden="true">☕</div>
          </div>
          <label>Etiqueta breve<input name="eyebrow" maxlength="50" placeholder="Ej. OFERTA DE TEMPORADA" required></label>
          <label>Título<input name="title" maxlength="100" placeholder="Ej. Un antojo, doble alegría" required></label>
          <label class="form-field-wide">Descripción<textarea name="description" maxlength="240" rows="2" placeholder="Cuéntales qué quieres anunciar..." required></textarea></label>
          <label>Texto del botón<input name="button_text" maxlength="40" placeholder="Ej. Ver bebidas" required></label>
          <label>Enlace del botón<input name="button_url" maxlength="500" placeholder="menu.php" value="menu.php" required></label>
          <label class="photo-upload banner-photo-upload" for="banner-photo">
            <span class="photo-preview" id="banner-photo-preview"><span aria-hidden="true">＋</span></span>
            <span class="photo-upload-copy"><strong>Imagen del anuncio</strong><small>JPG, PNG o WebP · máximo 5 MB</small><span class="photo-upload-button">Elegir imagen</span></span>
            <input id="banner-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
          </label>
          <div class="product-form-footer form-field-wide">
            <button class="button button-light" id="cancel-banner-edit" type="button" hidden>Cancelar edición</button>
            <button class="button button-primary" type="submit">Publicar anuncio <span aria-hidden="true">→</span></button>
          </div>
        </form>
        <div class="banner-list" id="banner-list"></div>
      </section>
    </section>
    <section class="admin-section staff-management-section section-pad" id="staff-management" aria-labelledby="staff-management-title" hidden>
      <div class="staff-management-heading">
        <div><span class="eyebrow">EQUIPO DE CAFECITO</span><h2 id="staff-management-title">Personal y roles</h2><p>Asigna accesos y consulta únicamente la información esencial del equipo.</p></div>
        <button class="button button-primary" id="show-add-staff" type="button">Asignar personal <span aria-hidden="true">＋</span></button>
      </div>
      <form class="staff-add-form" id="staff-add-form" enctype="multipart/form-data" hidden>
        <input name="id" type="hidden">
        <input name="secondary_roles" type="hidden">
        <div class="staff-form-heading"><div><span class="eyebrow">NUEVO INTEGRANTE</span><h3>Alta de personal</h3></div><button class="dialog-close" id="cancel-add-staff" type="button" aria-label="Cerrar formulario">×</button></div>
        <label>Nombre completo<input name="name" maxlength="100" required></label>
        <label>Correo de acceso<input name="email" type="email" maxlength="190" required></label>
        <label>Contraseña de acceso<input name="password" type="password" minlength="10" maxlength="72" required></label>
        <label id="staff-admin-password-edit" hidden>Contraseña del administrador<input name="admin_password" type="password" autocomplete="current-password" minlength="10"></label>
        <label>Puesto principal<select name="position" required>
          <option value="">Selecciona un puesto</option>
          <option value="Cajero">Cajero</option>
          <option value="Barista">Barista</option>
          <option value="Cocinero">Cocinero</option>
          <option value="Vendedor">Vendedor</option>
          <option value="Encargado">Encargado</option>
        </select></label>
        <label>Fecha de ingreso<input name="date_joined" type="date"></label>
        <label>Horario de entrada<input name="start_time" type="time"></label>
        <label>Horario de salida<input name="end_time" type="time"></label>
        <label class="form-field-wide">Días o descripción de horario<input name="work_schedule" maxlength="255" placeholder="Ej. Lunes a viernes, turno matutino"></label>
        <label>Teléfono<input name="phone" type="tel" maxlength="30"></label>
        <label>Fecha de nacimiento<input name="birth_date" type="date"></label>
        <label class="form-field-wide">Dirección<input name="address" maxlength="255"></label>
        <label>Contacto de emergencia<input name="emergency_contact" maxlength="100"></label>
        <label>Teléfono de emergencia<input name="emergency_phone" maxlength="30"></label>
        <label>Estado laboral<select name="employment_status"><option value="active">Activo</option><option value="leave">Permiso o incapacidad</option><option value="inactive">Baja</option></select></label>
        <label class="staff-medical-option"><input name="medical_coverage" type="checkbox" value="1"> Dado de alta en servicio médico</label>
        <label class="photo-upload staff-photo-upload" for="staff-photo">
          <span class="photo-preview" id="staff-photo-preview"><span aria-hidden="true">＋</span></span>
          <span class="photo-upload-copy"><strong>Foto del personal</strong><small>JPG, PNG o WebP · máximo 5 MB</small><span class="photo-upload-button">Elegir foto</span></span>
          <input id="staff-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        </label>
        <label class="form-field-wide">Papeles adjuntos<input name="documents[]" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple><small>PDF, JPG, PNG o WebP · máximo 10 MB por archivo</small></label>
        <label class="form-field-wide">Notas internas<textarea name="notes" maxlength="2000" rows="3" placeholder="Observaciones útiles para administración"></textarea></label>
        <div class="staff-form-footer form-field-wide"><button class="button button-light" id="close-add-staff" type="button">Cancelar</button><button class="button button-primary" type="submit">Guardar personal <span aria-hidden="true">→</span></button></div>
      </form>
      <div class="staff-summary" id="staff-summary"></div>
    </section>
    <section class="admin-section sales-history-section section-pad" id="sales-history" aria-labelledby="sales-history-title" hidden>
      <div class="sales-history-heading">
        <div><span class="eyebrow">REGISTRO COMPLETO</span><h2 id="sales-history-title">Historial de ventas</h2><p>Consulta cada venta confirmada, sus productos y el cliente que realizó el pedido.</p></div>
        <span class="sales-history-count" id="sales-history-count">0 ventas</span>
      </div>
      <div class="sales-history-toolbar">
        <label>Buscar venta<input id="sales-history-search" type="search" placeholder="Pedido, cliente, correo o producto"></label>
        <label>Estado<select id="sales-history-status"><option value="">Todos los estados</option><option value="recibido">Recibido</option></select></label>
      </div>
      <div class="sales-history-list" id="sales-history-list" aria-live="polite"></div>
    </section>
  </main>
  <?php render_footer(); render_auth_dialog(); ?>
  <dialog class="delete-dialog" id="delete-confirm-dialog" aria-labelledby="delete-title">
    <span class="delete-dialog-icon" aria-hidden="true">!</span>
    <span class="eyebrow">CONFIRMACIÓN DE ADMINISTRACIÓN</span>
    <h2 id="delete-title">¿Eliminar producto?</h2>
    <p id="delete-message"></p>
    <p class="delete-warning">Se eliminará permanentemente del inventario y del menú. Esta acción no se puede deshacer.</p>
    <div class="delete-dialog-actions"><button class="button button-light" id="cancel-delete" type="button">Conservar producto</button><button class="button delete-confirm-button" id="confirm-delete" type="button">Sí, eliminar</button></div>
  </dialog>
  <dialog class="edit-product-dialog" id="edit-product-dialog" aria-labelledby="edit-product-title">
    <form id="edit-product-form" class="edit-product-form" enctype="multipart/form-data">
      <input name="id" type="hidden">
      <div class="edit-product-heading">
        <div><span class="eyebrow">EDICIÓN COMPLETA</span><h2 id="edit-product-title">Editar producto</h2></div>
        <button class="dialog-close" id="cancel-edit-product" type="button" aria-label="Cerrar edición">×</button>
      </div>
      <label class="photo-upload" for="edit-product-photo">
        <span class="photo-preview" id="edit-product-photo-preview"><span aria-hidden="true">＋</span></span>
        <span class="photo-upload-copy"><strong>Cambiar foto</strong><small>JPG, PNG o WebP · máximo 5 MB</small><span class="photo-upload-button">Elegir foto</span></span>
        <input id="edit-product-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
      </label>
      <label>Nombre del producto<input name="name" maxlength="100" required></label>
      <label>Clave del producto<input name="product_key" maxlength="64" pattern="[A-Za-z0-9._\-]{2,64}" required></label>
      <label>Existencias<input name="stock_quantity" type="number" min="0" max="999999" step="1" required></label>
      <label id="edit-single-price-field">Precio<input name="price" type="number" min="0.01" max="9999.99" step="0.01"></label>
      <fieldset id="edit-drink-prices-field" class="drink-prices-field form-field-wide" hidden>
        <legend>Precios por tamaño</legend>
        <div class="drink-price-inputs">
          <label>Chico<input name="small_price" type="number" min="0.01" max="9999.99" step="0.01"></label>
          <label>Mediano<input name="medium_price" type="number" min="0.01" max="9999.99" step="0.01"></label>
          <label>Grande<input name="large_price" type="number" min="0.01" max="9999.99" step="0.01"></label>
        </div>
      </fieldset>
      <label>Categoría<select name="category" required>
        <option value="Bebidas calientes">Bebidas calientes</option>
        <option value="Frappuccino">Frappuccino</option>
        <option value="Bebidas frías">Bebidas frías</option>
        <option value="Bebidas base té">Bebidas base té</option>
        <option value="Mercancía">Mercancía</option>
        <option value="Alimentos">Alimentos</option>
        <option value="Postres">Postres</option>
      </select></label>
      <label class="form-field-wide">Descripción<textarea name="description" maxlength="180" rows="3" required></textarea></label>
      <label class="form-field-wide">Ingredientes<textarea name="ingredients" maxlength="1000" rows="3" required></textarea></label>
      <label class="edit-product-availability form-field-wide"><input name="is_available" type="checkbox" value="1"> Disponible en el menú</label>
      <div class="product-form-footer form-field-wide">
        <button class="button button-light" id="close-edit-product" type="button">Cancelar</button>
        <button class="button button-primary" type="submit">Guardar cambios <span aria-hidden="true">→</span></button>
      </div>
    </form>
  </dialog>
  <dialog class="staff-password-dialog" id="staff-password-dialog" aria-labelledby="staff-password-title">
    <form id="staff-password-form">
      <button class="dialog-close" id="close-staff-password" type="button" aria-label="Cerrar">×</button>
      <span class="eyebrow">INFORMACIÓN PROTEGIDA</span>
      <h2 id="staff-password-title">Ver perfil completo</h2>
      <p>Ingresa la contraseña del administrador para consultar todos los datos de este integrante.</p>
      <label>Contraseña de administrador<input name="password" type="password" autocomplete="current-password" minlength="10" required></label>
      <button class="button button-primary" type="submit">Confirmar acceso <span aria-hidden="true">→</span></button>
    </form>
  </dialog>
  <dialog class="staff-profile-dialog" id="staff-profile-dialog" aria-labelledby="staff-profile-title">
    <div class="staff-profile-heading">
      <div><span class="eyebrow">EXPEDIENTE COMPLETO</span><h2 id="staff-profile-title">Perfil del personal</h2></div>
      <button class="dialog-close" id="close-staff-profile" type="button" aria-label="Cerrar perfil">×</button>
    </div>
    <div id="staff-profile-content"></div>
  </dialog>
</body>
</html>
