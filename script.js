const menuToggle = document.querySelector('.menu-toggle');
const mainNav = document.querySelector('.main-nav');
const toast = document.querySelector('.toast');
const paymentDialog = document.querySelector('#payment-dialog');
const paymentForm = document.querySelector('#payment-form');
const paymentError = document.querySelector('#payment-error');
const stripePublicKey = window.CAFECITO_STRIPE_PUBLIC_KEY || '';
const authDialog = document.querySelector('#auth-dialog');
const authForm = document.querySelector('#auth-form');
const accountButton = document.querySelector('#account-button');
const logoutButton = document.querySelector('#logout-button');
const adminNavLink = document.querySelector('#admin-nav-link');
const ordersNavLink = document.querySelector('#orders-nav-link');
const categoryNav = document.querySelector('#category-nav');
const menuCategories = document.querySelector('#menu-categories');
const adminTools = document.querySelector('#admin-tools');
const bannerTools = document.querySelector('#banner-tools');
const adminDashboard = document.querySelector('#admin-dashboard');
const adminSidebar = document.querySelector('#admin-sidebar');
const productForm = document.querySelector('#product-form');
const orderPanel = document.querySelector('#order-panel');
const accountPanel = document.querySelector('#account-panel');
const cartItems = document.querySelector('#cart-items');
const cartTotal = document.querySelector('#cart-total');
const cartCount = document.querySelector('#cart-count');
const cartEmpty = document.querySelector('#cart-empty');
const orderHistory = document.querySelector('#order-history');
const inventoryList = document.querySelector('#inventory-list');
const inventoryCount = document.querySelector('#inventory-count');
const deleteDialog = document.querySelector('#delete-confirm-dialog');
const editProductDialog = document.querySelector('#edit-product-dialog');
const editProductForm = document.querySelector('#edit-product-form');
const receiptDialog = document.querySelector('#receipt-dialog');
const customizationDialog = document.querySelector('#customization-dialog');
const productCustomizationForm = document.querySelector('#product-customization-form');
const customizationQuestionForm = document.querySelector('#customization-question-form');
const customizationOptionFields = document.querySelector('#customization-option-fields');
const customizationQuestionList = document.querySelector('#customization-question-list');
const bannerForm = document.querySelector('#banner-form');
const bannerList = document.querySelector('#banner-list');
const homePromotions = document.querySelector('#home-promotions');
const homePromotionTrack = document.querySelector('#home-promotion-track');
const bannerPreview = document.querySelector('#banner-preview');
const salesHistorySection = document.querySelector('#sales-history');
const salesHistoryList = document.querySelector('#sales-history-list');
const salesHistoryCount = document.querySelector('#sales-history-count');
const staffManagementSection = document.querySelector('#staff-management');
const staffSummary = document.querySelector('#staff-summary');
const staffAddForm = document.querySelector('#staff-add-form');
const staffPasswordDialog = document.querySelector('#staff-password-dialog');
const staffPasswordForm = document.querySelector('#staff-password-form');
const staffProfileDialog = document.querySelector('#staff-profile-dialog');
let pendingStaffProfileId = null;
let pendingDeleteProduct = null;
let pendingCustomizationProduct = null;
let pendingCustomizationSize = null;
const cart = new Map();
const menuCategoryList = [
  { name: 'Bebidas calientes', id: 'bebidas-calientes', model: 'coffee', description: 'Clásicos reconfortantes preparados al momento.' },
  { name: 'Frappuccino', id: 'frappuccino', model: 'frappuccino', description: 'Mezclas cremosas y heladas para darte un gusto.' },
  { name: 'Bebidas frías', id: 'bebidas-frias', model: 'cold-drink', description: 'Opciones refrescantes para cualquier momento.' },
  { name: 'Bebidas base té', id: 'bebidas-base-te', model: 'tea', description: 'Tés y sabores botánicos con un toque especial.' },
  { name: 'Mercancía', id: 'mercancia', model: 'merchandise', description: 'Pequeños detalles para llevar contigo.' },
  { name: 'Alimentos', id: 'alimentos', model: 'croissant', description: 'Bocados salados y recién preparados.' },
  { name: 'Postres', id: 'postres', model: 'cake', description: 'Algo dulce para completar tu cafecito.' },
];
const categoryIconPaths = {
  coffee: [
    { d: 'M26 27h36v23c0 11-7 18-18 18S26 61 26 50V27Z', className: 'icon-body' },
    { d: 'M62 33h6a9 9 0 0 1 0 18h-7', className: 'icon-outline' },
    { d: 'M21 71h47', className: 'icon-outline' },
    { d: 'M35 20c-4-5 4-7 0-13M46 20c-4-5 4-7 0-13M57 20c-4-5 4-7 0-13', className: 'icon-detail' },
    { d: 'M34 38h20', className: 'icon-highlight' },
  ],
  frappuccino: [
    { d: 'M43 24 56 8', className: 'icon-highlight' },
    { d: 'M35 19c0-6 7-8 12-4 5-6 15-1 12 5 7 3 4 10-2 10H38c-7 0-9-8-3-11Z', className: 'icon-cream' },
    { d: 'M27 29h42l-6 39H33l-6-39Z', className: 'icon-body' },
    { d: 'M26 27h44v7H26z', className: 'icon-outline' },
    { d: 'M38 43c5-5 13-5 19 0M36 51c7-5 16-5 23 0', className: 'icon-detail' },
    { d: 'M41 59h14', className: 'icon-highlight' },
  ],
  'cold-drink': [
    { d: 'M43 23 56 7', className: 'icon-highlight' },
    { d: 'M28 25h39l-5 43H33l-5-43Z', className: 'icon-body' },
    { d: 'M27 23h41v7H27z', className: 'icon-outline' },
    { d: 'm37 38 8-4 5 8-8 5-5-9ZM50 49l7-4 5 8-7 5-5-9Z', className: 'icon-ice' },
    { d: 'M39 57h4M50 62h8M39 31v4', className: 'icon-highlight' },
  ],
  tea: [
    { d: 'M22 37h40v13c0 10-8 17-20 17S22 60 22 50V37Z', className: 'icon-body' },
    { d: 'M62 41h5a8 8 0 0 1 0 16h-7', className: 'icon-outline' },
    { d: 'M17 71h52', className: 'icon-outline' },
    { d: 'M31 30c-4-5 4-7 0-12M43 30c-4-5 4-7 0-12', className: 'icon-detail' },
    { d: 'M43 56c-2-9 4-15 13-17-1 8-5 14-13 17Zm0 0c-1-6-5-9-11-10 1 6 5 9 11 10Z', className: 'icon-highlight' },
  ],
  merchandise: [
    { d: 'M25 31h46l-4 39H29l-4-39Z', className: 'icon-body' },
    { d: 'M36 34V25a12 12 0 0 1 24 0v9', className: 'icon-outline' },
    { d: 'M48 43c-8 4-9 12 0 17 9-5 8-13 0-17Z', className: 'icon-highlight' },
    { d: 'M48 47v9', className: 'icon-detail' },
  ],
  croissant: [
    { d: 'M19 54c2-13 11-24 23-28 11-4 25-2 35 6-7 1-12 5-14 11-2 7 1 13 7 17-13 9-30 10-42 2-5-3-8-5-9-8Z', className: 'icon-body' },
    { d: 'M25 53c7-7 12-15 15-25M36 62c6-8 11-18 13-35M51 64c4-8 7-16 9-25M63 59c3-4 6-8 12-11', className: 'icon-detail' },
    { d: 'M25 51c4 4 8 7 13 10m12-32c5 0 10 1 14 4', className: 'icon-highlight' },
  ],
  cake: [
    { d: 'M23 41h47v25H23z', className: 'icon-body' },
    { d: 'M23 41c4-7 8 5 13-1s9 7 14 1 9 6 14 0 5 1 6 0v10H23V41Z', className: 'icon-cream' },
    { d: 'M23 53h47v13H23z', className: 'icon-accent' },
    { d: 'M46 32c-7-8 2-12 6-7 4-5 13-1 6 7l-6 6-6-6Z', className: 'icon-cherry' },
    { d: 'M51 26c-1-7 3-10 8-11', className: 'icon-detail' },
    { d: 'M32 58h9m11 0h9', className: 'icon-highlight' },
  ],
};
let toastTimer;
let menuCategoryObserver;
let homeBannerIndex = 0;
let bannerPreviewImageUrl = null;
let stripeClient = null;
let stripeElements = null;
let stripePaymentElement = null;
let pendingPaymentIntentId = '';
let state = { csrf: '', user: null, products: [], inventory: [], orders: [], operations: { orders: [] }, internal_reports: [], customization_questions: [], banners: [], admin_dashboard: null, sales_history: [], staff: [] };
let isRegistering = false;

function showToast(message) {
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('is-visible');
  window.clearTimeout(toastTimer);
  toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 3000);
}

async function request(action, data = {}) {
  const headers = { 'X-CSRF-Token': state.csrf };
  let body;
  if (data instanceof FormData) {
    data.set('action', action);
    body = data;
  } else {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify({ ...data, action });
  }
  const response = await fetch('api.php', {
    method: 'POST',
    headers,
    body,
  });
  const result = await response.json();
  if (!response.ok) {
    throw new Error(result.error || 'No se pudo completar la solicitud.');
  }
  return result;
}

async function refreshState() {
  const response = await fetch('api.php', { cache: 'no-store' });
  const result = await response.json();
  if (!response.ok) {
    throw new Error(result.error || 'No se pudo cargar el menú.');
  }
  state = result;
  render();
}

function formatPrice(value) {
  return `$${Number(value).toFixed(2)}`;
}

function isDrink(product) {
  return ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té'].includes(product.category);
}

function hasDrinkPrices(product) {
  return ['small_price', 'medium_price', 'large_price'].every((field) => Number(product[field]) > 0);
}

function getProductPrice(product, size) {
  return Number(isDrink(product) ? product[`${size}_price`] : product.price);
}

function parseCartKey(key) {
  const [id, size = '', optionIds = ''] = key.split(':');
  return {
    id,
    size,
    optionIds: optionIds ? optionIds.split(',').map(Number) : [],
  };
}

function getCustomizationOptions(optionIds) {
  const selectedIds = new Set(optionIds);
  return (state.customization_questions || [])
    .flatMap((question) => question.options.map((option) => ({ ...option, prompt: question.prompt })))
    .filter((option) => selectedIds.has(Number(option.id)));
}

function addToCart(product, size = null, optionIds = []) {
  const sortedOptionIds = [...new Set(optionIds.map(Number))].sort((a, b) => a - b);
  const key = `${product.id}:${size || ''}:${sortedOptionIds.join(',')}`;
  cart.set(key, (cart.get(key) || 0) + 1);
  renderCart();
  showToast(`${product.name}${size ? ` · ${size === 'small' ? 'Chico' : size === 'medium' ? 'Mediano' : 'Grande'}` : ''} añadido a tu pedido.`);
}

function updateCustomizationSurcharge() {
  if (!productCustomizationForm) return;
  const extra = Array.from(productCustomizationForm.querySelectorAll('input[name="customization_option"]:checked'))
    .reduce((sum, input) => sum + Number(input.dataset.extraPrice), 0);
  document.querySelector('#customization-surcharge-total').textContent =
    `Costo extra por unidad: ${formatPrice(extra)}`;
}

function openProductCustomization(product, size) {
  const questions = (state.customization_questions || []).filter((question) =>
    question.product_ids.includes(Number(product.id)) && question.options.length > 0
  );
  if (questions.length === 0) {
    addToCart(product, size);
    return;
  }

  pendingCustomizationProduct = product;
  pendingCustomizationSize = size;
  document.querySelector('#customization-product-name').textContent =
    `${product.name}${size ? ` · ${size === 'small' ? 'Chico' : size === 'medium' ? 'Mediano' : 'Grande'}` : ''}`;
  const fields = document.querySelector('#customization-question-fields');
  fields.replaceChildren();
  questions.forEach((question) => {
    const fieldset = document.createElement('fieldset');
    fieldset.className = 'customization-question';
    addText(fieldset, 'legend', '', question.prompt);
    question.options.forEach((option) => {
      const label = document.createElement('label');
      label.className = 'customization-choice';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.name = 'customization_option';
      checkbox.value = String(option.id);
      checkbox.dataset.extraPrice = String(option.extra_price);
      addText(label, 'span', 'customization-choice-name', option.label);
      const surcharge = Number(option.extra_price) > 0 ? `+ ${formatPrice(option.extra_price)}` : 'Sin costo extra';
      addText(label, 'span', 'customization-choice-price', surcharge);
      label.prepend(checkbox);
      fieldset.append(label);
    });
    fields.append(fieldset);
  });
  updateCustomizationSurcharge();
  customizationDialog.showModal();
}

function addText(parent, tagName, className, text) {
  const element = document.createElement(tagName);
  if (className) element.className = className;
  element.textContent = text;
  parent.append(element);
  return element;
}

function createCategoryIcon(model) {
  const namespace = 'http://www.w3.org/2000/svg';
  const icon = document.createElementNS(namespace, 'svg');
  icon.classList.add('category-model');
  icon.classList.add('category-icon-svg');
  icon.setAttribute('viewBox', '0 0 96 84');
  icon.setAttribute('focusable', 'false');
  icon.dataset.model = model;

  categoryIconPaths[model].forEach(({ d, className }) => {
    const path = document.createElementNS(namespace, 'path');
    path.setAttribute('d', d);
    path.setAttribute('class', className);
    icon.append(path);
  });

  return icon;
}

function renderMenu() {
  if (!categoryNav || !menuCategories) return;
  categoryNav.replaceChildren();
  menuCategories.replaceChildren();

  const groupedProducts = new Map(menuCategoryList.map((category) => [category.name, []]));
  state.products.forEach((product) => {
    const products = groupedProducts.get(product.category);
    if (!products) {
      throw new Error(`Categoría de producto no reconocida: ${product.category}`);
    }
    products.push(product);
  });

  menuCategoryList.forEach((category) => {
    const products = groupedProducts.get(category.name);
    const link = document.createElement('a');
    link.className = 'category-nav-link';
    link.href = `#categoria-${category.id}`;
    addText(link, 'span', '', category.name);
    addText(link, 'span', 'category-count', String(products.length));
    categoryNav.append(link);

    const section = document.createElement('section');
    section.className = `menu-category category-${category.id}`;
    section.id = `categoria-${category.id}`;
    section.setAttribute('aria-labelledby', `titulo-${category.id}`);
    const heading = document.createElement('div');
    heading.className = 'category-heading';
    const modelScene = document.createElement('span');
    modelScene.className = 'category-model-scene';
    modelScene.setAttribute('aria-hidden', 'true');
    modelScene.append(createCategoryIcon(category.model));
    const modelBase = document.createElement('span');
    modelBase.className = 'category-model-base';
    modelScene.append(modelBase);
    heading.append(modelScene);
    const headingText = document.createElement('div');
    addText(headingText, 'h2', '', category.name).id = `titulo-${category.id}`;
    addText(headingText, 'p', '', category.description);
    heading.append(headingText);
    addText(heading, 'span', 'category-heading-count', `${products.length} ${products.length === 1 ? 'producto' : 'productos'}`);
    section.append(heading);

    if (products.length === 0) {
      addText(section, 'p', 'category-empty', 'Próximamente tendremos opciones en esta categoría.');
    } else {
      const grid = document.createElement('div');
      grid.className = 'menu-grid';
      products.forEach((product) => {
        const card = document.createElement('article');
        card.className = 'menu-card';
        card.dataset.productId = String(product.id);
        const image = document.createElement('div');
        image.className = 'menu-image';
        if (product.image_path) {
          const photo = document.createElement('img');
          photo.className = 'product-photo';
          photo.src = product.image_path;
          photo.alt = '';
          photo.loading = 'lazy';
          image.append(photo);
        } else {
          addText(image, 'span', 'menu-emoji', product.emoji).setAttribute('aria-hidden', 'true');
        }
        card.append(image);

        const info = document.createElement('div');
        info.className = 'menu-card-info';
        const description = document.createElement('div');
        description.className = 'product-copy';
        addText(description, 'h3', '', product.name);
        addText(description, 'p', '', product.description);
        info.append(description);

        const more = document.createElement('details');
        more.className = 'product-more';
        addText(more, 'summary', '', 'Más');
        const moreContent = document.createElement('div');
        moreContent.className = 'product-more-content';
        addText(moreContent, 'span', 'product-ingredients-title', 'Ingredientes');
        addText(moreContent, 'p', 'product-ingredients', product.ingredients || 'Ingredientes no especificados.');
        more.append(moreContent);
        info.append(more);

        const purchase = document.createElement('div');
        purchase.className = 'product-card-purchase';
        const priceControls = document.createElement('div');
        priceControls.className = 'product-price-controls';
        if (isDrink(product)) {
          if (hasDrinkPrices(product)) {
            const sizeSelect = document.createElement('select');
            sizeSelect.className = 'drink-size-select';
            sizeSelect.setAttribute('aria-label', `Tamaño de ${product.name}`);
            [
              ['small', 'Chico'],
              ['medium', 'Mediano'],
              ['large', 'Grande'],
            ].forEach(([size, label]) => {
              const option = document.createElement('option');
              option.value = size;
              option.textContent = `${label} · ${formatPrice(product[`${size}_price`])}`;
              sizeSelect.append(option);
            });
            priceControls.append(sizeSelect);
            card.dataset.selectedSize = sizeSelect.value;
            sizeSelect.addEventListener('change', () => {
              card.dataset.selectedSize = sizeSelect.value;
            });
          } else {
            addText(priceControls, 'span', 'price price-unconfigured', 'Precios por definir');
          }
        } else {
          addText(priceControls, 'span', 'price', formatPrice(product.price));
        }

        if (state.user?.role !== 'admin' && (!isDrink(product) || hasDrinkPrices(product))) {
          const customizeButton = document.createElement('button');
          customizeButton.type = 'button';
          customizeButton.className = 'add-button product-sale-button';
          customizeButton.textContent = 'Personalizar';
          customizeButton.setAttribute('aria-label', `Personalizar ${product.name}`);
          customizeButton.addEventListener('click', () => {
            openProductCustomization(product, isDrink(product) ? card.dataset.selectedSize : null);
          });
          purchase.append(priceControls, customizeButton);
        } else {
          purchase.append(priceControls);
        }

        info.append(purchase);
        card.append(info);
        grid.append(card);
      });
      section.append(grid);
    }

    menuCategories.append(section);
  });

  const categoryCount = document.querySelector('#menu-category-count');
  if (categoryCount) categoryCount.textContent = String(menuCategoryList.length);

  if (menuCategoryObserver) menuCategoryObserver.disconnect();
  if ('IntersectionObserver' in window) {
    menuCategoryObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          categoryNav.querySelectorAll('.category-nav-link').forEach((link) => {
            const isCurrent = link.hash === `#${entry.target.id}`;
            if (isCurrent) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
          });
        }
      });
    }, { rootMargin: '-20% 0px -65% 0px' });

    menuCategories.querySelectorAll('.menu-category').forEach((section) => menuCategoryObserver.observe(section));
  }
}

function renderCart() {
  if (!cartItems || !cartTotal || !orderPanel) return;
  cartItems.replaceChildren();
  let total = 0;
  let totalItems = 0;
  const productById = new Map(state.products.map((product) => [String(product.id), product]));

  for (const [key, quantity] of cart) {
    const { id, size, optionIds } = parseCartKey(key);
    const product = productById.get(id);
    if (!product) {
      cart.delete(key);
      continue;
    }
    const basePrice = getProductPrice(product, size || null);
    if (!basePrice) {
      cart.delete(key);
      continue;
    }
    const customizations = getCustomizationOptions(optionIds);
    const extraPerUnit = customizations.reduce((sum, option) => sum + Number(option.extra_price), 0);
    const unitPrice = basePrice + extraPerUnit;
    total += unitPrice * quantity;
    totalItems += quantity;
    const row = document.createElement('li');
    row.className = 'cart-item';
    const itemInfo = document.createElement('div');
    itemInfo.className = 'cart-item-info';
    addText(itemInfo, 'strong', 'cart-item-name', product.name);
    if (size) {
      addText(itemInfo, 'span', 'cart-item-size', size === 'small' ? 'Chico' : size === 'medium' ? 'Mediano' : 'Grande');
    }
    customizations.forEach((option) => {
      addText(
        itemInfo,
        'span',
        'cart-customization-option',
        `${option.prompt}: ${option.label}${Number(option.extra_price) > 0 ? ` (+${formatPrice(option.extra_price)} c/u)` : ' (sin costo extra)'}`
      );
    });
    const priceDescription = extraPerUnit > 0
      ? `${formatPrice(basePrice)} + ${formatPrice(extraPerUnit)} extras = ${formatPrice(unitPrice)} c/u · ${formatPrice(unitPrice * quantity)}`
      : `${formatPrice(unitPrice)} c/u · ${formatPrice(unitPrice * quantity)}`;
    addText(itemInfo, 'span', 'cart-item-price', priceDescription);
    row.append(itemInfo);
    const quantityControls = document.createElement('div');
    quantityControls.className = 'cart-quantity-controls';
    const decrement = document.createElement('button');
    decrement.type = 'button';
    decrement.className = 'quantity-button';
    decrement.textContent = '−';
    decrement.setAttribute('aria-label', `Quitar una unidad de ${product.name}`);
    decrement.addEventListener('click', () => {
      if (quantity === 1) cart.delete(key);
      else cart.set(key, quantity - 1);
      renderCart();
    });
    const increment = document.createElement('button');
    increment.type = 'button';
    increment.className = 'quantity-button';
    increment.textContent = '+';
    increment.setAttribute('aria-label', `Agregar una unidad de ${product.name}`);
    increment.addEventListener('click', () => {
      if (quantity >= 99) {
        showToast('La cantidad máxima por producto es 99.');
        return;
      }
      cart.set(key, quantity + 1);
      renderCart();
    });
    addText(quantityControls, 'span', 'cart-item-quantity', String(quantity));
    quantityControls.prepend(decrement);
    quantityControls.append(increment);
    row.append(quantityControls);
    cartItems.append(row);
  }

  cartTotal.textContent = `Total: ${formatPrice(total)}`;
  if (cartCount) cartCount.textContent = String(totalItems);
  if (cartEmpty) cartEmpty.hidden = cart.size > 0;
  const placeOrderButton = document.querySelector('#place-order');
  if (placeOrderButton) placeOrderButton.disabled = cart.size === 0;
}

function showReceipt(receipt) {
  if (!receiptDialog || !receipt) return;
  document.querySelector('#receipt-number').textContent = `#${receipt.id}`;
  document.querySelector('#receipt-date').textContent = new Date(receipt.created_at.replace(' ', 'T')).toLocaleString('es-MX', {
    dateStyle: 'long',
    timeStyle: 'medium',
  });
  document.querySelector('#receipt-customer').textContent = receipt.customer_name || state.user?.name || '';
  document.querySelector('#receipt-phone').textContent = receipt.customer_phone || '';
  document.querySelector('#receipt-service').textContent = receipt.service_type === 'comer_ahi' ? 'Comer ahí' : 'Para recoger';
  document.querySelector('#receipt-method').textContent = receipt.payment_method === 'cash' ? 'Efectivo en sucursal' : 'Tarjeta';
  document.querySelector('#receipt-total').textContent = formatPrice(receipt.total);
  document.querySelector('#receipt-payment-note').textContent = receipt.payment_method === 'cash'
    ? 'El pago se realizará en sucursal. Caja confirmará el efectivo antes de enviar el pedido a preparación.'
    : 'Pago con tarjeta confirmado · pedido enviado a preparación.';
  const items = document.querySelector('#receipt-items');
  items.replaceChildren();
  receipt.items.forEach((item) => {
    const row = document.createElement('li');
    addText(row, 'span', 'receipt-item-name', item.product_name);
    addText(row, 'span', 'receipt-item-quantity', `× ${item.quantity} · ${formatPrice(item.unit_price)} c/u`);
    const customizations = item.customizations || [];
    const baseTotal = Number(item.unit_price) * Number(item.quantity);
    const extraTotal = customizations.reduce(
      (sum, option) => sum + Number(option.extra_price) * Number(item.quantity),
      0
    );
    addText(row, 'strong', 'receipt-item-total', formatPrice(baseTotal + extraTotal));
    if (customizations.length) {
      const details = document.createElement('div');
      details.className = 'receipt-item-customizations';
      const base = document.createElement('p');
      addText(base, 'span', '', `Precio base (${formatPrice(item.unit_price)} c/u × ${item.quantity})`);
      addText(base, 'strong', '', formatPrice(baseTotal));
      details.append(base);
      customizations.forEach((option) => {
        const detail = document.createElement('p');
        addText(detail, 'span', '', `${option.question}: ${option.answer}`);
        const extraPrice = Number(option.extra_price) * Number(item.quantity);
        addText(
          detail,
          'strong',
          '',
          extraPrice > 0
            ? `+${formatPrice(extraPrice)}${Number(item.quantity) > 1 ? ` (${formatPrice(option.extra_price)} c/u)` : ''}`
            : 'Sin costo extra'
        );
        details.append(detail);
      });
      row.append(details);
    }
    items.append(row);
  });
  receiptDialog.showModal();
}

async function completePlacedOrder(result, payload, sendPaymentSms = false) {
  cart.clear();
  renderCart();
  paymentDialog.close();
  showReceipt(result.receipt);
  if (sendPaymentSms) {
    void fetch('enviar_sms.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': state.csrf,
      },
      body: JSON.stringify({ order_id: result.order_id, telefono: payload.phone }),
    }).then(async (response) => {
      if (!response.ok) throw new Error('El pedido se guardó, pero no se pudo enviar el SMS.');
      const smsResult = await response.json();
      if (!smsResult.exito) showToast('Pedido pagado. No se pudo enviar el SMS de confirmación.');
    }).catch(() => showToast('Pedido pagado. No se pudo enviar el SMS de confirmación.'));
  }
  try {
    await refreshState();
  } catch (error) {
    showToast(`Pedido guardado. No se pudo actualizar el historial: ${error.message}`);
  }
}

function renderAccount() {
  const user = state.user;
  const roleLabels = {
    admin: 'Administrador',
    cliente: 'Cliente',
    cajero: 'Cajero',
    barista: 'Barista',
    cocinero: 'Cocinero',
    vendedor: 'Vendedor',
    encargado: 'Encargado',
  };
  const initials = user ? (user.name || 'U').trim().split(/\s+/).map(w=>w[0]).join('').slice(0,2).toUpperCase() : '👤';
  const avatar = document.querySelector('#profile-avatar');
  const avatarLarge = document.querySelector('#profile-avatar-large');
  if (accountButton) {
    if (!user) {
      accountButton.textContent = 'Iniciar sesión';
      accountButton.classList.add('is-guest');
    } else {
      accountButton.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>';
      accountButton.classList.remove('is-guest');
    }
  }
  if (avatar) avatar.textContent = user ? '☕' : '';
  if (avatarLarge) avatarLarge.textContent = initials;
  const nameEl = document.querySelector('#profile-name');
  if (nameEl) nameEl.textContent = user ? user.name : 'Iniciar sesión';
  const full = document.querySelector('#profile-fullname');
  if (full) full.textContent = user ? user.name : '';
  const roleEl = document.querySelector('#profile-role');
  if (roleEl) roleEl.textContent = user ? (roleLabels[user.role] || user.role) : '';
  const adminLink = document.querySelector('#admin-panel-link');
  if (adminLink) adminLink.hidden = !(user && (user.role === 'admin' || user.role === 'encargado'));
  const dd = document.querySelector('#profile-dropdown');
  if (accountButton && dd) {
    accountButton.onclick = (e) => {
      e.stopPropagation();
      if (!state.user) { window.location.href = 'login.php'; return; }
      dd.hidden = !dd.hidden;
      accountButton.setAttribute('aria-expanded', String(!dd.hidden));
    };
    document.addEventListener('click', (e) => { if (!dd.contains(e.target) && e.target !== accountButton) dd.hidden = true; });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') dd.hidden = true; });
  }
  if (logoutButton) logoutButton.hidden = !user;
  if (adminNavLink) adminNavLink.hidden = user?.role !== 'admin';
  if (ordersNavLink) ordersNavLink.hidden = !user;
  if (orderPanel) orderPanel.hidden = !user || user.role !== 'cliente';
  if (accountPanel) accountPanel.hidden = !user || user.role !== 'cliente';
  if (adminTools) adminTools.hidden = user?.role !== 'admin';
  if (bannerTools) bannerTools.hidden = user?.role !== 'admin';
  if (adminDashboard) adminDashboard.hidden = user?.role !== 'admin';
  if (adminSidebar) adminSidebar.hidden = user?.role !== 'admin';
  if (!user || !accountPanel || !orderHistory) return;

  document.querySelector('#welcome-message').textContent = `Hola, ${user.name}`;
  orderHistory.replaceChildren();
  if (!state.orders.length) {
    addText(orderHistory, 'li', 'empty-orders', 'Todavía no tienes pedidos.');
    return;
  }

  state.orders.forEach((order) => {
    const row = document.createElement('li');
    const summary = order.items.map((item) => {
      const customizations = (item.customizations || [])
        .map((option) => `${option.question}: ${option.option_text}${Number(option.extra_price) > 0 ? ` (+${formatPrice(option.extra_price)})` : ''}`)
        .join(', ');
      return `${item.product_name} × ${item.quantity}${customizations ? ` (${customizations})` : ''}`;
    }).join(', ');
    const orderDetails = document.createElement('span');
    orderDetails.className = 'order-history-details';
    addText(orderDetails, 'span', '', `Pedido #${order.id}: ${summary}`);
    const orderDate = document.createElement('time');
    orderDate.className = 'order-history-date';
    orderDate.dateTime = order.created_at.replace(' ', 'T');
    orderDate.textContent = new Date(orderDate.dateTime).toLocaleString('es-MX', {
      dateStyle: 'long',
      timeStyle: 'medium',
    });
    orderDetails.append(orderDate);
    row.append(orderDetails);
    addText(row, 'strong', '', `${formatPrice(order.total)} · ${order.status}`);
    appendOrderProgress(row, order);
    if (order.status === 'entregado') {
      const confirm = addText(row, 'button', 'workflow-action', 'Confirmar recepción');
      confirm.type = 'button';
      confirm.dataset.orderAction = 'customer_confirm_received';
      confirm.dataset.orderId = String(order.id);
    }
    orderHistory.append(row);
  });
}

function addCustomizationOptionField(option = {}) {
  if (!customizationOptionFields || customizationOptionFields.children.length >= 20) return;
  const row = document.createElement('div');
  row.className = 'customization-option-row';
  const answerLabel = document.createElement('label');
  answerLabel.textContent = 'Respuesta';
  const answerInput = document.createElement('input');
  answerInput.name = 'option_label';
  answerInput.maxLength = 100;
  answerInput.placeholder = 'Ej. Deslactosada';
  answerInput.value = option.label || '';
  answerInput.required = true;
  answerLabel.append(answerInput);
  const extraLabel = document.createElement('label');
  extraLabel.textContent = 'Extra ($)';
  const extraInput = document.createElement('input');
  extraInput.name = 'option_extra_price';
  extraInput.type = 'number';
  extraInput.min = '0';
  extraInput.max = '9999.99';
  extraInput.step = '0.01';
  extraInput.value = option.extra_price ?? '0.00';
  extraInput.required = true;
  extraLabel.append(extraInput);
  const remove = document.createElement('button');
  remove.type = 'button';
  remove.className = 'customization-option-remove';
  remove.textContent = 'Quitar';
  remove.addEventListener('click', () => {
    row.remove();
    updateCustomizationOptionRemoveButtons();
  });
  row.append(answerLabel, extraLabel, remove);
  customizationOptionFields.append(row);
  updateCustomizationOptionRemoveButtons();
}

function updateCustomizationOptionRemoveButtons() {
  if (!customizationOptionFields) return;
  const rows = customizationOptionFields.querySelectorAll('.customization-option-row');
  rows.forEach((row) => {
    row.querySelector('.customization-option-remove').disabled = rows.length <= 1;
  });
  const addButton = document.querySelector('#add-customization-option');
  if (addButton) addButton.disabled = rows.length >= 20;
}

function resetCustomizationQuestionForm() {
  if (!customizationQuestionForm || !customizationOptionFields) return;
  customizationQuestionForm.reset();
  customizationQuestionForm.elements.id.value = '';
  document.querySelectorAll('#customization-product-list input[name="product_ids"]').forEach((checkbox) => {
    checkbox.checked = false;
  });
  customizationOptionFields.replaceChildren();
  addCustomizationOptionField();
  addCustomizationOptionField();
  document.querySelector('#cancel-customization-edit').hidden = true;
  customizationQuestionForm.querySelector('[type="submit"]').textContent = 'Guardar pregunta';
}

function renderCustomizationQuestions() {
  if (!customizationQuestionList) return;
  customizationQuestionList.replaceChildren();
  const questions = state.user?.role === 'admin' ? state.customization_questions || [] : [];
  if (!questions.length) {
    addText(customizationQuestionList, 'p', 'inventory-empty', 'Todavía no hay preguntas de personalización.');
    return;
  }
  questions.forEach((question) => {
    const card = document.createElement('article');
    card.className = 'customization-question-card';
    const heading = document.createElement('div');
    heading.className = 'customization-question-card-heading';
    const headingText = document.createElement('div');
    addText(headingText, 'span', 'inventory-category', question.product_names.join(' · ') || 'Sin productos asignados');
    addText(headingText, 'h4', '', question.prompt);
    heading.append(headingText);
    const answers = document.createElement('ul');
    answers.className = 'customization-answer-list';
    question.options.forEach((option) => {
      const answer = document.createElement('li');
      addText(answer, 'span', '', option.label);
      addText(
        answer,
        'strong',
        '',
        Number(option.extra_price) > 0 ? `+${formatPrice(option.extra_price)}` : 'Sin costo'
      );
      answers.append(answer);
    });
    const actions = document.createElement('div');
    actions.className = 'customization-question-actions';
    const edit = document.createElement('button');
    edit.type = 'button';
    edit.className = 'inventory-price-save';
    edit.dataset.editQuestion = String(question.id);
    edit.textContent = 'Editar';
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'inventory-delete';
    remove.dataset.removeQuestion = String(question.id);
    remove.textContent = 'Eliminar';
    actions.append(edit, remove);
    card.append(heading, answers, actions);
    customizationQuestionList.append(card);
  });
}

function openDeleteDialog(product) {
  if (!deleteDialog) return;
  pendingDeleteProduct = product;
  document.querySelector('#delete-message').textContent =
    `Vas a eliminar “${product.name}” (clave ${product.product_key}) del inventario.`;
  deleteDialog.showModal();
}

function syncEditProductPriceFields() {
  if (!editProductForm) return;
  const isDrinkCategory = isDrink({ category: editProductForm.elements.category.value });
  const singlePrice = document.querySelector('#edit-single-price-field');
  const drinkPrices = document.querySelector('#edit-drink-prices-field');
  singlePrice.hidden = isDrinkCategory;
  editProductForm.elements.price.disabled = isDrinkCategory;
  editProductForm.elements.price.required = !isDrinkCategory;
  drinkPrices.hidden = !isDrinkCategory;
  ['small_price', 'medium_price', 'large_price'].forEach((field) => {
    editProductForm.elements[field].disabled = !isDrinkCategory;
    editProductForm.elements[field].required = isDrinkCategory;
  });
}

function openEditProductDialog(product) {
  if (!editProductDialog || !editProductForm) return;
  editProductForm.elements.id.value = product.id;
  editProductForm.elements.name.value = product.name;
  editProductForm.elements.product_key.value = product.product_key;
  editProductForm.elements.stock_quantity.value =
    product.stock_quantity === null ? '' : String(product.stock_quantity);
  editProductForm.elements.category.value = product.category;
  editProductForm.elements.description.value = product.description;
  editProductForm.elements.ingredients.value = product.ingredients || '';
  editProductForm.elements.price.value = product.price ?? '';
  editProductForm.elements.small_price.value = product.small_price ?? '';
  editProductForm.elements.medium_price.value = product.medium_price ?? '';
  editProductForm.elements.large_price.value = product.large_price ?? '';
  editProductForm.elements.is_available.checked = Number(product.is_available) === 1;
  const preview = document.querySelector('#edit-product-photo-preview');
  preview.replaceChildren();
  if (product.image_path) {
    const image = document.createElement('img');
    image.src = product.image_path;
    image.alt = `Foto actual de ${product.name}`;
    preview.append(image);
  } else {
    addText(preview, 'span', '', product.emoji || '☕');
  }
  editProductForm.elements.photo.value = '';
  syncEditProductPriceFields();
  editProductDialog.showModal();
}

function renderInventory() {
  if (!inventoryList || !inventoryCount) return;
  inventoryList.replaceChildren();
  const inventory = state.user?.role === 'admin' ? state.inventory : [];
  inventoryCount.textContent = `${inventory.length} ${inventory.length === 1 ? 'producto' : 'productos'}`;

  if (!inventory.length) {
    addText(inventoryList, 'p', 'inventory-empty', 'Todavía no hay productos. Agrega el primero con el formulario.');
    return;
  }

  inventory.forEach((product) => {
    const drink = isDrink(product);
    const pricesConfigured = !drink || hasDrinkPrices(product);
    const card = document.createElement('article');
    card.className = 'inventory-card';
    card.id = `inventory-product-${product.id}`;
    const image = document.createElement('div');
    image.className = 'inventory-photo';
    if (product.image_path) {
      const photo = document.createElement('img');
      photo.src = product.image_path;
      photo.alt = `Foto de ${product.name}`;
      photo.loading = 'lazy';
      image.append(photo);
    } else {
      addText(image, 'span', '', product.emoji || '☕').setAttribute('aria-hidden', 'true');
    }

    const details = document.createElement('div');
    details.className = 'inventory-details';
    const title = document.createElement('div');
    title.className = 'inventory-product-title';
    addText(title, 'h4', '', product.name);
    addText(title, 'span', 'inventory-status', drink && !pricesConfigured ? 'Precios pendientes' : Number(product.is_available) === 1 ? 'En menú' : 'No disponible');
    const stockQuantity = product.stock_quantity === null ? null : Number(product.stock_quantity);
    addText(
      title,
      'span',
      `inventory-stock-status${stockQuantity !== null && stockQuantity <= 5 ? ' is-low' : ''}`,
      stockQuantity === null ? 'Stock sin registrar' : `${stockQuantity} en existencia`
    );
    details.append(title);
    const identifiers = document.createElement('div');
    identifiers.className = 'inventory-identifiers';
    addText(identifiers, 'span', 'inventory-key', `Clave: ${product.product_key}`);
    addText(identifiers, 'span', 'inventory-category', product.category);
    details.append(identifiers);
    addText(details, 'p', 'inventory-description', product.description);
    addText(details, 'p', 'inventory-ingredients', `Ingredientes: ${product.ingredients || 'No especificados'}`);

    const actions = document.createElement('div');
    actions.className = 'inventory-actions';
    const stockForm = document.createElement('form');
    stockForm.className = 'inventory-stock-form';
    stockForm.dataset.productId = String(product.id);
    const stockLabel = document.createElement('label');
    stockLabel.textContent = 'Actualizar existencias';
    const stockInput = document.createElement('input');
    stockInput.type = 'number';
    stockInput.name = 'stock_quantity';
    stockInput.min = '0';
    stockInput.max = '999999';
    stockInput.step = '1';
    stockInput.value = stockQuantity === null ? '' : String(stockQuantity);
    stockInput.required = true;
    stockInput.setAttribute('aria-label', `Existencias de ${product.name}`);
    stockLabel.append(stockInput);
    const stockSubmit = document.createElement('button');
    stockSubmit.type = 'submit';
    stockSubmit.className = 'inventory-price-save';
    stockSubmit.textContent = 'Guardar stock';
    stockForm.append(stockLabel, stockSubmit);
    stockForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      stockSubmit.disabled = true;
      try {
        await request('update_product_stock', {
          id: Number(stockForm.dataset.productId),
          stock_quantity: stockInput.value,
        });
        await refreshState();
        showToast(`Existencias de ${product.name} actualizadas.`);
      } catch (error) {
        showToast(error.message);
      } finally {
        stockSubmit.disabled = false;
      }
    });
    actions.append(stockForm);
    if (drink) {
      const priceForm = document.createElement('form');
      priceForm.className = 'inventory-price-form';
      priceForm.dataset.productId = product.id;
      const priceInputs = document.createElement('div');
      priceInputs.className = 'inventory-price-inputs';
      [
        ['small_price', 'Chico'],
        ['medium_price', 'Mediano'],
        ['large_price', 'Grande'],
      ].forEach(([field, label]) => {
        const inputLabel = document.createElement('label');
        inputLabel.textContent = label;
        const input = document.createElement('input');
        input.type = 'number';
        input.name = field;
        input.min = '0.01';
        input.max = '9999.99';
        input.step = '0.01';
        input.value = product[field] ?? '';
        input.required = true;
        input.setAttribute('aria-label', `${label} · ${product.name}`);
        inputLabel.append(input);
        priceInputs.append(inputLabel);
      });
      const priceSubmit = document.createElement('button');
      priceSubmit.type = 'submit';
      priceSubmit.className = 'inventory-price-save';
      priceSubmit.textContent = 'Guardar precios';
      priceForm.append(priceInputs, priceSubmit);
      priceForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = priceForm.querySelector('[type="submit"]');
        button.disabled = true;
        try {
          const formData = new FormData(priceForm);
          await request('update_drink_prices', {
            id: Number(priceForm.dataset.productId),
            small_price: formData.get('small_price'),
            medium_price: formData.get('medium_price'),
            large_price: formData.get('large_price'),
          });
          await refreshState();
          showToast(`Precios de ${product.name} actualizados.`);
        } catch (error) {
          showToast(error.message);
        } finally {
          button.disabled = false;
        }
      });
      actions.append(priceForm);
    } else {
      addText(actions, 'strong', 'inventory-price', formatPrice(product.price));
    }
    const buttonActions = document.createElement('div');
    buttonActions.className = 'inventory-button-actions';
    const editButton = document.createElement('button');
    editButton.type = 'button';
    editButton.className = 'inventory-price-save';
    editButton.textContent = 'Editar';
    editButton.setAttribute('aria-label', `Editar ${product.name} completamente`);
    editButton.addEventListener('click', () => openEditProductDialog(product));
    const deleteButton = document.createElement('button');
    deleteButton.type = 'button';
    deleteButton.className = 'inventory-delete';
    deleteButton.textContent = 'Eliminar';
    deleteButton.setAttribute('aria-label', `Eliminar ${product.name} del inventario`);
    deleteButton.addEventListener('click', () => openDeleteDialog(product));
    buttonActions.append(editButton, deleteButton);
    actions.append(buttonActions);
    card.append(image, details, actions);
    inventoryList.append(card);
  });
}

function renderAdminDashboard() {
  if (!adminDashboard || state.user?.role !== 'admin') return;
  const dashboard = state.admin_dashboard;
  if (!dashboard) return;

  document.querySelector('#dashboard-pending-orders').textContent = String(dashboard.pending_orders);
  document.querySelector('#dashboard-sales-today').textContent = formatPrice(dashboard.sales_today);
  document.querySelector('#dashboard-orders-today').textContent =
    `${dashboard.orders_today} ${dashboard.orders_today === 1 ? 'pedido' : 'pedidos'} hoy`;
  document.querySelector('#dashboard-active-products').textContent = String(dashboard.active_products);
  document.querySelector('#dashboard-low-stock-count').textContent = String(dashboard.low_stock_count);

  const salesChart = document.querySelector('#dashboard-sales-chart');
  salesChart.replaceChildren();
  const salesByDay = new Map(dashboard.sales_by_day.map((entry) => [entry.day, entry]));
  const dates = Array.from({ length: 7 }, (_, index) => {
    const date = new Date();
    date.setHours(12, 0, 0, 0);
    date.setDate(date.getDate() - (6 - index));
    const key = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    return { date, key, entry: salesByDay.get(key) || { sales: 0, orders: 0 } };
  });
  const maxSales = Math.max(...dates.map(({ entry }) => Number(entry.sales)), 0);
  dates.forEach(({ date, key, entry }) => {
    const column = document.createElement('div');
    column.className = 'admin-sales-column';
    const amount = Number(entry.sales);
    const value = addText(column, 'span', 'admin-sales-value', formatPrice(amount));
    const barTrack = document.createElement('span');
    barTrack.className = 'admin-sales-track';
    const bar = document.createElement('span');
    bar.className = 'admin-sales-bar';
    bar.style.height = `${maxSales > 0 ? Math.max(amount / maxSales * 100, amount > 0 ? 4 : 0) : 0}%`;
    barTrack.append(bar);
    const label = addText(
      column,
      'span',
      'admin-sales-day',
      date.toLocaleDateString('es-MX', { weekday: 'short' }).replace('.', '')
    );
    column.setAttribute(
      'aria-label',
      `${date.toLocaleDateString('es-MX', { dateStyle: 'long' })}: ${formatPrice(amount)}, ${entry.orders} pedidos`
    );
    column.append(value, barTrack, label);
    salesChart.append(column);
  });

  const productsChart = document.querySelector('#dashboard-products-chart');
  productsChart.replaceChildren();
  const bestSellers = dashboard.best_sellers;
  const maxQuantity = Math.max(...bestSellers.map((entry) => Number(entry.quantity)), 0);
  if (bestSellers.length === 0) {
    addText(productsChart, 'p', 'admin-chart-empty', 'Todavía no hay ventas registradas esta semana.');
  } else {
    bestSellers.forEach((product) => {
      const row = document.createElement('div');
      row.className = 'admin-product-bar-row';
      const name = addText(row, 'span', 'admin-product-bar-name', product.product_name);
      const track = document.createElement('span');
      track.className = 'admin-product-bar-track';
      const bar = document.createElement('span');
      bar.className = 'admin-product-bar';
      bar.style.width = `${Number(product.quantity) / maxQuantity * 100}%`;
      track.append(bar);
      const value = addText(row, 'strong', 'admin-product-bar-value', String(product.quantity));
      row.append(name, track, value);
      row.setAttribute('aria-label', `${product.product_name}: ${product.quantity} unidades`);
      productsChart.append(row);
    });
  }

  const lowStockList = document.querySelector('#dashboard-low-stock-list');
  lowStockList.replaceChildren();
  if (dashboard.low_stock.length === 0) {
    addText(lowStockList, 'p', 'admin-chart-empty', 'No hay productos con poco stock. Los productos sin existencias registradas no se incluyen.');
    return;
  }
  dashboard.low_stock.forEach((product) => {
    const item = document.createElement('a');
    item.className = 'admin-low-stock-item';
    item.href = `#inventory-product-${product.id}`;
    addText(item, 'strong', '', product.name);
    addText(item, 'span', '', `${product.stock_quantity} ${product.stock_quantity === 1 ? 'unidad' : 'unidades'}`);
    lowStockList.append(item);
  });
}

function renderCommunicationWorkspace() {
  const workspace = document.querySelector('#communication-workspace');
  if (!workspace) return;
  const role = state.user?.role || '';
  const customerPanel = document.querySelector('#customer-report-panel');
  const supplyPanel = document.querySelector('#supply-report-panel');
  const adminPanel = document.querySelector('#admin-reports-panel');
  const accessMessage = document.querySelector('#communication-access-message');
  if (customerPanel) customerPanel.hidden = role !== 'cliente';
  if (supplyPanel) supplyPanel.hidden = role !== 'encargado';
  if (adminPanel) adminPanel.hidden = role !== 'admin';
  if (accessMessage) accessMessage.hidden = ['cliente', 'encargado', 'admin'].includes(role);
  const intro = document.querySelector('#communication-intro');
  if (intro) {
    intro.textContent = role === 'cliente'
      ? 'Envía quejas, comentarios, dudas o sugerencias directamente a administración.'
      : role === 'encargado'
        ? 'Registra los ingredientes e insumos que deben reponerse.'
        : role === 'admin'
          ? 'Consulta los mensajes y reportes internos recibidos.'
          : 'Inicia sesión con una cuenta autorizada para acceder a esta sección.';
  }
  const reportList = document.querySelector('#admin-reports-list');
  if (!reportList || role !== 'admin') return;
  reportList.replaceChildren();
  const reports = state.internal_reports || [];
  if (reports.length === 0) {
    addText(reportList, 'p', 'inventory-empty', 'Todavía no hay reportes.');
    return;
  }
  reports.forEach((report) => {
    const article = document.createElement('article');
    article.className = 'internal-report-card';
    const heading = document.createElement('div');
    heading.className = 'internal-report-heading';
    addText(heading, 'strong', '', report.subject);
    addText(heading, 'span', '', report.report_type === 'supplies' ? 'Insumos' : 'Cliente');
    const meta = document.createElement('p');
    meta.textContent = `${report.reporter_name} · ${new Date(report.created_at.replace(' ', 'T')).toLocaleString('es-MX')}`;
    addText(article, 'p', '', report.message);
    article.prepend(heading, meta);
    reportList.append(article);
  });
}

function formatWorkflowDate(value) {
  if (!value) return '—';
  return new Date(String(value).replace(' ', 'T')).toLocaleString('es-MX', {
    dateStyle: 'short',
    timeStyle: 'short',
  });
}

function appendOrderProgress(parent, order) {
  const progress = document.createElement('div');
  progress.className = 'order-progress';
  const label = document.createElement('div');
  label.className = 'order-progress-label';
  addText(label, 'span', '', order.progress >= 100 ? 'Listo para recoger' : `${order.progress}% confirmado en barra`);
  addText(label, 'strong', '', `${order.progress}%`);
  const track = document.createElement('div');
  track.className = 'order-progress-track';
  const fill = document.createElement('span');
  fill.style.width = `${order.progress}%`;
  track.append(fill);
  track.setAttribute('role', 'progressbar');
  track.setAttribute('aria-valuemin', '0');
  track.setAttribute('aria-valuemax', '100');
  track.setAttribute('aria-valuenow', String(order.progress));
  track.setAttribute('aria-label', `Pedido ${order.id}: ${order.progress}% confirmado`);
  progress.append(label, track);
  parent.append(progress);
}

function renderCustomerOrders(list) {
  list.replaceChildren();
  if (!state.orders.length) {
    addText(list, 'p', 'inventory-empty', 'Todavía no tienes pedidos.');
    return;
  }
  state.orders.forEach((order) => {
    const card = document.createElement('article');
    card.className = 'workflow-order-card';
    const heading = document.createElement('div');
    heading.className = 'workflow-order-heading';
    addText(heading, 'h3', '', `Pedido #${order.id}`);
    const paymentPending = order.payment_method === 'cash' && order.payment_status === 'pending';
    addText(heading, 'strong', '', paymentPending ? 'pendiente de pago en sucursal' : order.status.replaceAll('_', ' '));
    const meta = document.createElement('p');
    meta.textContent = `${formatWorkflowDate(order.created_at)} · ${order.service_type === 'comer_ahi' ? 'Comer ahí' : 'Para recoger'} · ${order.payment_method === 'cash' ? 'Efectivo en sucursal' : 'Tarjeta'}`;
    addText(card, 'p', 'workflow-order-items', order.items.map((item) => {
      const options = (item.customizations || []).map((option) => option.option_text).join(', ');
      return `${item.product_name} × ${item.quantity}${options ? ` · ${options}` : ''}`;
    }).join(' | '));
    card.prepend(heading, meta);
    if (paymentPending) {
      addText(card, 'p', 'workflow-order-meta', 'El pedido entrará a preparación cuando caja confirme el pago.');
    } else {
      appendOrderProgress(card, order);
    }
    addText(card, 'strong', 'workflow-order-total', formatPrice(order.total));
    if (order.status === 'entregado') {
      const confirm = addText(card, 'button', 'button button-primary workflow-action', 'Confirmar recepción');
      confirm.type = 'button';
      confirm.dataset.orderAction = 'customer_confirm_received';
      confirm.dataset.orderId = String(order.id);
    }
    list.append(card);
  });
}

function renderOperationOrders() {
  const workspace = document.querySelector('#orders-workspace');
  if (!workspace) return;
  const role = state.user?.role || '';
  const allowedRoles = ['cliente', 'admin', 'encargado', 'cajero', 'barista', 'cocinero', 'vendedor'];
  const accessMessage = document.querySelector('#orders-access-message');
  workspace.hidden = !allowedRoles.includes(role);
  if (accessMessage) accessMessage.hidden = !workspace.hidden;
  if (workspace.hidden) return;

  const customerPanel = document.querySelector('#customer-orders-panel');
  const operationsPanel = document.querySelector('#operations-orders-panel');
  const adminPanel = document.querySelector('#admin-performance-panel');
  const managerStaffPanel = document.querySelector('#manager-staff-panel');
  const isCustomer = role === 'cliente';
  const isAdmin = role === 'admin';
  const hasOperations = !isCustomer;
  customerPanel.hidden = !isCustomer;
  operationsPanel.hidden = !hasOperations;
  adminPanel.hidden = !isAdmin;
  if (managerStaffPanel) managerStaffPanel.hidden = role !== 'encargado';
  if (isCustomer) {
    renderCustomerOrders(document.querySelector('#customer-order-list'));
    return;
  }

  const titleByRole = {
    admin: 'Supervisión de pedidos',
    encargado: 'Supervisión de pedidos activos',
    cajero: 'Pedidos pagados · En espera',
    barista: 'Estación de bebidas',
    cocinero: 'Estación de alimentos y postres',
    vendedor: 'Estación de mercancía',
  };
  document.querySelector('#operations-title').textContent = role === 'cajero'
    ? 'Pedidos y pagos en sucursal'
    : titleByRole[role] || 'Pedidos activos';
  const orders = state.operations?.orders || [];
  const list = document.querySelector('#operations-order-list');
  list.replaceChildren();
  if (orders.length === 0) {
    addText(list, 'p', 'inventory-empty', 'No hay pedidos activos en este momento.');
  }

  const isStation = ['barista', 'cocinero', 'vendedor'].includes(role);
  const canSeeProgress = ['admin', 'encargado', 'cajero'].includes(role);
  const canSeeTiming = ['admin', 'encargado'].includes(role);
  orders.forEach((order) => {
    const card = document.createElement('article');
    card.className = 'workflow-order-card';
    const heading = document.createElement('div');
    heading.className = 'workflow-order-heading';
    addText(heading, 'h3', '', `Pedido #${order.id}`);
    const paymentPending = order.payment_method === 'cash' && order.payment_status === 'pending';
    addText(heading, 'strong', '', paymentPending ? 'pendiente de pago en sucursal' : order.status.replaceAll('_', ' '));
    card.append(heading);
    addText(card, 'p', 'workflow-order-meta', `${order.customer_name} · ${formatWorkflowDate(order.created_at)} · ${order.service_type === 'comer_ahi' ? 'Comer ahí' : 'Para recoger'} · ${order.payment_method === 'cash' ? 'Efectivo' : 'Tarjeta'}`);
    if (canSeeProgress) {
      addText(card, 'p', 'workflow-order-total', formatPrice(order.total));
      if (!paymentPending) appendOrderProgress(card, order);
    }
    if (role === 'cajero' && paymentPending) {
      addText(card, 'p', 'workflow-order-meta', `Tel. ${order.customer_phone} · Confirma el efectivo recibido para enviar a preparación.`);
      const collect = addText(card, 'button', 'button button-primary workflow-action', 'Confirmar pago en efectivo');
      collect.type = 'button';
      collect.dataset.orderAction = 'cashier_confirm_cash_payment';
      collect.dataset.orderId = String(order.id);
    }
    if (role === 'cajero' && order.receipt_overdue) {
      addText(card, 'p', 'workflow-alert', `Alerta: el cliente aún no confirma la recepción. Tel. ${order.customer_phone}`);
    }
    const items = document.createElement('ul');
    items.className = 'workflow-item-list';
    order.items.forEach((item) => {
      const row = document.createElement('li');
      const detail = document.createElement('div');
      addText(detail, 'strong', '', `${item.product_name} × ${item.quantity}`);
      if (item.customizations?.length) {
        addText(detail, 'small', '', item.customizations.map((customization) =>
          `${customization.question_text}: ${customization.option_text}`
        ).join(' · '));
      }
      if (canSeeTiming) {
        addText(detail, 'small', 'workflow-timing', item.station_status === 'en_espera'
          ? `En estación desde ${formatWorkflowDate(item.station_started_at)} · ${item.elapsed_seconds}s`
          : `Listo por ${item.station_employee_name || 'personal'} · ${formatWorkflowDate(item.station_ready_at)} · ${item.elapsed_seconds}s`);
        if (item.cashier_confirmed_at) {
          addText(detail, 'small', 'workflow-timing', `Validado por ${item.item_cashier_name || 'caja'} · ${formatWorkflowDate(item.cashier_confirmed_at)}`);
        }
      }
      row.append(detail);
      if (paymentPending) {
        addText(row, 'span', 'workflow-item-status', 'pendiente de pago');
      } else if (isStation && item.station_status === 'en_espera') {
        const ready = addText(row, 'button', 'button button-primary workflow-action', 'Marcar como listo');
        ready.type = 'button';
        ready.dataset.orderAction = 'station_mark_ready';
        ready.dataset.itemId = String(item.id);
      } else if (role === 'cajero' && item.station_status === 'listo') {
        const confirm = addText(row, 'button', 'button button-light workflow-action', 'Confirmar en barra');
        confirm.type = 'button';
        confirm.dataset.orderAction = 'cashier_confirm_item';
        confirm.dataset.itemId = String(item.id);
      } else {
        addText(row, 'span', 'workflow-item-status', item.station_status.replaceAll('_', ' '));
      }
      items.append(row);
    });
    card.append(items);
    if (role === 'cajero' && order.all_items_confirmed && order.status === 'listo_para_recoger') {
      const deliver = addText(card, 'button', 'button button-primary workflow-action', 'Marcar pedido como entregado');
      deliver.type = 'button';
      deliver.dataset.orderAction = 'cashier_deliver_order';
      deliver.dataset.orderId = String(order.id);
    }
    if (canSeeTiming && order.cashier_name) {
      addText(card, 'p', 'workflow-timing', `Caja / entrega: ${order.cashier_name}${order.delivered_at ? ` · ${formatWorkflowDate(order.delivered_at)}` : ''}`);
    }
    list.append(card);
  });

  const notifications = document.querySelector('#operations-notifications');
  if (notifications) {
    notifications.replaceChildren();
    const events = role === 'encargado' ? state.operations?.notifications || [] : [];
    notifications.hidden = events.length === 0;
    events.forEach((event) => {
      addText(notifications, 'p', '', `${event.type === 'pedido_recibido' ? 'Pedido recibido' : 'Compra realizada'} · #${event.order_id} · ${event.customer_name} · ${formatWorkflowDate(event.event_at)}`);
    });
  }

  if (isAdmin) renderPerformanceDashboard();
  if (role === 'encargado') {
    const staffList = document.querySelector('#manager-staff-list');
    if (staffList) {
      staffList.replaceChildren();
      (state.staff || []).forEach((member) => {
        addText(staffList, 'p', '', `${member.name} · ${member.position} · ${member.employment_status === 'active' ? 'Activo' : member.employment_status === 'leave' ? 'Permiso' : 'Inactivo'}`);
      });
      if (!staffList.children.length) addText(staffList, 'p', '', 'No hay personal operativo registrado.');
    }
  }
}

function renderPerformanceDashboard() {
  const products = document.querySelector('#performance-products');
  const employees = document.querySelector('#performance-employees');
  const history = document.querySelector('#orders-history');
  const eventHistory = document.querySelector('#station-event-history');
  if (!products || !employees || !history || !eventHistory) return;
  const operations = state.operations || {};
  products.replaceChildren();
  (operations.performance_products || []).forEach((row) => {
    addText(products, 'p', '', `${row.product_name}: ${Math.round(Number(row.average_seconds))} s · ${row.completions} preparaciones`);
  });
  if (!products.children.length) addText(products, 'p', '', 'Aún no hay tiempos registrados.');
  employees.replaceChildren();
  (operations.performance_employees || []).forEach((row) => {
    addText(employees, 'p', '', `${row.name} (${row.role}): ${Math.round(Number(row.average_seconds))} s · ${row.completions} preparaciones`);
  });
  if (!employees.children.length) addText(employees, 'p', '', 'Aún no hay tiempos registrados.');
  history.replaceChildren();
  (operations.history || []).forEach((order) => {
    addText(history, 'p', '', `#${order.id} · ${order.customer_name} · ${formatWorkflowDate(order.created_at)} · ${formatPrice(order.total)} · ${order.payment_method === 'cash' ? 'efectivo' : 'tarjeta'} · ${order.payment_status} · ${order.status}${order.cashier_name ? ` · Caja: ${order.cashier_name}` : ''}${order.delivered_at ? ` · Entrega: ${formatWorkflowDate(order.delivered_at)}` : ''}`);
  });
  if (!history.children.length) addText(history, 'p', '', 'Aún no hay pedidos registrados.');
  eventHistory.replaceChildren();
  (operations.event_history || []).forEach((event) => {
    const elapsed = event.elapsed_seconds === null ? '' : ` · ${event.elapsed_seconds}s`;
    addText(eventHistory, 'p', '', `Pedido #${event.order_id}${event.product_name ? ` · ${event.product_name}` : ''} · ${event.action} · ${event.actor_name} (${event.actor_role}) · ${formatWorkflowDate(event.created_at)}${elapsed}`);
  });
  if (!eventHistory.children.length) addText(eventHistory, 'p', '', 'Aún no hay eventos registrados.');
}

function renderStaff() {
  if (!staffManagementSection || !staffSummary) return;
  const isAdmin = state.user?.role === 'admin';
  staffManagementSection.hidden = !isAdmin;
  if (!isAdmin) return;
  staffSummary.replaceChildren();
  const staff = state.staff || [];
  if (!staff.length) {
    addText(staffSummary, 'p', 'inventory-empty', 'Todavía no hay personal asignado.');
    return;
  }
  staff.forEach((member) => {
    const card = document.createElement('article');
    card.className = 'staff-summary-card';
    const photo = document.createElement('div');
    photo.className = 'staff-summary-photo';
    if (member.photo_path) {
      const image = document.createElement('img');
      image.src = member.photo_path;
      image.alt = `Foto de ${member.name}`;
      photo.append(image);
    } else {
      addText(photo, 'span', '', member.name.trim().charAt(0).toUpperCase() || 'P');
    }
    const details = document.createElement('div');
    details.className = 'staff-summary-details';
    addText(details, 'strong', '', member.name);
    addText(details, 'span', 'staff-position', member.position);
    const meta = document.createElement('p');
    meta.textContent = `${member.start_time && member.end_time ? `${member.start_time.slice(0,5)}–${member.end_time.slice(0,5)}` : 'Horario pendiente'} · ${member.employment_status === 'active' ? 'Activo' : member.employment_status === 'leave' ? 'Permiso' : 'Baja'}`;
    details.append(meta);
    const medical = document.createElement('span');
    medical.className = `staff-medical-badge${member.medical_coverage ? ' is-covered' : ''}`;
    medical.textContent = member.medical_coverage ? 'Servicio médico activo' : 'Sin verificar';
    const open = document.createElement('button');
    open.type = 'button';
    open.className = 'inventory-price-save';
    open.dataset.staffProfile = String(member.id);
    open.textContent = 'Ver perfil';
    card.append(photo, details, medical, open);
    staffSummary.append(card);
  });
}

function renderSalesHistory() {
  if (!salesHistorySection || !salesHistoryList || !salesHistoryCount) return;
  const isAdmin = state.user?.role === 'admin';
  salesHistorySection.hidden = !isAdmin;
  if (!isAdmin) return;

  const searchInput = document.querySelector('#sales-history-search');
  const statusInput = document.querySelector('#sales-history-status');
  const search = (searchInput?.value || '').trim().toLowerCase();
  const status = statusInput?.value || '';
  const history = state.sales_history || [];
  const filtered = history.filter((sale) => {
    const itemText = (sale.items || [])
      .map((item) => item.product_name)
      .join(' ')
      .toLowerCase();
    const matchesSearch = !search || [
      sale.id,
      sale.customer_name,
      sale.customer_email,
      itemText,
    ].some((value) => String(value).toLowerCase().includes(search));
    return matchesSearch && (!status || sale.status === status);
  });

  salesHistoryCount.textContent =
    `${filtered.length} ${filtered.length === 1 ? 'venta' : 'ventas'}${filtered.length !== history.length ? ` de ${history.length}` : ''}`;
  salesHistoryList.replaceChildren();
  if (!filtered.length) {
    addText(salesHistoryList, 'p', 'inventory-empty', 'No hay ventas que coincidan con los filtros.');
    return;
  }

  filtered.forEach((sale) => {
    const card = document.createElement('article');
    card.className = 'sales-history-card';
    const heading = document.createElement('div');
    heading.className = 'sales-history-card-heading';
    const title = document.createElement('div');
    addText(title, 'span', 'sales-history-number', `Venta #${sale.id}`);
    const date = new Date(sale.created_at.replace(' ', 'T'));
    addText(title, 'small', '', date.toLocaleString('es-MX', {
      dateStyle: 'medium',
      timeStyle: 'short',
    }));
    heading.append(title);
    addText(heading, 'span', 'sales-history-status', sale.status);
    const customer = document.createElement('div');
    customer.className = 'sales-history-customer';
    addText(customer, 'strong', '', sale.customer_name);
    addText(customer, 'span', '', sale.customer_email);
    const items = document.createElement('ul');
    items.className = 'sales-history-items';
    (sale.items || []).forEach((item) => {
      const row = document.createElement('li');
      const customizationText = (item.customizations || [])
        .map((option) => `${option.question_text}: ${option.option_text}`)
        .join(' · ');
      addText(row, 'span', '', `${item.product_name} × ${item.quantity}${customizationText ? ` · ${customizationText}` : ''}`);
      addText(row, 'strong', '', formatPrice(Number(item.unit_price) * Number(item.quantity)));
      items.append(row);
    });
    const total = document.createElement('div');
    total.className = 'sales-history-total';
    addText(total, 'span', '', 'Total de la venta');
    addText(total, 'strong', '', formatPrice(sale.total));
    card.append(heading, customer, items, total);
    salesHistoryList.append(card);
  });
}

function render() {
  renderMenu();
  renderCart();
  renderAccount();
  renderInventory();
  renderAdminDashboard();
  renderStaff();
  renderSalesHistory();
  renderCommunicationWorkspace();
  renderOperationOrders();
  syncCustomizationQuestionProducts();
  renderCustomizationQuestions();
  renderBanners();
}

function createBannerLink(banner, className) {
  const link = document.createElement('a');
  link.className = className;
  link.href = banner.button_url;
  link.textContent = banner.button_text;
  if (/^https?:\/\//i.test(banner.button_url)) {
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
  }
  const arrow = document.createElement('span');
  arrow.setAttribute('aria-hidden', 'true');
  arrow.textContent = ' →';
  link.append(arrow);
  return link;
}

function renderHomeBanners() {
  if (!homePromotions || !homePromotionTrack) return;
  const banners = (state.banners || []).filter((banner) => Number(banner.is_active) === 1);
  homePromotions.hidden = banners.length === 0;
  if (!banners.length) return;
  homeBannerIndex = homeBannerIndex % banners.length;
  homePromotionTrack.replaceChildren();

  const banner = banners[homeBannerIndex];
  const card = document.createElement('article');
  card.className = 'home-promotion-card';
  const content = document.createElement('div');
  content.className = 'home-promotion-copy';
  addText(content, 'span', 'home-promotion-eyebrow', banner.eyebrow);
  addText(content, 'h2', '', banner.title);
  addText(content, 'p', '', banner.description);
  content.append(createBannerLink(banner, 'home-promotion-cta'));
  const image = document.createElement('div');
  image.className = 'home-promotion-image';
  if (banner.image_path) {
    const photo = document.createElement('img');
    photo.src = banner.image_path;
    photo.alt = '';
    photo.loading = 'lazy';
    image.append(photo);
  } else {
    image.classList.add('home-promotion-image-placeholder');
    addText(image, 'span', '', '☕');
  }
  card.append(content, image);
  homePromotionTrack.append(card);

  const controls = document.querySelector('#home-promotion-controls');
  const dots = document.querySelector('#promotion-dots');
  if (!controls || !dots) return;
  controls.hidden = banners.length < 2;
  dots.replaceChildren();
  banners.forEach((item, index) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.className = `promotion-dot${index === homeBannerIndex ? ' is-active' : ''}`;
    dot.setAttribute('aria-label', `Mostrar anuncio ${index + 1}: ${item.title}`);
    dot.setAttribute('aria-current', String(index === homeBannerIndex));
    dot.addEventListener('click', () => {
      homeBannerIndex = index;
      renderHomeBanners();
    });
    dots.append(dot);
  });
}

function renderAdminBanners() {
  if (!bannerList) return;
  bannerList.replaceChildren();
  const banners = state.user?.role === 'admin' ? state.banners || [] : [];
  if (!banners.length) {
    addText(bannerList, 'p', 'inventory-empty', 'Todavía no hay anuncios. Completa el formulario para crear el primero.');
    return;
  }

  banners.forEach((banner) => {
    const card = document.createElement('article');
    card.className = 'banner-admin-card';
    const image = document.createElement('div');
    image.className = 'banner-admin-card-image';
    if (banner.image_path) {
      const photo = document.createElement('img');
      photo.src = banner.image_path;
      photo.alt = '';
      photo.loading = 'lazy';
      image.append(photo);
    } else {
      image.textContent = '☕';
    }
    const content = document.createElement('div');
    content.className = 'banner-admin-card-copy';
    const stateLabel = Number(banner.is_active) === 1 ? 'Publicado' : 'En pausa';
    addText(content, 'span', `banner-status${Number(banner.is_active) === 1 ? ' is-active' : ''}`, stateLabel);
    addText(content, 'span', 'banner-admin-eyebrow', banner.eyebrow);
    addText(content, 'h4', '', banner.title);
    addText(content, 'p', '', banner.description);
    const actions = document.createElement('div');
    actions.className = 'banner-admin-actions';
    const edit = document.createElement('button');
    edit.type = 'button';
    edit.className = 'inventory-price-save';
    edit.dataset.editBanner = String(banner.id);
    edit.textContent = 'Editar';
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = Number(banner.is_active) === 1 ? 'inventory-delete' : 'inventory-price-save';
    toggle.dataset.toggleBanner = String(banner.id);
    toggle.dataset.nextActive = Number(banner.is_active) === 1 ? '0' : '1';
    toggle.textContent = Number(banner.is_active) === 1 ? 'Pausar' : 'Reactivar';
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'inventory-delete';
    remove.dataset.removeBanner = String(banner.id);
    remove.textContent = 'Eliminar';
    remove.setAttribute('aria-label', `Eliminar el anuncio ${banner.title}`);
    actions.append(edit, toggle, remove);
    card.append(image, content, actions);
    bannerList.append(card);
  });
}

function renderBanners() {
  renderHomeBanners();
  renderAdminBanners();
}

function updateBannerPreview() {
  if (!bannerPreview || !bannerForm) return;
  const eyebrow = bannerForm.elements.eyebrow.value.trim() || 'NOVEDADES DE CAFECITO';
  const title = bannerForm.elements.title.value.trim() || 'Tu próxima pausa favorita';
  const description = bannerForm.elements.description.value.trim() || 'El anuncio aparecerá aquí mientras lo editas.';
  const buttonText = bannerForm.elements.button_text.value.trim() || 'Descubre más';
  const eyebrowNode = bannerPreview.querySelector('.banner-preview-eyebrow');
  const titleNode = bannerPreview.querySelector('.banner-preview-copy strong');
  const descriptionNode = bannerPreview.querySelector('.banner-preview-copy>span:nth-of-type(2)');
  const buttonNode = bannerPreview.querySelector('.banner-preview-cta');
  eyebrowNode.textContent = eyebrow;
  titleNode.textContent = title;
  descriptionNode.textContent = description;
  buttonNode.textContent = `${buttonText} →`;
}

function resetBannerForm() {
  if (!bannerForm) return;
  bannerForm.reset();
  bannerForm.elements.id.value = '';
  bannerForm.elements.button_url.value = 'menu.php';
  const submitButton = bannerForm.querySelector('[type="submit"]');
  submitButton.textContent = 'Publicar anuncio →';
  document.querySelector('#cancel-banner-edit').hidden = true;
  const photoPreview = document.querySelector('#banner-photo-preview');
  photoPreview.replaceChildren();
  addText(photoPreview, 'span', '', '＋');
  if (bannerPreviewImageUrl) {
    URL.revokeObjectURL(bannerPreviewImageUrl);
    bannerPreviewImageUrl = null;
  }
  updateBannerPreview();
  showBannerPreviewImage(null);
}

function showBannerPreviewImage(imagePath) {
  const imageContainer = bannerPreview?.querySelector('.banner-preview-image');
  if (!imageContainer) return;
  imageContainer.replaceChildren();
  if (!imagePath) {
    imageContainer.classList.add('is-placeholder');
    addText(imageContainer, 'span', '', '☕');
    return;
  }
  imageContainer.classList.remove('is-placeholder');
  const image = document.createElement('img');
  image.src = imagePath;
  image.alt = '';
  imageContainer.append(image);
}

function syncCustomizationQuestionProducts() {
  const productList = document.querySelector('#customization-product-list');
  if (!productList || !customizationQuestionForm) return;
  const selectedProductIds = new Set(
    Array.from(productList.querySelectorAll('input[name="product_ids"]:checked'), (input) => input.value)
  );
  productList.replaceChildren();
  const products = state.user?.role === 'admin' ? state.inventory || [] : [];
  if (!products.length) {
    addText(productList, 'p', 'inventory-empty', 'Primero agrega productos al inventario.');
  }
  products.forEach((product) => {
    const label = document.createElement('label');
    label.className = 'customization-product-choice';
    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.name = 'product_ids';
    checkbox.value = String(product.id);
    checkbox.checked = selectedProductIds.has(checkbox.value);
    addText(label, 'span', '', `${product.name} · ${product.category}`);
    label.prepend(checkbox);
    productList.append(label);
  });
  const submitButton = customizationQuestionForm.querySelector('[type="submit"]');
  if (submitButton) submitButton.disabled = products.length === 0;
}

function syncProductPriceFields() {
  if (!productForm) return;
  const isDrinkCategory = ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té']
    .includes(productForm.elements.category.value);
  const singlePriceField = document.querySelector('#single-price-field');
  const drinkPricesField = document.querySelector('#drink-prices-field');
  singlePriceField.hidden = isDrinkCategory;
  productForm.elements.price.disabled = isDrinkCategory;
  productForm.elements.price.required = !isDrinkCategory;
  drinkPricesField.hidden = !isDrinkCategory;
  ['small_price', 'medium_price', 'large_price'].forEach((field) => {
    productForm.elements[field].disabled = !isDrinkCategory;
    productForm.elements[field].required = isDrinkCategory;
  });
}

function openAuth(register = false) {
  if (!authDialog || !authForm) return;
  isRegistering = register;
  const registerName = authForm.querySelector('.register-only');
  registerName.hidden = !register;
  registerName.querySelector('input').required = register;
  document.querySelector('#auth-title').textContent = register ? 'Crea tu cuenta' : 'Inicia sesión';
  document.querySelector('#auth-submit').innerHTML = register
    ? 'Crear cuenta <span aria-hidden="true">→</span>'
    : 'Iniciar sesión <span aria-hidden="true">→</span>';
  authForm.querySelector('[name="password"]').autocomplete = register ? 'new-password' : 'current-password';
  document.querySelector('#auth-switch-prompt').textContent = register ? '¿Ya tienes cuenta?' : '¿Aún no tienes cuenta?';
  document.querySelector('#auth-switch').textContent = register ? 'Iniciar sesión' : 'Crear cuenta de cliente';
  authDialog.showModal();
}

if (menuToggle && mainNav) {
  menuToggle.addEventListener('click', () => {
    const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.setAttribute('aria-expanded', String(!isOpen));
    menuToggle.setAttribute('aria-label', isOpen ? 'Abrir menú' : 'Cerrar menú');
    mainNav.classList.toggle('is-open', !isOpen);
  });

  mainNav.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      menuToggle.setAttribute('aria-expanded', 'false');
      menuToggle.setAttribute('aria-label', 'Abrir menú');
      mainNav.classList.remove('is-open');
    });
  });
}

logoutButton?.addEventListener('click', async () => {
  try {
    await request('logout');
    cart.clear();
    await refreshState();
    showToast('Sesión cerrada.');
    if (adminTools) window.location.href = 'menu.php';
  } catch (error) {
    showToast(error.message);
  }
});

document.querySelector('#close-auth')?.addEventListener('click', () => authDialog.close());
document.querySelector('#auth-switch')?.addEventListener('click', () => openAuth(!isRegistering));

authForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const formData = new FormData(authForm);
  const data = Object.fromEntries(formData.entries());
  try {
    await request(isRegistering ? 'register' : 'login', data);
    authDialog.close();
    authForm.reset();
    await refreshState();
    const roleNames = {
      admin: 'administrador',
      cliente: 'cliente',
      cajero: 'cajero',
      barista: 'barista',
      cocinero: 'cocinero',
      vendedor: 'vendedor',
      encargado: 'encargado',
    };
    showToast(`Sesión iniciada como ${roleNames[state.user.role] || 'usuario'}.`);
    if (menuCategories) window.location.hash = 'menu';
  } catch (error) {
    showToast(error.message);
  }
});

productForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = productForm.querySelector('[type="submit"]');
  submitButton.disabled = true;
  try {
    await request('add_product', new FormData(productForm));
    productForm.reset();
    productForm.elements.category.value = '';
    syncProductPriceFields();
    const preview = document.querySelector('#photo-preview');
    preview.replaceChildren();
    addText(preview, 'span', '', '＋');
    await refreshState();
    showToast('Producto agregado al menú.');
  } catch (error) {
    showToast(error.message);
  } finally {
    submitButton.disabled = false;
  }
});

productForm?.elements.category?.addEventListener('change', syncProductPriceFields);
syncProductPriceFields();

bannerForm?.addEventListener('input', updateBannerPreview);
bannerForm?.elements.photo?.addEventListener('change', (event) => {
  const file = event.currentTarget.files?.[0];
  if (!file) return;
  if (bannerPreviewImageUrl) URL.revokeObjectURL(bannerPreviewImageUrl);
  bannerPreviewImageUrl = URL.createObjectURL(file);
  const photoPreview = document.querySelector('#banner-photo-preview');
  photoPreview.replaceChildren();
  const thumbnail = document.createElement('img');
  thumbnail.src = bannerPreviewImageUrl;
  thumbnail.alt = 'Vista previa de la imagen del anuncio';
  photoPreview.append(thumbnail);
  showBannerPreviewImage(bannerPreviewImageUrl);
});

bannerForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = bannerForm.querySelector('[type="submit"]');
  submitButton.disabled = true;
  try {
    const isEditing = Boolean(bannerForm.elements.id.value);
    await request('save_banner', new FormData(bannerForm));
    await refreshState();
    resetBannerForm();
    showToast(isEditing ? 'Anuncio actualizado.' : 'Anuncio publicado en el inicio.');
  } catch (error) {
    showToast(error.message);
  } finally {
    submitButton.disabled = false;
  }
});

document.querySelector('#cancel-banner-edit')?.addEventListener('click', resetBannerForm);

bannerList?.addEventListener('click', async (event) => {
  const editButton = event.target.closest('[data-edit-banner]');
  if (editButton) {
    const banner = state.banners.find((item) => Number(item.id) === Number(editButton.dataset.editBanner));
    if (!banner || !bannerForm) return;
    bannerForm.elements.id.value = String(banner.id);
    bannerForm.elements.eyebrow.value = banner.eyebrow;
    bannerForm.elements.title.value = banner.title;
    bannerForm.elements.description.value = banner.description;
    bannerForm.elements.button_text.value = banner.button_text;
    bannerForm.elements.button_url.value = banner.button_url;
    bannerForm.elements.photo.value = '';
    const photoPreview = document.querySelector('#banner-photo-preview');
    photoPreview.replaceChildren();
    if (banner.image_path) {
      const thumbnail = document.createElement('img');
      thumbnail.src = banner.image_path;
      thumbnail.alt = 'Imagen actual del anuncio';
      photoPreview.append(thumbnail);
    } else {
      addText(photoPreview, 'span', '', '＋');
    }
    showBannerPreviewImage(banner.image_path);
    updateBannerPreview();
    document.querySelector('#cancel-banner-edit').hidden = false;
    bannerForm.querySelector('[type="submit"]').textContent = 'Guardar cambios →';
    bannerForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  const removeButton = event.target.closest('[data-remove-banner]');
  if (removeButton) {
    const banner = state.banners.find((item) => Number(item.id) === Number(removeButton.dataset.removeBanner));
    if (!banner) return;
    if (!window.confirm(`¿Eliminar definitivamente el anuncio “${banner.title}”? Esta acción no se puede deshacer.`)) return;
    removeButton.disabled = true;
    try {
      await request('remove_banner', { id: Number(removeButton.dataset.removeBanner) });
      await refreshState();
      showToast('Anuncio eliminado.');
    } catch (error) {
      showToast(error.message);
      removeButton.disabled = false;
    }
    return;
  }

  const toggleButton = event.target.closest('[data-toggle-banner]');
  if (!toggleButton) return;
  toggleButton.disabled = true;
  try {
    await request('toggle_banner', {
      id: Number(toggleButton.dataset.toggleBanner),
      is_active: Number(toggleButton.dataset.nextActive),
    });
    await refreshState();
    showToast(Number(toggleButton.dataset.nextActive) ? 'Anuncio reactivado.' : 'Anuncio pausado.');
  } catch (error) {
    showToast(error.message);
    toggleButton.disabled = false;
  }
});

document.querySelector('#promotion-previous')?.addEventListener('click', () => {
  const count = (state.banners || []).filter((banner) => Number(banner.is_active) === 1).length;
  if (!count) return;
  homeBannerIndex = (homeBannerIndex + count - 1) % count;
  renderHomeBanners();
});

document.querySelector('#promotion-next')?.addEventListener('click', () => {
  const count = (state.banners || []).filter((banner) => Number(banner.is_active) === 1).length;
  if (!count) return;
  homeBannerIndex = (homeBannerIndex + 1) % count;
  renderHomeBanners();
});

if (customizationQuestionForm && customizationOptionFields) {
  addCustomizationOptionField();
  addCustomizationOptionField();
}

document.querySelector('#add-customization-option')?.addEventListener('click', () => {
  addCustomizationOptionField();
});

document.querySelector('#cancel-customization-edit')?.addEventListener('click', resetCustomizationQuestionForm);

customizationQuestionForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = customizationQuestionForm.querySelector('[type="submit"]');
  const options = Array.from(customizationOptionFields.querySelectorAll('.customization-option-row')).map((row) => ({
    label: row.querySelector('[name="option_label"]').value.trim(),
    extra_price: row.querySelector('[name="option_extra_price"]').value,
  }));
  submitButton.disabled = true;
  try {
    const id = customizationQuestionForm.elements.id.value;
    await request('save_customization_question', {
      ...(id ? { id: Number(id) } : {}),
      product_ids: Array.from(
        customizationQuestionForm.querySelectorAll('input[name="product_ids"]:checked'),
        (checkbox) => Number(checkbox.value)
      ),
      prompt: customizationQuestionForm.elements.prompt.value.trim(),
      options,
    });
    resetCustomizationQuestionForm();
    await refreshState();
    showToast('Pregunta y respuestas guardadas.');
  } catch (error) {
    showToast(error.message);
  } finally {
    submitButton.disabled = false;
  }
});

customizationQuestionList?.addEventListener('click', async (event) => {
  const editButton = event.target.closest('[data-edit-question]');
  if (editButton) {
    const question = state.customization_questions.find((entry) => entry.id === Number(editButton.dataset.editQuestion));
    if (!question || !customizationQuestionForm || !customizationOptionFields) return;
    customizationQuestionForm.elements.id.value = String(question.id);
    const selectedProductIds = new Set(question.product_ids.map(String));
    Array.from(customizationQuestionForm.querySelectorAll('input[name="product_ids"]')).forEach((checkbox) => {
      checkbox.checked = selectedProductIds.has(checkbox.value);
    });
    customizationQuestionForm.elements.prompt.value = question.prompt;
    customizationOptionFields.replaceChildren();
    question.options.forEach((option) => addCustomizationOptionField(option));
    document.querySelector('#cancel-customization-edit').hidden = false;
    customizationQuestionForm.querySelector('[type="submit"]').textContent = 'Guardar cambios';
    customizationQuestionForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  const removeButton = event.target.closest('[data-remove-question]');
  if (!removeButton) return;
  const question = state.customization_questions.find((entry) => entry.id === Number(removeButton.dataset.removeQuestion));
  if (!question || !window.confirm(`¿Eliminar la pregunta “${question.prompt}” y sus respuestas?`)) return;
  removeButton.disabled = true;
  try {
    await request('remove_customization_question', { id: question.id });
    await refreshState();
    showToast('Pregunta eliminada. Los pedidos anteriores conservan sus personalizaciones.');
  } catch (error) {
    showToast(error.message);
    removeButton.disabled = false;
  }
});

productForm?.elements.photo?.addEventListener('change', (event) => {
  const file = event.currentTarget.files?.[0];
  const preview = document.querySelector('#photo-preview');
  preview.replaceChildren();
  if (!file) {
    addText(preview, 'span', '', '＋');
    return;
  }
  const image = document.createElement('img');
  image.src = URL.createObjectURL(file);
  image.alt = 'Vista previa de la foto';
  image.onload = () => URL.revokeObjectURL(image.src);
  preview.append(image);
});

editProductForm?.elements.category?.addEventListener('change', syncEditProductPriceFields);
editProductForm?.elements.photo?.addEventListener('change', (event) => {
  const file = event.currentTarget.files?.[0];
  const preview = document.querySelector('#edit-product-photo-preview');
  preview.replaceChildren();
  if (!file) {
    addText(preview, 'span', '', '＋');
    return;
  }
  const image = document.createElement('img');
  image.src = URL.createObjectURL(file);
  image.alt = 'Vista previa de la nueva foto';
  image.onload = () => URL.revokeObjectURL(image.src);
  preview.append(image);
});

editProductForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = editProductForm.querySelector('[type="submit"]');
  submitButton.disabled = true;
  try {
    await request('update_product', new FormData(editProductForm));
    editProductDialog.close();
    await refreshState();
    showToast('Producto actualizado completamente.');
  } catch (error) {
    showToast(error.message);
  } finally {
    submitButton.disabled = false;
  }
});

document.querySelector('#cancel-edit-product')?.addEventListener('click', () => editProductDialog?.close());
document.querySelector('#close-edit-product')?.addEventListener('click', () => editProductDialog?.close());

document.querySelector('#cancel-delete')?.addEventListener('click', () => {
  pendingDeleteProduct = null;
  deleteDialog.close();
});

document.querySelector('#confirm-delete')?.addEventListener('click', async (event) => {
  if (!pendingDeleteProduct) return;
  const button = event.currentTarget;
  button.disabled = true;
  try {
    const result = await request('remove_product', { id: Number(pendingDeleteProduct.id) });
    deleteDialog.close();
    pendingDeleteProduct = null;
    await refreshState();
    showToast(result.warning || 'Producto eliminado permanentemente del inventario.');
  } catch (error) {
    showToast(error.message);
  } finally {
    button.disabled = false;
  }
});

productCustomizationForm?.addEventListener('change', (event) => {
  if (event.target.matches('input[name="customization_option"]')) updateCustomizationSurcharge();
});

document.querySelector('#close-customization')?.addEventListener('click', () => customizationDialog.close());
document.querySelector('#cancel-customization')?.addEventListener('click', () => customizationDialog.close());

customizationDialog?.addEventListener('close', () => {
  pendingCustomizationProduct = null;
  pendingCustomizationSize = null;
});

productCustomizationForm?.addEventListener('submit', (event) => {
  event.preventDefault();
  if (!pendingCustomizationProduct) return;
  const selectedIds = Array.from(
    productCustomizationForm.querySelectorAll('input[name="customization_option"]:checked'),
    (input) => Number(input.value)
  );
  const product = pendingCustomizationProduct;
  const size = pendingCustomizationSize;
  customizationDialog.close();
  addToCart(product, size, selectedIds);
});

function getCartPayload() {
  return Array.from(cart, ([key, quantity]) => {
    const { id, size, optionIds } = parseCartKey(key);
    return {
      id: Number(id),
      quantity,
      ...(size ? { size } : {}),
      option_ids: optionIds,
    };
  });
}

document.querySelector('#place-order')?.addEventListener('click', () => {
  if (!state.user || state.user.role !== 'cliente') {
    showToast(state.user ? 'Solo clientes pueden confirmar pedidos.' : 'Inicia sesión o crea una cuenta de cliente para confirmar tu pedido.');
    if (!state.user) openAuth();
    return;
  }
  paymentError.textContent = '';
  paymentForm.reset();
  document.querySelector('#stripe-payment-element').hidden = true;
  document.querySelector('#prepare-payment').hidden = false;
  document.querySelector('#prepare-payment').textContent = 'Continuar al pago con tarjeta';
  document.querySelector('#confirm-payment').hidden = true;
  document.querySelector('#confirm-payment').disabled = false;
  if (stripePaymentElement) {
    stripePaymentElement.destroy();
    stripePaymentElement = null;
  }
  pendingPaymentIntentId = '';
  paymentDialog.showModal();
});

document.querySelector('#close-payment')?.addEventListener('click', () => paymentDialog.close());

paymentForm?.elements.payment_method.addEventListener('change', (event) => {
  const isCash = event.currentTarget.value === 'cash';
  const prepareButton = document.querySelector('#prepare-payment');
  prepareButton.textContent = isCash ? 'Crear pedido para pagar en sucursal' : 'Continuar al pago con tarjeta';
  paymentError.textContent = '';
  if (isCash && stripePaymentElement) {
    stripePaymentElement.destroy();
    stripePaymentElement = null;
    stripeElements = null;
    pendingPaymentIntentId = '';
    document.querySelector('#stripe-payment-element').hidden = true;
    prepareButton.hidden = false;
    document.querySelector('#confirm-payment').hidden = true;
  }
});

document.querySelector('#prepare-payment')?.addEventListener('click', async (event) => {
  if (!paymentForm.reportValidity()) return;
  const button = event.currentTarget;
  const formData = new FormData(paymentForm);
  const payload = {
    items: getCartPayload(),
    phone: String(formData.get('phone') || '').trim(),
    service_type: String(formData.get('service_type') || ''),
  };
  const paymentMethod = String(formData.get('payment_method') || '');
  button.disabled = true;
  paymentError.textContent = '';
  try {
    if (paymentMethod === 'cash') {
      const result = await request('place_order', { ...payload, payment_method: 'cash' });
      await completePlacedOrder(result, payload);
      showToast('Ticket generado. Presenta tu pedido en sucursal para pagar en efectivo.');
      return;
    }
    if (!stripePublicKey || typeof window.Stripe !== 'function') {
      throw new Error('El pago con tarjeta no está configurado. Puedes elegir efectivo en sucursal o contactar a administración.');
    }
    const response = await fetch('crear_checkout_stripe.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': state.csrf,
      },
      body: JSON.stringify(payload),
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'No se pudo preparar el pago.');
    window.location.href = result.url;
    return;
  } catch (error) {
    paymentError.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

paymentForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (paymentForm.elements.payment_method.value !== 'card' || !pendingPaymentIntentId || !stripeElements) return;
  const button = document.querySelector('#confirm-payment');
  const formData = new FormData(paymentForm);
  const payload = {
    items: getCartPayload(),
    phone: String(formData.get('phone') || '').trim(),
    service_type: String(formData.get('service_type') || ''),
  };
  button.disabled = true;
  paymentError.textContent = '';
  try {
    const confirmation = await stripeClient.confirmPayment({
      elements: stripeElements,
      redirect: 'if_required',
      confirmParams: { return_url: window.location.href },
    });
    if (confirmation.error) throw new Error(confirmation.error.message || 'El pago no se pudo confirmar.');
    if (confirmation.paymentIntent?.status !== 'succeeded'
      || confirmation.paymentIntent.id !== pendingPaymentIntentId) {
      throw new Error('Stripe no confirmó el pago. No se guardó el pedido.');
    }

    const result = await request('place_order', {
      ...payload,
      payment_method: 'card',
      payment_intent_id: confirmation.paymentIntent.id,
    });
    await completePlacedOrder(result, payload, true);
  } catch (error) {
    paymentError.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

document.querySelector('#close-receipt')?.addEventListener('click', () => receiptDialog.close());
document.querySelector('#print-receipt')?.addEventListener('click', () => window.print());

document.querySelector('#customer-report-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  try {
    const result = await request('submit_customer_report', Object.fromEntries(new FormData(form)));
    form.reset();
    showToast(result.sms_sent ? 'Mensaje enviado y notificado a administración.' : 'Mensaje guardado; no se pudo enviar la notificación SMS.');
  } catch (error) {
    showToast(error.message);
  } finally {
    button.disabled = false;
  }
});

document.querySelector('#supply-report-form')?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  try {
    const result = await request('submit_supply_report', Object.fromEntries(new FormData(form)));
    form.reset();
    showToast(result.sms_sent ? 'Reporte enviado y notificado a administración.' : 'Reporte guardado; no se pudo enviar la notificación SMS.');
  } catch (error) {
    showToast(error.message);
  } finally {
    button.disabled = false;
  }
});

document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-order-action]');
  if (!button) return;
  const { orderAction, itemId, orderId } = button.dataset;
  const actionData = orderAction === 'station_mark_ready' || orderAction === 'cashier_confirm_item'
    ? { item_id: Number(itemId) }
    : { order_id: Number(orderId) };
  button.disabled = true;
  try {
    await request(orderAction, actionData);
    await refreshState();
    showToast('Estado del pedido actualizado.');
  } catch (error) {
    showToast(error.message);
  } finally {
    button.disabled = false;
  }
});

const adminSidebarLinks = document.querySelectorAll('[data-admin-section]');

function setActiveAdminSection(sectionId) {
  adminSidebarLinks.forEach((link) => {
    link.classList.toggle('is-active', link.dataset.adminSection === sectionId);
  });
}

adminSidebarLinks.forEach((link) => {
  link.addEventListener('click', () => setActiveAdminSection(link.dataset.adminSection));
});

window.addEventListener('hashchange', () => {
  const sectionId = window.location.hash.slice(1);
  if (sectionId) setActiveAdminSection(sectionId);
});
if (window.location.hash) {
  setActiveAdminSection(window.location.hash.slice(1));
}

document.querySelector('#sales-history-search')?.addEventListener('input', renderSalesHistory);
document.querySelector('#sales-history-status')?.addEventListener('change', renderSalesHistory);

const showAddStaff = () => {
  if (!staffAddForm) return;
  staffAddForm.hidden = false;
  staffAddForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
};
const hideAddStaff = () => {
  if (!staffAddForm) return;
  staffAddForm.reset();
  staffAddForm.elements.id.value = '';
  staffAddForm.elements.password.required = true;
  staffAddForm.elements.password.placeholder = '';
  staffAddForm.elements.admin_password.required = false;
  document.querySelector('#staff-admin-password-edit').hidden = true;
  document.querySelector('#staff-add-form [type="submit"]').textContent = 'Guardar personal ';
  staffAddForm.hidden = true;
  const preview = document.querySelector('#staff-photo-preview');
  if (preview) {
    preview.replaceChildren();
    addText(preview, 'span', '', '＋');
  }
};
document.querySelector('#show-add-staff')?.addEventListener('click', showAddStaff);
document.querySelector('#cancel-add-staff')?.addEventListener('click', hideAddStaff);
document.querySelector('#close-add-staff')?.addEventListener('click', hideAddStaff);

document.querySelector('#staff-photo')?.addEventListener('change', (event) => {
  const file = event.currentTarget.files?.[0];
  const preview = document.querySelector('#staff-photo-preview');
  if (!preview) return;
  preview.replaceChildren();
  if (!file) {
    addText(preview, 'span', '', '＋');
    return;
  }
  const image = document.createElement('img');
  image.src = URL.createObjectURL(file);
  image.alt = 'Vista previa de la foto';
  image.onload = () => URL.revokeObjectURL(image.src);
  preview.append(image);
});

staffAddForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = staffAddForm.querySelector('[type="submit"]');
  submitButton.disabled = true;
  try {
    const isEditing = Boolean(staffAddForm.elements.id.value);
    await request(isEditing ? 'update_staff' : 'add_staff', new FormData(staffAddForm));
    hideAddStaff();
    await refreshState();
    showToast(isEditing ? 'Perfil actualizado correctamente.' : 'Personal asignado correctamente.');
  } catch (error) {
    showToast(error.message);
  } finally {
    submitButton.disabled = false;
  }
});

staffSummary?.addEventListener('click', (event) => {
  const button = event.target.closest('[data-staff-profile]');
  if (!button) return;
  pendingStaffProfileId = Number(button.dataset.staffProfile);
  if (!staffPasswordDialog) return;
  staffPasswordForm.reset();
  staffPasswordDialog.showModal();
});

staffPasswordForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (!pendingStaffProfileId) return;
  const submitButton = staffPasswordForm.querySelector('[type="submit"]');
  submitButton.disabled = true;
  try {
    const password = staffPasswordForm.elements.password.value;
    const result = await request('verify_staff_profile', {
      id: pendingStaffProfileId,
      password,
    });
    staffPasswordDialog.close();
    renderProtectedStaffProfile(result.profile);
  } catch (error) {
    showToast(error.message);
  } finally {
    submitButton.disabled = false;
  }
});

function renderProtectedStaffProfile(profile) {
  const content = document.querySelector('#staff-profile-content');
  if (!content || !staffProfileDialog) return;
  content.replaceChildren();

  const header = document.createElement('div');
  header.className = 'staff-profile-identity';
  const photo = document.createElement('div');
  photo.className = 'staff-profile-photo';
  if (profile.photo_path) {
    const image = document.createElement('img');
    image.src = profile.photo_path;
    image.alt = `Foto de ${profile.name}`;
    photo.append(image);
  } else {
    addText(photo, 'span', '', profile.name.trim().charAt(0).toUpperCase() || 'P');
  }
  const identity = document.createElement('div');
  addText(identity, 'strong', '', profile.name);
  addText(identity, 'span', '', `${profile.position}${profile.secondary_roles ? ` · ${profile.secondary_roles}` : ''}`);
  addText(identity, 'small', '', profile.employment_status === 'active' ? 'Personal activo' : profile.employment_status === 'leave' ? 'Con permiso o incapacidad' : 'Personal dado de baja');
  header.append(photo, identity);

  const grid = document.createElement('div');
  grid.className = 'staff-profile-grid';
  const fields = [
    ['Correo', profile.email],
    ['Puesto principal', profile.position],
    ['Roles adicionales', profile.secondary_roles || 'Ninguno'],
    ['Fecha de ingreso', profile.date_joined || 'No registrada'],
    ['Horario', profile.start_time && profile.end_time ? `${profile.start_time.slice(0,5)}–${profile.end_time.slice(0,5)}` : 'No registrado'],
    ['Días o turno', profile.work_schedule || 'No registrado'],
    ['Teléfono', profile.phone || 'No registrado'],
    ['Dirección', profile.address || 'No registrada'],
    ['Fecha de nacimiento', profile.birth_date || 'No registrada'],
    ['Contacto de emergencia', profile.emergency_contact || 'No registrado'],
    ['Teléfono de emergencia', profile.emergency_phone || 'No registrado'],
    ['Servicio médico', profile.medical_coverage ? 'Dado de alta' : 'No marcado'],
  ];
  fields.forEach(([label, value]) => {
    const field = document.createElement('div');
    addText(field, 'span', '', label);
    addText(field, 'strong', '', value);
    grid.append(field);
  });
  if (profile.notes) {
    const notes = document.createElement('div');
    notes.className = 'staff-profile-notes';
    addText(notes, 'span', '', 'Notas internas');
    addText(notes, 'p', '', profile.notes);
    grid.append(notes);
  }
  const documents = document.createElement('div');
  documents.className = 'staff-profile-documents';
  addText(documents, 'h3', '', 'Papeles adjuntos');
  if (!profile.documents?.length) {
    addText(documents, 'p', '', 'No hay documentos adjuntos.');
  } else {
    profile.documents.forEach((documentRecord) => {
      const link = document.createElement('a');
      link.href = documentRecord.file_path;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = documentRecord.title;
      documents.append(link);
    });
  }
  const actions = document.createElement('div');
  actions.className = 'staff-profile-actions';
  const edit = document.createElement('button');
  edit.type = 'button';
  edit.className = 'inventory-price-save';
  edit.textContent = 'Editar perfil';
  edit.addEventListener('click', () => openStaffEdit(profile));
  const remove = document.createElement('button');
  remove.type = 'button';
  remove.className = 'inventory-delete';
  remove.textContent = 'Despedido';
  remove.addEventListener('click', () => removeStaffMember(profile));
  actions.append(edit, remove);
  content.append(header, grid, documents, actions);
  staffProfileDialog.showModal();
}

function openStaffEdit(profile) {
  if (!staffAddForm) return;
  staffProfileDialog?.close();
  staffAddForm.hidden = false;
  staffAddForm.elements.id.value = String(profile.id);
  staffAddForm.elements.name.value = profile.name;
  staffAddForm.elements.email.value = profile.email;
  staffAddForm.elements.password.value = '';
  staffAddForm.elements.password.required = false;
  staffAddForm.elements.password.placeholder = 'Dejar vacío para conservar';
  staffAddForm.elements.position.value = profile.position;
  staffAddForm.elements.secondary_roles.value = profile.secondary_roles || '';
  staffAddForm.elements.date_joined.value = profile.date_joined || '';
  staffAddForm.elements.start_time.value = profile.start_time ? profile.start_time.slice(0,5) : '';
  staffAddForm.elements.end_time.value = profile.end_time ? profile.end_time.slice(0,5) : '';
  staffAddForm.elements.work_schedule.value = profile.work_schedule || '';
  staffAddForm.elements.phone.value = profile.phone || '';
  staffAddForm.elements.address.value = profile.address || '';
  staffAddForm.elements.birth_date.value = profile.birth_date || '';
  staffAddForm.elements.emergency_contact.value = profile.emergency_contact || '';
  staffAddForm.elements.emergency_phone.value = profile.emergency_phone || '';
  staffAddForm.elements.employment_status.value = profile.employment_status;
  staffAddForm.elements.medical_coverage.checked = Boolean(profile.medical_coverage);
  staffAddForm.elements.notes.value = profile.notes || '';
  staffAddForm.elements.admin_password.required = true;
  document.querySelector('#staff-admin-password-edit').hidden = false;
  const submitButton = staffAddForm.querySelector('[type="submit"]');
  submitButton.textContent = 'Guardar cambios';
  staffAddForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function removeStaffMember(profile) {
  if (!window.confirm(`¿Dar de baja definitivamente a ${profile.name}? Se eliminará su cuenta y expediente del sistema.`)) return;
  const adminPassword = window.prompt('Ingresa la contraseña del administrador para confirmar la baja.');
  if (adminPassword === null) return;
  try {
    await request('remove_staff', {
      id: profile.id,
      admin_password: adminPassword,
    });
    staffProfileDialog?.close();
    await refreshState();
    showToast(`${profile.name} fue eliminado del personal.`);
  } catch (error) {
    showToast(error.message);
  }
}

document.querySelector('#close-staff-password')?.addEventListener('click', () => staffPasswordDialog?.close());
document.querySelector('#close-staff-profile')?.addEventListener('click', () => staffProfileDialog?.close());

refreshState().catch((error) => showToast(error.message));
if (document.querySelector('#orders-workspace')) {
  window.setInterval(() => {
    refreshState().catch((error) => showToast(`No se pudo actualizar la vista de pedidos: ${error.message}`));
  }, 12000);
}

// Stripe Checkout return handling
const __sp = new URLSearchParams(window.location.search);
const __sid = __sp.get('session_id');
if (__sid) { fetch('confirmar_checkout.php?session_id=' + encodeURIComponent(__sid)).then(r=>r.json()).then(d=>{ alert(d.paid ? 'Pago confirmado. Folio: ' + __sid : 'Pago no confirmado.'); history.replaceState({},'',window.location.pathname); }); }
if (__sp.get('canceled') === '1') { alert('Pago cancelado. Tus productos siguen en el carrito.'); history.replaceState({},'',window.location.pathname); }
