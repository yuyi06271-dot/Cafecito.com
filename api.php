<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require_once __DIR__ . '/order_pricing.php';
start_app_session();

const LOW_STOCK_THRESHOLD = 5;

function remove_product_image(?string $imagePath): bool
{
    if ($imagePath === null || $imagePath === '') {
        return true;
    }

    $prefix = 'uploads/products/';
    if (!str_starts_with($imagePath, $prefix) || basename($imagePath) !== substr($imagePath, strlen($prefix))) {
        return false;
    }

    $directory = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products');
    $path = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath));
    if ($path === false) {
        return true;
    }

    return $directory !== false && dirname($path) === $directory && is_file($path) && unlink($path);
}

function remove_banner_image(?string $imagePath): bool
{
    if ($imagePath === null || $imagePath === '') {
        return true;
    }

    $prefix = 'uploads/banners/';
    if (!str_starts_with($imagePath, $prefix) || basename($imagePath) !== substr($imagePath, strlen($prefix))) {
        return false;
    }

    $directory = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'banners');
    $path = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath));
    if ($path === false) {
        return true;
    }

    return $directory !== false && dirname($path) === $directory && is_file($path) && unlink($path);
}

function store_banner_image(?array $photo): ?string
{
    if ($photo === null || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !isset($photo['tmp_name'], $photo['size']) || !is_uploaded_file($photo['tmp_name'])) {
        respond(['error' => 'Selecciona una imagen válida para el anuncio.'], 422);
    }
    if ((int) $photo['size'] < 1 || (int) $photo['size'] > 5 * 1024 * 1024) {
        respond(['error' => 'La imagen del anuncio debe pesar menos de 5 MB.'], 422);
    }

    $imageInfo = @getimagesize($photo['tmp_name']);
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($photo['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($imageInfo === false || !isset($extensions[$mime]) || $imageInfo['mime'] !== $mime
        || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 6000 || $imageInfo[1] > 6000
        || $imageInfo[0] * $imageInfo[1] > 24000000) {
        respond(['error' => 'La imagen debe ser JPG, PNG o WebP y medir como máximo 6000 × 6000 px.'], 422);
    }

    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'banners';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('No se pudo preparar la carpeta de imágenes de anuncios.');
    }
    if (is_link($uploadDirectory) || !is_writable($uploadDirectory)) {
        throw new RuntimeException('La carpeta de imágenes de anuncios no es segura o no permite escritura.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $imagePath = 'uploads/banners/' . $fileName;
    if (!move_uploaded_file(
        $photo['tmp_name'],
        $uploadDirectory . DIRECTORY_SEPARATOR . $fileName
    )) {
        throw new RuntimeException('No se pudo guardar la imagen del anuncio.');
    }

    return $imagePath;
}

function is_drink_category(string $category): bool
{
    return in_array($category, ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té'], true);
}

function remove_staff_file(?string $filePath): bool
{
    if ($filePath === null || $filePath === '') return true;
    $allowedPrefixes = ['uploads/staff/photos/', 'uploads/staff/documents/'];
    $isAllowed = false;
    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($filePath, $prefix) && basename($filePath) === substr($filePath, strlen($prefix))) {
            $isAllowed = true;
            break;
        }
    }
    if (!$isAllowed) return false;
    $path = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $filePath));
    if ($path === false) return true;
    $staffDirectory = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'staff');
    return $staffDirectory !== false
        && str_starts_with($path, $staffDirectory)
        && is_file($path)
        && unlink($path);
}

function store_staff_photo(?array $photo): ?string
{
    if ($photo === null || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !isset($photo['tmp_name'], $photo['size']) || !is_uploaded_file($photo['tmp_name'])
        || (int) $photo['size'] > 5 * 1024 * 1024) {
        respond(['error' => 'Selecciona una foto válida de máximo 5 MB.'], 422);
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($photo['tmp_name']);
    if ($info === false || !isset($extensions[$mime]) || $info['mime'] !== $mime
        || $info[0] < 1 || $info[1] > 6000 || $info[0] * $info[1] > 24000000) {
        respond(['error' => 'La foto debe ser JPG, PNG o WebP.'], 422);
    }
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'staff' . DIRECTORY_SEPARATOR . 'photos';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('No se pudo preparar la carpeta de fotos del personal.');
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($photo['tmp_name'], $directory . DIRECTORY_SEPARATOR . $fileName)) {
        throw new RuntimeException('No se pudo guardar la foto del personal.');
    }
    return 'uploads/staff/photos/' . $fileName;
}

function store_staff_document(array $document): ?array
{
    if (($document['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($document['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !isset($document['tmp_name'], $document['size'], $document['name'])
        || !is_uploaded_file($document['tmp_name'])
        || (int) $document['size'] < 1 || (int) $document['size'] > 10 * 1024 * 1024) {
        respond(['error' => 'Cada documento debe pesar como máximo 10 MB.'], 422);
    }
    $allowed = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($document['tmp_name']);
    if (!isset($allowed[$mime])) {
        respond(['error' => 'Los documentos deben ser PDF, JPG, PNG o WebP.'], 422);
    }
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'staff' . DIRECTORY_SEPARATOR . 'documents';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('No se pudo preparar la carpeta de documentos.');
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($document['tmp_name'], $directory . DIRECTORY_SEPARATOR . $fileName)) {
        throw new RuntimeException('No se pudo guardar un documento del personal.');
    }
    return [
        'title' => substr(trim((string) $document['name']), 0, 120),
        'file_path' => 'uploads/staff/documents/' . $fileName,
        'mime_type' => $mime,
        'file_size' => (int) $document['size'],
    ];
}

function menu_categories(): array
{
    return ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té', 'Mercancía', 'Alimentos', 'Postres'];
}

function customization_questions(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT q.id AS question_id, q.prompt,
                o.id AS option_id, o.label, o.extra_price
         FROM customization_questions q
         LEFT JOIN customization_options o ON o.question_id = q.id
         ORDER BY q.id, o.sort_order, o.id'
    )->fetchAll();
    $questions = [];
    foreach ($rows as $row) {
        $id = (int) $row['question_id'];
        if (!isset($questions[$id])) {
            $questions[$id] = [
                'id' => $id,
                'product_ids' => [],
                'product_names' => [],
                'prompt' => $row['prompt'],
                'options' => [],
            ];
        }
        if ($row['option_id'] !== null) {
            $questions[$id]['options'][] = [
                'id' => (int) $row['option_id'],
                'label' => $row['label'],
                'extra_price' => $row['extra_price'],
            ];
        }
    }

    $productRows = $pdo->query(
        'SELECT qp.question_id, p.id AS product_id, p.name AS product_name
         FROM customization_question_products qp
         JOIN products p ON p.id = qp.product_id
         ORDER BY p.name, qp.question_id'
    )->fetchAll();
    foreach ($productRows as $row) {
        $questionId = (int) $row['question_id'];
        if (isset($questions[$questionId])) {
            $questions[$questionId]['product_ids'][] = (int) $row['product_id'];
            $questions[$questionId]['product_names'][] = $row['product_name'];
        }
    }

    return array_values($questions);
}

function operation_orders(PDO $pdo, array $user): array
{
    $role = (string) $user['role'];
    if (!in_array($role, ['admin', 'encargado', 'cajero', 'barista', 'cocinero', 'vendedor'], true)) {
        return [];
    }

    $parameters = [];
    $stationFilter = '';
    $paymentFilter = $role === 'cajero'
        ? "(o.payment_status = 'paid' OR (o.payment_method = 'cash' AND o.payment_status = 'pending'))"
        : "o.payment_status = 'paid'";
    if (in_array($role, ['barista', 'cocinero', 'vendedor'], true)) {
        $stationFilter = ' AND oi.station = ?';
        $parameters[] = $role;
    }
    $query = $pdo->prepare(
        'SELECT o.id AS order_id, o.status AS order_status, o.payment_status, o.payment_method,
                o.total, o.service_type,
                o.customer_phone, o.created_at, o.delivered_at, o.customer_received_at,
                u.id AS customer_id, u.name AS customer_name,
                cashier.name AS cashier_name, o.cashier_id,
                oi.id AS item_id, oi.product_name, oi.quantity, oi.unit_price,
                oi.station, oi.station_status, oi.station_started_at, oi.station_ready_at,
                station_user.name AS station_employee_name,
                oi.cashier_confirmed_at, oi.cashier_id AS item_cashier_id,
                item_cashier.name AS item_cashier_name,
                TIMESTAMPDIFF(SECOND, oi.station_started_at, COALESCE(oi.station_ready_at, NOW())) AS elapsed_seconds
         FROM orders o
         JOIN users u ON u.id = o.user_id
         JOIN order_items oi ON oi.order_id = o.id
         LEFT JOIN users cashier ON cashier.id = o.cashier_id
         LEFT JOIN users station_user ON station_user.id = oi.station_employee_id
         LEFT JOIN users item_cashier ON item_cashier.id = oi.cashier_id
         WHERE ' . $paymentFilter . ' AND o.status <> ?' . $stationFilter . '
         ORDER BY o.created_at, o.id, oi.id
         LIMIT 1000'
    );
    $query->execute(array_merge(['recibido'], $parameters));
    $orders = [];
    $showTiming = in_array($role, ['admin', 'encargado'], true);
    $showCustomerPhone = in_array($role, ['admin', 'encargado', 'cajero'], true);
    $customizationQuery = $pdo->prepare(
        'SELECT question_text, option_text FROM order_item_customizations
         WHERE order_item_id = ? ORDER BY id'
    );
    foreach ($query->fetchAll() as $row) {
        $orderId = (int) $row['order_id'];
        if (!isset($orders[$orderId])) {
            $deliveredAt = $row['delivered_at'];
            $orders[$orderId] = [
                'id' => $orderId,
                'status' => $row['order_status'],
                'payment_status' => $row['payment_status'],
                'payment_method' => $row['payment_method'],
                'total' => (float) $row['total'],
                'service_type' => $row['service_type'],
                'customer_name' => $row['customer_name'],
                'created_at' => $row['created_at'],
                'delivered_at' => $deliveredAt,
                'customer_received_at' => $row['customer_received_at'],
                'cashier_name' => $row['cashier_name'],
                'cashier_id' => $row['cashier_id'] === null ? null : (int) $row['cashier_id'],
                'receipt_overdue' => $deliveredAt !== null && $row['customer_received_at'] === null
                    && strtotime($deliveredAt) < time() - 600,
                'items' => [],
            ];
            if ($showCustomerPhone) {
                $orders[$orderId]['customer_phone'] = $row['customer_phone'];
            }
        }
        $item = [
            'id' => (int) $row['item_id'],
            'product_name' => $row['product_name'],
            'quantity' => (int) $row['quantity'],
            'unit_price' => (float) $row['unit_price'],
            'station' => $row['station'],
            'station_status' => $row['station_status'],
        ];
        $customizationQuery->execute([(int) $row['item_id']]);
        $item['customizations'] = $customizationQuery->fetchAll();
        if ($showTiming) {
            $item['station_started_at'] = $row['station_started_at'];
            $item['station_ready_at'] = $row['station_ready_at'];
            $item['station_employee_name'] = $row['station_employee_name'];
            $item['elapsed_seconds'] = (int) $row['elapsed_seconds'];
            $item['cashier_confirmed_at'] = $row['cashier_confirmed_at'];
            $item['item_cashier_name'] = $row['item_cashier_name'];
        }
        $orders[$orderId]['items'][] = $item;
    }
    foreach ($orders as &$order) {
        $quantity = array_sum(array_column($order['items'], 'quantity'));
        $confirmed = array_sum(array_map(
            static fn (array $item): int => $item['station_status'] === 'confirmado' ? $item['quantity'] : 0,
            $order['items']
        ));
        $order['progress'] = $quantity > 0 ? (int) round($confirmed / $quantity * 100) : 0;
        $order['all_items_ready'] = count(array_filter(
            $order['items'],
            static fn (array $item): bool => $item['station_status'] === 'listo'
        )) === count($order['items']);
        $order['all_items_confirmed'] = $order['progress'] === 100;
    }
    unset($order);

    $result = ['orders' => array_values($orders)];
    if ($role === 'encargado') {
        $result['notifications'] = $pdo->query(
            "SELECT e.order_id,
                    CASE e.action WHEN 'paid' THEN 'compra_realizada' ELSE 'pedido_recibido' END AS type,
                    e.created_at AS event_at, customer.name AS customer_name
             FROM order_station_events e
             JOIN orders o ON o.id = e.order_id
             JOIN users customer ON customer.id = o.user_id
             WHERE e.action IN ('paid','customer_received')
               AND e.created_at >= NOW() - INTERVAL 1 DAY
             ORDER BY e.created_at DESC LIMIT 20"
        )->fetchAll();
    }
    if ($role === 'admin') {
        $result['performance_products'] = $pdo->query(
            "SELECT oi.product_name, ROUND(AVG(e.elapsed_seconds)) AS average_seconds, COUNT(*) AS completions
             FROM order_station_events e
             JOIN order_items oi ON oi.id = e.order_item_id
             WHERE e.action = 'ready' AND e.elapsed_seconds IS NOT NULL
             GROUP BY oi.product_name ORDER BY oi.product_name"
        )->fetchAll();
        $result['performance_employees'] = $pdo->query(
            "SELECT u.name, u.role, ROUND(AVG(e.elapsed_seconds)) AS average_seconds, COUNT(*) AS completions
             FROM order_station_events e
             JOIN users u ON u.id = e.actor_id
             WHERE e.action = 'ready' AND e.elapsed_seconds IS NOT NULL
             GROUP BY u.id, u.name, u.role ORDER BY u.name"
        )->fetchAll();
        $result['history'] = $pdo->query(
            "SELECT o.id, o.status, o.payment_status, o.payment_method, o.total, o.created_at, o.delivered_at,
                    o.customer_received_at, customer.name AS customer_name, cashier.name AS cashier_name
             FROM orders o JOIN users customer ON customer.id = o.user_id
             LEFT JOIN users cashier ON cashier.id = o.cashier_id
             ORDER BY o.created_at DESC, o.id DESC LIMIT 200"
        )->fetchAll();
        $result['event_history'] = $pdo->query(
            'SELECT e.order_id, e.action, e.elapsed_seconds, e.created_at,
                    oi.product_name, actor.name AS actor_name, actor.role AS actor_role
             FROM order_station_events e
             LEFT JOIN order_items oi ON oi.id = e.order_item_id
             JOIN users actor ON actor.id = e.actor_id
             ORDER BY e.created_at DESC, e.id DESC LIMIT 500'
        )->fetchAll();
    }
    return $result;
}

try {
    $pdo = database();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!isset($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        $user = current_user();
        $products = $pdo->query(
            'SELECT id, name, product_key, description, ingredients, price, small_price, medium_price, large_price, image_path, emoji, tag, category
             FROM products
             WHERE is_available = 1 AND (stock_quantity IS NULL OR stock_quantity > 0)
             ORDER BY id'
        )->fetchAll();
        $inventory = $user !== null && $user['role'] === 'admin'
            ? $pdo->query(
                'SELECT id, name, product_key, description, ingredients, price, small_price, medium_price, large_price, image_path, emoji, tag, category, is_available, stock_quantity
                 FROM products ORDER BY name'
            )->fetchAll()
            : [];
        $adminDashboard = null;
        if ($user !== null && $user['role'] === 'admin') {
            $pendingOrders = (int) $pdo->query(
                "SELECT COUNT(*) FROM orders WHERE payment_status = 'paid' AND status NOT IN ('entregado','recibido')"
            )->fetchColumn();
            $today = $pdo->query(
                "SELECT COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS sales
                 FROM orders
                 WHERE payment_status = 'paid'
                   AND created_at >= CURRENT_DATE AND created_at < CURRENT_DATE + INTERVAL 1 DAY"
            )->fetch();
            $activeProducts = (int) $pdo->query(
                'SELECT COUNT(*) FROM products
                 WHERE is_available = 1 AND (stock_quantity IS NULL OR stock_quantity > 0)'
            )->fetchColumn();
            $lowStockCount = (int) $pdo->query(
                'SELECT COUNT(*) FROM products
                 WHERE stock_quantity IS NOT NULL AND stock_quantity <= ' . LOW_STOCK_THRESHOLD
            )->fetchColumn();
            $salesByDay = $pdo->query(
                "SELECT DATE_FORMAT(created_at, '%Y-%m-%d') AS day, SUM(total) AS sales, COUNT(*) AS orders
                 FROM orders
                 WHERE payment_status = 'paid'
                   AND created_at >= CURRENT_DATE - INTERVAL 6 DAY
                   AND created_at < CURRENT_DATE + INTERVAL 1 DAY
                 GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
                 ORDER BY DATE_FORMAT(created_at, '%Y-%m-%d')"
            )->fetchAll();
            $bestSellers = $pdo->query(
                "SELECT oi.product_name, SUM(oi.quantity) AS quantity
                 FROM order_items oi
                 JOIN orders o ON o.id = oi.order_id
                 WHERE o.payment_status = 'paid'
                   AND o.created_at >= CURRENT_DATE - INTERVAL 6 DAY
                   AND o.created_at < CURRENT_DATE + INTERVAL 1 DAY
                 GROUP BY oi.product_name
                 ORDER BY quantity DESC, oi.product_name
                 LIMIT 5"
            )->fetchAll();
            $lowStock = $pdo->query(
                'SELECT id, name, stock_quantity
                 FROM products
                 WHERE stock_quantity IS NOT NULL AND stock_quantity <= ' . LOW_STOCK_THRESHOLD . '
                 ORDER BY stock_quantity, name
                 LIMIT 10'
            )->fetchAll();
            $adminDashboard = [
                'pending_orders' => $pendingOrders,
                'sales_today' => (float) $today['sales'],
                'orders_today' => (int) $today['order_count'],
                'active_products' => $activeProducts,
                'low_stock_threshold' => LOW_STOCK_THRESHOLD,
                'low_stock_count' => $lowStockCount,
                'sales_by_day' => array_map(
                    static fn (array $row): array => [
                        'day' => $row['day'],
                        'sales' => (float) $row['sales'],
                        'orders' => (int) $row['orders'],
                    ],
                    $salesByDay
                ),
                'best_sellers' => array_map(
                    static fn (array $row): array => [
                        'product_name' => $row['product_name'],
                        'quantity' => (int) $row['quantity'],
                    ],
                    $bestSellers
                ),
                'low_stock' => array_map(
                    static fn (array $row): array => [
                        'id' => (int) $row['id'],
                        'name' => $row['name'],
                        'stock_quantity' => (int) $row['stock_quantity'],
                    ],
                    $lowStock
                ),
            ];
        }
        $bannerQuery = $pdo->prepare(
            'SELECT id, eyebrow, title, description, button_text, button_url, image_path, is_active
             FROM banners
             WHERE is_active = 1' . ($user !== null && $user['role'] === 'admin' ? ' OR ? = 1' : '') . '
             ORDER BY updated_at DESC, id DESC'
        );
        $bannerQuery->execute($user !== null && $user['role'] === 'admin' ? [1] : []);
        $staff = [];
        if ($user !== null && $user['role'] === 'admin') {
            $staffRows = $pdo->query(
                "SELECT u.id AS user_id, u.name, u.email, sp.id AS profile_id,
                        sp.position, sp.secondary_roles, sp.date_joined, sp.start_time, sp.end_time,
                        sp.work_schedule, sp.phone, sp.address, sp.birth_date, sp.emergency_contact,
                        sp.emergency_phone, sp.medical_coverage, sp.photo_path, sp.employment_status,
                        sp.notes
                 FROM users u
                 LEFT JOIN staff_profiles sp ON sp.user_id = u.id
                 WHERE u.role IN ('cajero','barista','cocinero','vendedor','encargado')
                 ORDER BY u.role DESC, u.name"
            )->fetchAll();
            foreach ($staffRows as $staffRow) {
                $staff[] = [
                    'id' => (int) $staffRow['profile_id'],
                    'user_id' => (int) $staffRow['user_id'],
                    'name' => $staffRow['name'],
                    'email' => $staffRow['email'],
                    'position' => $staffRow['position'] ?: 'Barista',
                    'secondary_roles' => $staffRow['secondary_roles'] ?: '',
                    'date_joined' => $staffRow['date_joined'],
                    'start_time' => $staffRow['start_time'],
                    'end_time' => $staffRow['end_time'],
                    'work_schedule' => $staffRow['work_schedule'] ?: '',
                    'phone' => $staffRow['phone'] ?: '',
                    'address' => $staffRow['address'] ?: '',
                    'birth_date' => $staffRow['birth_date'],
                    'emergency_contact' => $staffRow['emergency_contact'] ?: '',
                    'emergency_phone' => $staffRow['emergency_phone'] ?: '',
                    'medical_coverage' => (int) ($staffRow['medical_coverage'] ?? 0),
                    'photo_path' => $staffRow['photo_path'],
                    'employment_status' => $staffRow['employment_status'] ?: 'active',
                    'notes' => $staffRow['notes'] ?: '',
                ];
            }
        } elseif ($user !== null && $user['role'] === 'encargado') {
            $staffRows = $pdo->query(
                "SELECT u.name, u.role, sp.position, sp.employment_status
                 FROM users u JOIN staff_profiles sp ON sp.user_id = u.id
                 WHERE u.role IN ('cajero','barista','cocinero','vendedor','encargado')
                 ORDER BY u.role, u.name"
            )->fetchAll();
            $staff = array_map(
                static fn (array $row): array => [
                    'name' => $row['name'],
                    'role' => $row['role'],
                    'position' => $row['position'],
                    'employment_status' => $row['employment_status'],
                ],
                $staffRows
            );
        }
        $salesHistory = [];
        if ($user !== null && $user['role'] === 'admin') {
            $orderRows = $pdo->query(
                'SELECT o.id, o.total, o.status, o.created_at, u.name AS customer_name, u.email AS customer_email
                 FROM orders o
                 JOIN users u ON u.id = o.user_id
                 ORDER BY o.created_at DESC, o.id DESC
                 LIMIT 200'
            )->fetchAll();
            if ($orderRows) {
                $itemQuery = $pdo->prepare(
                    'SELECT oi.id, oi.product_name, oi.quantity, oi.unit_price
                     FROM order_items oi
                     WHERE oi.order_id = ?
                     ORDER BY oi.id'
                );
                $customizationQuery = $pdo->prepare(
                    'SELECT question_text, option_text, extra_price
                     FROM order_item_customizations
                     WHERE order_item_id = ?
                     ORDER BY id'
                );
                foreach ($orderRows as $order) {
                    $itemQuery->execute([(int) $order['id']]);
                    $items = $itemQuery->fetchAll();
                    foreach ($items as &$item) {
                        $customizationQuery->execute([(int) $item['id']]);
                        $item['customizations'] = $customizationQuery->fetchAll();
                    }
                    unset($item);
                    $salesHistory[] = [
                        'id' => (int) $order['id'],
                        'total' => (float) $order['total'],
                        'status' => $order['status'],
                        'created_at' => $order['created_at'],
                        'customer_name' => $order['customer_name'],
                        'customer_email' => $order['customer_email'],
                        'items' => $items,
                    ];
                }
            }
        }
        $operations = $user === null ? ['orders' => []] : operation_orders($pdo, $user);
        $internalReports = [];
        if ($user !== null && $user['role'] === 'admin') {
            $internalReports = $pdo->query(
                'SELECT r.id, r.report_type, r.subject, r.message, r.created_at, u.name AS reporter_name
                 FROM internal_reports r JOIN users u ON u.id = r.reporter_id
                 ORDER BY r.created_at DESC, r.id DESC LIMIT 200'
            )->fetchAll();
        }
        respond([
            'csrf' => $_SESSION['csrf'],
            'user' => $user,
            'products' => $products,
            'inventory' => $inventory,
            'admin_dashboard' => $adminDashboard,
            'sales_history' => $salesHistory,
            'staff' => $staff,
            'customization_questions' => customization_questions($pdo),
            'banners' => $bannerQuery->fetchAll(),
            'orders' => $user === null ? [] : order_history($pdo, (int) $user['id']),
            'operations' => $operations,
            'internal_reports' => $internalReports,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        respond(['error' => 'Método no permitido.'], 405);
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $data = str_contains($contentType, 'multipart/form-data') ? $_POST : request_data();
    require_csrf();
    $action = $data['action'] ?? '';

    if ($action === 'save_banner') {
        require_role(['admin']);
        $bannerId = array_key_exists('id', $data) && $data['id'] !== ''
            ? filter_var($data['id'], FILTER_VALIDATE_INT)
            : null;
        $eyebrow = trim((string) ($data['eyebrow'] ?? ''));
        $title = trim((string) ($data['title'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $buttonText = trim((string) ($data['button_text'] ?? ''));
        $buttonUrl = trim((string) ($data['button_url'] ?? ''));
        $validLocalUrl = preg_match(
            '/^(?:[A-Za-z0-9_-]+\.php(?:#[A-Za-z0-9_-]+)?|#[A-Za-z0-9_-]+|\/[A-Za-z0-9._\/-]+)$/D',
            $buttonUrl
        ) === 1 && !str_contains($buttonUrl, '..');
        $validExternalUrl = filter_var($buttonUrl, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($buttonUrl, PHP_URL_SCHEME)), ['http', 'https'], true);
        if (($bannerId !== null && ($bannerId === false || $bannerId < 1))
            || $eyebrow === '' || strlen($eyebrow) > 50
            || $title === '' || strlen($title) > 100
            || $description === '' || strlen($description) > 240
            || $buttonText === '' || strlen($buttonText) > 40
            || strlen($buttonUrl) > 500 || (!$validLocalUrl && !$validExternalUrl)) {
            respond(['error' => 'Revisa los textos y el enlace del anuncio.'], 422);
        }

        $existingBanner = null;
        if ($bannerId !== null) {
            $lookup = $pdo->prepare('SELECT image_path FROM banners WHERE id = ?');
            $lookup->execute([$bannerId]);
            $existingBanner = $lookup->fetch();
            if (!$existingBanner) {
                respond(['error' => 'No se encontró el anuncio que quieres editar.'], 404);
            }
        }
        $photo = $_FILES['photo'] ?? null;
        $newImagePath = store_banner_image(is_array($photo) ? $photo : null);
        try {
            if ($bannerId === null) {
                if ($newImagePath === null) {
                    respond(['error' => 'Agrega una imagen para publicar el anuncio.'], 422);
                }
                $save = $pdo->prepare(
                    'INSERT INTO banners (eyebrow, title, description, button_text, button_url, image_path)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $save->execute([$eyebrow, $title, $description, $buttonText, $buttonUrl, $newImagePath]);
                $bannerId = (int) $pdo->lastInsertId();
            } else {
                $save = $pdo->prepare(
                    'UPDATE banners
                     SET eyebrow = ?, title = ?, description = ?, button_text = ?, button_url = ?,
                         image_path = COALESCE(?, image_path)
                     WHERE id = ?'
                );
                $save->execute([
                    $eyebrow, $title, $description, $buttonText, $buttonUrl, $newImagePath, $bannerId,
                ]);
                if ($newImagePath !== null && !remove_banner_image($existingBanner['image_path'])) {
                    error_log('Cafecito could not remove old banner image: ' . $existingBanner['image_path']);
                }
            }
        } catch (Throwable $error) {
            remove_banner_image($newImagePath);
            throw $error;
        }

        respond(['ok' => true, 'id' => $bannerId]);
    }

    if ($action === 'toggle_banner') {
        require_role(['admin']);
        $bannerId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $isActive = filter_var($data['is_active'] ?? null, FILTER_VALIDATE_INT);
        if ($bannerId === false || $bannerId < 1 || !in_array($isActive, [0, 1], true)) {
            respond(['error' => 'Anuncio o estado no válido.'], 422);
        }
        $update = $pdo->prepare('UPDATE banners SET is_active = ? WHERE id = ?');
        $update->execute([$isActive, $bannerId]);
        if ($update->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT id FROM banners WHERE id = ?');
            $exists->execute([$bannerId]);
            if (!$exists->fetch()) {
                respond(['error' => 'No se encontró el anuncio.'], 404);
            }
        }
        respond(['ok' => true]);
    }

    if ($action === 'remove_banner') {
        require_role(['admin']);
        $bannerId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if ($bannerId === false || $bannerId < 1) {
            respond(['error' => 'Anuncio no válido.'], 422);
        }

        $lookup = $pdo->prepare('SELECT image_path FROM banners WHERE id = ? LIMIT 1');
        $lookup->execute([$bannerId]);
        $banner = $lookup->fetch();
        if (!$banner) {
            respond(['error' => 'No se encontró el anuncio.'], 404);
        }

        $remove = $pdo->prepare('DELETE FROM banners WHERE id = ?');
        $remove->execute([$bannerId]);
        if ($remove->rowCount() !== 1) {
            respond(['error' => 'No se pudo eliminar el anuncio.'], 500);
        }
        remove_banner_image($banner['image_path']);
        respond(['ok' => true]);
    }

    if ($action === 'add_staff') {
        require_role(['admin']);
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = $data['password'] ?? '';
        $position = trim((string) ($data['position'] ?? ''));
        $secondaryRoles = trim((string) ($data['secondary_roles'] ?? ''));
        $dateJoined = trim((string) ($data['date_joined'] ?? ''));
        $startTime = trim((string) ($data['start_time'] ?? ''));
        $endTime = trim((string) ($data['end_time'] ?? ''));
        $workSchedule = trim((string) ($data['work_schedule'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $birthDate = trim((string) ($data['birth_date'] ?? ''));
        $emergencyContact = trim((string) ($data['emergency_contact'] ?? ''));
        $emergencyPhone = trim((string) ($data['emergency_phone'] ?? ''));
        $medicalCoverage = ($data['medical_coverage'] ?? '') === '1' ? 1 : 0;
        $employmentStatus = in_array($data['employment_status'] ?? '', ['active', 'leave', 'inactive'], true)
            ? $data['employment_status'] : 'active';
        $notes = trim((string) ($data['notes'] ?? ''));
        $roleByPosition = [
            'Cajero' => 'cajero',
            'Barista' => 'barista',
            'Cocinero' => 'cocinero',
            'Vendedor' => 'vendedor',
            'Encargado' => 'encargado',
        ];
        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190 || !is_string($password) || strlen($password) < 10 || strlen($password) > 72
            || !isset($roleByPosition[$position])) {
            respond(['error' => 'Revisa el nombre, correo, contraseña y puesto del personal.'], 422);
        }

        $photoPath = store_staff_photo($_FILES['photo'] ?? null);
        $pdo->beginTransaction();
        try {
            $insertUser = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $insertUser->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $roleByPosition[$position]]);
            $userId = (int) $pdo->lastInsertId();
            $insertProfile = $pdo->prepare(
                'INSERT INTO staff_profiles
                 (user_id, position, secondary_roles, date_joined, start_time, end_time, work_schedule,
                  phone, address, birth_date, emergency_contact, emergency_phone, medical_coverage,
                  photo_path, employment_status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertProfile->execute([
                $userId, $position, $secondaryRoles,
                $dateJoined !== '' ? $dateJoined : null,
                $startTime !== '' ? $startTime : null,
                $endTime !== '' ? $endTime : null,
                $workSchedule, $phone, $address,
                $birthDate !== '' ? $birthDate : null,
                $emergencyContact, $emergencyPhone, $medicalCoverage,
                $photoPath, $employmentStatus, $notes,
            ]);
            $profileId = (int) $pdo->lastInsertId();

            if (isset($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
                $count = count($_FILES['documents']['name']);
                for ($index = 0; $index < $count; $index++) {
                    $document = [
                        'name' => $_FILES['documents']['name'][$index],
                        'type' => $_FILES['documents']['type'][$index],
                        'tmp_name' => $_FILES['documents']['tmp_name'][$index],
                        'error' => $_FILES['documents']['error'][$index],
                        'size' => $_FILES['documents']['size'][$index],
                    ];
                    $stored = store_staff_document($document);
                    if ($stored !== null) {
                        $insertDocument = $pdo->prepare(
                            'INSERT INTO staff_documents (staff_profile_id, title, file_path, mime_type, file_size)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $insertDocument->execute([
                            $profileId, $stored['title'], $stored['file_path'],
                            $stored['mime_type'], $stored['file_size'],
                        ]);
                    }
                }
            }
            $pdo->commit();
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            remove_staff_file($photoPath);
            if ($error->getCode() === '23000') {
                respond(['error' => 'Ya existe una cuenta con ese correo.'], 409);
            }
            throw $error;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            remove_staff_file($photoPath);
            throw $error;
        }
        respond(['ok' => true]);
    }

    if ($action === 'update_staff') {
        $admin = require_role(['admin']);
        $profileId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $adminPassword = $data['admin_password'] ?? '';
        if ($profileId === false || $profileId < 1 || !is_string($adminPassword)) {
            respond(['error' => 'Datos de autorización no válidos.'], 422);
        }
        $adminLookup = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND role = ? LIMIT 1');
        $adminLookup->execute([(int) $admin['id'], 'admin']);
        $adminRecord = $adminLookup->fetch();
        if (!$adminRecord || !password_verify($adminPassword, $adminRecord['password_hash'])) {
            respond(['error' => 'Contraseña de administrador incorrecta.'], 401);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $newPassword = $data['password'] ?? '';
        $position = trim((string) ($data['position'] ?? ''));
        $secondaryRoles = trim((string) ($data['secondary_roles'] ?? ''));
        $employmentStatus = in_array($data['employment_status'] ?? '', ['active', 'leave', 'inactive'], true)
            ? $data['employment_status'] : 'active';
        $dateJoined = trim((string) ($data['date_joined'] ?? ''));
        $startTime = trim((string) ($data['start_time'] ?? ''));
        $endTime = trim((string) ($data['end_time'] ?? ''));
        $workSchedule = trim((string) ($data['work_schedule'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $birthDate = trim((string) ($data['birth_date'] ?? ''));
        $emergencyContact = trim((string) ($data['emergency_contact'] ?? ''));
        $emergencyPhone = trim((string) ($data['emergency_phone'] ?? ''));
        $medicalCoverage = ($data['medical_coverage'] ?? '') === '1' ? 1 : 0;
        $notes = trim((string) ($data['notes'] ?? ''));
        $roleByPosition = [
            'Cajero' => 'cajero',
            'Barista' => 'barista',
            'Cocinero' => 'cocinero',
            'Vendedor' => 'vendedor',
            'Encargado' => 'encargado',
        ];
        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190 || !isset($roleByPosition[$position])
            || ($newPassword !== '' && (!is_string($newPassword) || strlen($newPassword) < 10 || strlen($newPassword) > 72))) {
            respond(['error' => 'Revisa los datos, el puesto y la nueva contraseña del personal.'], 422);
        }

        $lookup = $pdo->prepare(
            'SELECT sp.user_id, sp.photo_path
             FROM staff_profiles sp WHERE sp.id = ? LIMIT 1'
        );
        $lookup->execute([$profileId]);
        $existing = $lookup->fetch();
        if (!$existing) respond(['error' => 'No se encontró el perfil del personal.'], 404);

        $photoPath = store_staff_photo($_FILES['photo'] ?? null);
        try {
            $pdo->beginTransaction();
            if ($newPassword !== '') {
                $userUpdate = $pdo->prepare('UPDATE users SET name = ?, email = ?, password_hash = ?, role = ? WHERE id = ?');
                $userUpdate->execute([$name, $email, password_hash($newPassword, PASSWORD_DEFAULT), $roleByPosition[$position], (int) $existing['user_id']]);
            } else {
                $userUpdate = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                $userUpdate->execute([$name, $email, $roleByPosition[$position], (int) $existing['user_id']]);
            }
            $profileUpdate = $pdo->prepare(
                'UPDATE staff_profiles
                 SET position = ?, secondary_roles = ?, date_joined = ?, start_time = ?, end_time = ?,
                     work_schedule = ?, phone = ?, address = ?, birth_date = ?, emergency_contact = ?,
                     emergency_phone = ?, medical_coverage = ?, photo_path = COALESCE(?, photo_path),
                     employment_status = ?, notes = ?
                 WHERE id = ?'
            );
            $profileUpdate->execute([
                $position, $secondaryRoles, $dateJoined !== '' ? $dateJoined : null,
                $startTime !== '' ? $startTime : null, $endTime !== '' ? $endTime : null,
                $workSchedule, $phone, $address, $birthDate !== '' ? $birthDate : null,
                $emergencyContact, $emergencyPhone, $medicalCoverage, $photoPath,
                $employmentStatus, $notes, $profileId,
            ]);
            if (isset($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
                $count = count($_FILES['documents']['name']);
                for ($index = 0; $index < $count; $index++) {
                    $document = [
                        'name' => $_FILES['documents']['name'][$index],
                        'type' => $_FILES['documents']['type'][$index],
                        'tmp_name' => $_FILES['documents']['tmp_name'][$index],
                        'error' => $_FILES['documents']['error'][$index],
                        'size' => $_FILES['documents']['size'][$index],
                    ];
                    $stored = store_staff_document($document);
                    if ($stored !== null) {
                        $insertDocument = $pdo->prepare(
                            'INSERT INTO staff_documents (staff_profile_id, title, file_path, mime_type, file_size)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $insertDocument->execute([
                            $profileId, $stored['title'], $stored['file_path'],
                            $stored['mime_type'], $stored['file_size'],
                        ]);
                    }
                }
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            remove_staff_file($photoPath);
            throw $error;
        }
        if ($photoPath !== null) remove_staff_file($existing['photo_path']);
        respond(['ok' => true]);
    }

    if ($action === 'remove_staff') {
        $admin = require_role(['admin']);
        $profileId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $adminPassword = $data['admin_password'] ?? '';
        if ($profileId === false || $profileId < 1 || !is_string($adminPassword)) {
            respond(['error' => 'Datos de autorización no válidos.'], 422);
        }
        $adminLookup = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND role = ? LIMIT 1');
        $adminLookup->execute([(int) $admin['id'], 'admin']);
        $adminRecord = $adminLookup->fetch();
        if (!$adminRecord || !password_verify($adminPassword, $adminRecord['password_hash'])) {
            respond(['error' => 'Contraseña de administrador incorrecta.'], 401);
        }
        $lookup = $pdo->prepare('SELECT user_id, photo_path FROM staff_profiles WHERE id = ? LIMIT 1');
        $lookup->execute([$profileId]);
        $existing = $lookup->fetch();
        if (!$existing) respond(['error' => 'No se encontró el perfil del personal.'], 404);

        $documentRows = $pdo->prepare('SELECT file_path FROM staff_documents WHERE staff_profile_id = ?');
        $documentRows->execute([$profileId]);
        $documents = $documentRows->fetchAll();
        $pdo->beginTransaction();
        try {
            $removeUser = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $removeUser->execute([(int) $existing['user_id']]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        remove_staff_file($existing['photo_path']);
        foreach ($documents as $document) remove_staff_file($document['file_path']);
        respond(['ok' => true]);
    }

    if ($action === 'verify_staff_profile') {
        $admin = require_role(['admin']);
        $profileId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $password = $data['password'] ?? '';
        if ($profileId === false || $profileId < 1 || !is_string($password)) {
            respond(['error' => 'Datos de autorización no válidos.'], 422);
        }
        $lookupAdmin = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND role = ? LIMIT 1');
        $lookupAdmin->execute([(int) $admin['id'], 'admin']);
        $adminRecord = $lookupAdmin->fetch();
        if (!$adminRecord || !password_verify($password, $adminRecord['password_hash'])) {
            respond(['error' => 'Contraseña de administrador incorrecta.'], 401);
        }
        $lookup = $pdo->prepare(
            'SELECT u.id AS user_id, u.name, u.email, sp.*
             FROM staff_profiles sp
             JOIN users u ON u.id = sp.user_id
             WHERE sp.id = ? LIMIT 1'
        );
        $lookup->execute([$profileId]);
        $profile = $lookup->fetch();
        if (!$profile) {
            respond(['error' => 'No se encontró el perfil del personal.'], 404);
        }
        $documentsQuery = $pdo->prepare(
            'SELECT id, title, file_path, mime_type, file_size, uploaded_at
             FROM staff_documents WHERE staff_profile_id = ? ORDER BY uploaded_at DESC, id DESC'
        );
        $documentsQuery->execute([$profileId]);
        respond([
            'ok' => true,
            'profile' => [
                'id' => (int) $profile['id'],
                'user_id' => (int) $profile['user_id'],
                'name' => $profile['name'],
                'email' => $profile['email'],
                'position' => $profile['position'],
                'secondary_roles' => $profile['secondary_roles'],
                'date_joined' => $profile['date_joined'],
                'start_time' => $profile['start_time'],
                'end_time' => $profile['end_time'],
                'work_schedule' => $profile['work_schedule'],
                'phone' => $profile['phone'],
                'address' => $profile['address'],
                'birth_date' => $profile['birth_date'],
                'emergency_contact' => $profile['emergency_contact'],
                'emergency_phone' => $profile['emergency_phone'],
                'medical_coverage' => (int) $profile['medical_coverage'],
                'photo_path' => $profile['photo_path'],
                'employment_status' => $profile['employment_status'],
                'notes' => $profile['notes'],
                'documents' => $documentsQuery->fetchAll(),
            ],
        ]);
    }

    if ($action === 'register') {
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = $data['password'] ?? '';
        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190 || !is_string($password) || strlen($password) < 10 || strlen($password) > 72) {
            respond(['error' => 'Revisa tu nombre, correo y contraseña (mínimo 10 caracteres).'], 422);
        }

        $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        try {
            $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'cliente']);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                respond(['error' => 'Ya existe una cuenta con ese correo.'], 409);
            }
            throw $error;
        }

        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $_SESSION['user'] = [
            'id' => (int) $pdo->lastInsertId(),
            'name' => $name,
            'email' => $email,
            'role' => 'cliente',
        ];
        respond(['ok' => true]);
    }

    if ($action === 'login') {
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = $data['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190
            || !is_string($password) || strlen($password) > 72) {
            respond(['error' => 'Correo o contraseña incorrectos.'], 401);
        }

        $query = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $query->execute([$email]);
        $user = $query->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(['error' => 'Correo o contraseña incorrectos.'], 401);
        }
        if ($user['role'] !== 'admin' && $user['role'] !== 'cliente') {
            $staffAccess = $pdo->prepare(
                'SELECT sp.position
                 FROM staff_profiles sp
                 JOIN users u ON u.id = sp.user_id
                 WHERE sp.user_id = ? AND sp.employment_status = ? LIMIT 1'
            );
            $staffAccess->execute([(int) $user['id'], 'active']);
            $position = $staffAccess->fetchColumn();
            $roleByPosition = [
                'Cajero' => 'cajero',
                'Barista' => 'barista',
                'Cocinero' => 'cocinero',
                'Vendedor' => 'vendedor',
                'Encargado' => 'encargado',
            ];
            if (!is_string($position) || ($roleByPosition[$position] ?? null) !== $user['role']) {
                respond(['error' => 'Esta cuenta no tiene acceso nivel personal activo.'], 403);
            }
            $user['position'] = $position;
        }

        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        respond(['ok' => true]);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
        respond(['ok' => true]);
    }

    if ($action === 'add_product') {
        require_role(['admin']);
        $name = trim((string) ($data['name'] ?? ''));
        $productKey = strtoupper(trim((string) ($data['product_key'] ?? '')));
        $description = trim((string) ($data['description'] ?? ''));
        $ingredients = trim((string) ($data['ingredients'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $stockQuantity = filter_var($data['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
        $isDrink = is_drink_category($category);
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $sizePrices = [];
        foreach (['small_price', 'medium_price', 'large_price'] as $field) {
            $sizePrices[$field] = filter_var($data[$field] ?? null, FILTER_VALIDATE_FLOAT);
        }
        if ($name === '' || strlen($name) > 100 || !preg_match('/^[A-Z0-9._-]{2,64}$/', $productKey)
            || $description === '' || strlen($description) > 180
            || $ingredients === '' || strlen($ingredients) > 1000
            || $stockQuantity === false || $stockQuantity < 0 || $stockQuantity > 999999
            || !in_array($category, ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té', 'Mercancía', 'Alimentos', 'Postres'], true)) {
            respond(['error' => 'Revisa el nombre, clave, descripción, ingredientes, existencias y categoría del producto.'], 422);
        }
        if ($isDrink) {
            foreach ($sizePrices as $sizePrice) {
                if ($sizePrice === false || $sizePrice <= 0 || $sizePrice > 9999.99) {
                    respond(['error' => 'Indica un precio válido para cada tamaño de la bebida.'], 422);
                }
            }
        } elseif ($price === false || $price <= 0 || $price > 9999.99) {
            respond(['error' => 'Indica un precio válido para el producto.'], 422);
        }

        $photo = $_FILES['photo'] ?? null;
        if (!is_array($photo) || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !isset($photo['tmp_name'], $photo['size']) || !is_uploaded_file($photo['tmp_name'])) {
            respond(['error' => 'Selecciona una foto válida para el producto.'], 422);
        }
        if ((int) $photo['size'] < 1 || (int) $photo['size'] > 5 * 1024 * 1024) {
            respond(['error' => 'La foto debe pesar menos de 5 MB.'], 422);
        }

        $imageInfo = @getimagesize($photo['tmp_name']);
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fileInfo->file($photo['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($imageInfo === false || !isset($extensions[$mime]) || $imageInfo['mime'] !== $mime
            || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 6000 || $imageInfo[1] > 6000
            || $imageInfo[0] * $imageInfo[1] > 24000000) {
            respond(['error' => 'La foto debe ser JPG, PNG o WebP y medir como máximo 6000 × 6000 px.'], 422);
        }

        $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            throw new RuntimeException('No se pudo preparar la carpeta de imágenes de productos.');
        }
        if (is_link($uploadDirectory) || !is_writable($uploadDirectory)) {
            throw new RuntimeException('La carpeta de imágenes de productos no es segura o no permite escritura.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $imagePath = 'uploads/products/' . $fileName;
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($photo['tmp_name'], $destination)) {
            throw new RuntimeException('No se pudo guardar la foto del producto.');
        }

        try {
            $insert = $pdo->prepare(
                'INSERT INTO products (name, product_key, description, ingredients, price, small_price, medium_price, large_price, image_path, category, stock_quantity)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $name,
                $productKey,
                $description,
                $ingredients,
                $isDrink ? null : number_format((float) $price, 2, '.', ''),
                $isDrink ? number_format((float) $sizePrices['small_price'], 2, '.', '') : null,
                $isDrink ? number_format((float) $sizePrices['medium_price'], 2, '.', '') : null,
                $isDrink ? number_format((float) $sizePrices['large_price'], 2, '.', '') : null,
                $imagePath,
                $category,
                $stockQuantity,
            ]);
        } catch (PDOException $error) {
            remove_product_image($imagePath);
            if ($error->getCode() === '23000') {
                respond(['error' => 'Esa clave de producto ya está registrada. Elige otra.'], 409);
            }
            throw $error;
        } catch (Throwable $error) {
            remove_product_image($imagePath);
            throw $error;
        }

        respond(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
    }

    if ($action === 'save_customization_question') {
        require_role(['admin']);
        $questionId = array_key_exists('id', $data) ? filter_var($data['id'], FILTER_VALIDATE_INT) : null;
        $productIds = $data['product_ids'] ?? null;
        $prompt = trim((string) ($data['prompt'] ?? ''));
        $options = $data['options'] ?? null;
        if (($questionId !== null && ($questionId === false || $questionId < 1))
            || !is_array($productIds) || count($productIds) < 1 || count($productIds) > 100
            || $prompt === '' || strlen($prompt) > 160
            || !is_array($options) || count($options) < 1 || count($options) > 20) {
            respond(['error' => 'Selecciona uno o varios productos e indica una pregunta con 1 a 20 respuestas.'], 422);
        }

        $normalizedProductIds = [];
        foreach ($productIds as $productId) {
            $productId = filter_var($productId, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || in_array($productId, $normalizedProductIds, true)) {
                respond(['error' => 'La selección de productos no es válida.'], 422);
            }
            $normalizedProductIds[] = $productId;
        }

        $normalizedOptions = [];
        $seenLabels = [];
        foreach ($options as $option) {
            if (!is_array($option)) {
                respond(['error' => 'Una de las respuestas no es válida.'], 422);
            }
            $label = trim((string) ($option['label'] ?? ''));
            $extraPrice = filter_var($option['extra_price'] ?? null, FILTER_VALIDATE_FLOAT);
            $labelKey = strtolower($label);
            if ($label === '' || strlen($label) > 100 || isset($seenLabels[$labelKey])
                || $extraPrice === false || $extraPrice < 0 || $extraPrice > 9999.99) {
                respond(['error' => 'Cada respuesta necesita un nombre único y un costo extra entre $0.00 y $9,999.99.'], 422);
            }
            $seenLabels[$labelKey] = true;
            $normalizedOptions[] = [
                'label' => $label,
                'extra_price' => number_format((float) $extraPrice, 2, '.', ''),
            ];
        }

        $pdo->beginTransaction();
        try {
            $productPlaceholders = implode(',', array_fill(0, count($normalizedProductIds), '?'));
            $productQuery = $pdo->prepare(
                'SELECT id FROM products WHERE id IN (' . $productPlaceholders . ') FOR UPDATE'
            );
            $productQuery->execute($normalizedProductIds);
            if (count($productQuery->fetchAll()) !== count($normalizedProductIds)) {
                $pdo->rollBack();
                respond(['error' => 'Uno o varios productos seleccionados ya no existen.'], 404);
            }
            if ($questionId === null) {
                $saveQuestion = $pdo->prepare('INSERT INTO customization_questions (prompt) VALUES (?)');
                $saveQuestion->execute([$prompt]);
                $questionId = (int) $pdo->lastInsertId();
            } else {
                $exists = $pdo->prepare('SELECT id FROM customization_questions WHERE id = ? FOR UPDATE');
                $exists->execute([$questionId]);
                if (!$exists->fetch()) {
                    $pdo->rollBack();
                    respond(['error' => 'No se encontró la pregunta que quieres editar.'], 404);
                }
                $saveQuestion = $pdo->prepare('UPDATE customization_questions SET prompt = ? WHERE id = ?');
                $saveQuestion->execute([$prompt, $questionId]);
                $deleteOptions = $pdo->prepare('DELETE FROM customization_options WHERE question_id = ?');
                $deleteOptions->execute([$questionId]);
                $deleteProducts = $pdo->prepare(
                    'DELETE FROM customization_question_products WHERE question_id = ?'
                );
                $deleteProducts->execute([$questionId]);
            }

            $saveProduct = $pdo->prepare(
                'INSERT INTO customization_question_products (question_id, product_id) VALUES (?, ?)'
            );
            foreach ($normalizedProductIds as $productId) {
                $saveProduct->execute([$questionId, $productId]);
            }

            $saveOption = $pdo->prepare(
                'INSERT INTO customization_options (question_id, label, extra_price, sort_order) VALUES (?, ?, ?, ?)'
            );
            foreach ($normalizedOptions as $index => $option) {
                $saveOption->execute([$questionId, $option['label'], $option['extra_price'], $index]);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        respond(['ok' => true, 'id' => $questionId]);
    }

    if ($action === 'remove_customization_question') {
        require_role(['admin']);
        $questionId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if ($questionId === false || $questionId < 1) {
            respond(['error' => 'Pregunta no válida.'], 422);
        }
        $remove = $pdo->prepare('DELETE FROM customization_questions WHERE id = ?');
        $remove->execute([$questionId]);
        if ($remove->rowCount() !== 1) {
            respond(['error' => 'La pregunta ya no existe.'], 404);
        }
        respond(['ok' => true]);
    }

    if ($action === 'update_drink_prices') {
        require_role(['admin']);
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $prices = [];
        foreach (['small_price', 'medium_price', 'large_price'] as $field) {
            $prices[$field] = filter_var($data[$field] ?? null, FILTER_VALIDATE_FLOAT);
            if ($prices[$field] === false || $prices[$field] <= 0 || $prices[$field] > 9999.99) {
                respond(['error' => 'Indica un precio válido para cada tamaño de la bebida.'], 422);
            }
        }
        if ($id === false || $id < 1) {
            respond(['error' => 'Producto no válido.'], 422);
        }
        $update = $pdo->prepare(
            'UPDATE products
             SET price = NULL, small_price = ?, medium_price = ?, large_price = ?
             WHERE id = ? AND category IN (?, ?, ?, ?)'
        );
        $update->execute([
            number_format((float) $prices['small_price'], 2, '.', ''),
            number_format((float) $prices['medium_price'], 2, '.', ''),
            number_format((float) $prices['large_price'], 2, '.', ''),
            $id,
            'Bebidas calientes',
            'Frappuccino',
            'Bebidas frías',
            'Bebidas base té',
        ]);
        if ($update->rowCount() === 0) {
            $check = $pdo->prepare(
                'SELECT id FROM products WHERE id = ? AND category IN (?, ?, ?, ?)'
            );
            $check->execute([
                $id,
                'Bebidas calientes',
                'Frappuccino',
                'Bebidas frías',
                'Bebidas base té',
            ]);
            if (!$check->fetch()) {
                respond(['error' => 'No se encontró una bebida para actualizar.'], 404);
            }
        }
        respond(['ok' => true]);
    }

    if ($action === 'update_product_stock') {
        require_role(['admin']);
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $stockQuantity = filter_var($data['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || $stockQuantity === false
            || $stockQuantity < 0 || $stockQuantity > 999999) {
            respond(['error' => 'Indica una cantidad válida de existencias.'], 422);
        }
        $update = $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?');
        $update->execute([$stockQuantity, $id]);
        if ($update->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?');
            $exists->execute([$id]);
            if (!$exists->fetch()) {
                respond(['error' => 'No se encontró el producto en el inventario.'], 404);
            }
        }
        respond(['ok' => true]);
    }

    if ($action === 'update_product') {
        require_role(['admin']);
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string) ($data['name'] ?? ''));
        $productKey = strtoupper(trim((string) ($data['product_key'] ?? '')));
        $description = trim((string) ($data['description'] ?? ''));
        $ingredients = trim((string) ($data['ingredients'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $stockQuantity = filter_var($data['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
        $isDrink = is_drink_category($category);
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $sizePrices = [];
        foreach (['small_price', 'medium_price', 'large_price'] as $field) {
            $sizePrices[$field] = filter_var($data[$field] ?? null, FILTER_VALIDATE_FLOAT);
        }
        $isAvailable = ($data['is_available'] ?? '') === '1' ? 1 : 0;

        if ($id === false || $id < 1
            || $name === '' || strlen($name) > 100
            || !preg_match('/^[A-Z0-9._-]{2,64}$/', $productKey)
            || $description === '' || strlen($description) > 180
            || $ingredients === '' || strlen($ingredients) > 1000
            || $stockQuantity === false || $stockQuantity < 0 || $stockQuantity > 999999
            || !in_array($category, ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té', 'Mercancía', 'Alimentos', 'Postres'], true)) {
            respond(['error' => 'Revisa todos los datos del producto antes de guardar.'], 422);
        }
        if ($isDrink) {
            foreach ($sizePrices as $sizePrice) {
                if ($sizePrice === false || $sizePrice <= 0 || $sizePrice > 9999.99) {
                    respond(['error' => 'Indica un precio válido para cada tamaño de la bebida.'], 422);
                }
            }
        } elseif ($price === false || $price <= 0 || $price > 9999.99) {
            respond(['error' => 'Indica un precio válido para el producto.'], 422);
        }

        $lookup = $pdo->prepare('SELECT image_path FROM products WHERE id = ? LIMIT 1');
        $lookup->execute([$id]);
        $existing = $lookup->fetch();
        if (!$existing) {
            respond(['error' => 'No se encontró el producto en el inventario.'], 404);
        }

        $imagePath = $existing['image_path'];
        $newImagePath = null;
        $photo = $_FILES['photo'] ?? null;
        if (is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || !isset($photo['tmp_name'], $photo['size']) || !is_uploaded_file($photo['tmp_name'])) {
                respond(['error' => 'Selecciona una foto válida para el producto.'], 422);
            }
            if ((int) $photo['size'] < 1 || (int) $photo['size'] > 5 * 1024 * 1024) {
                respond(['error' => 'La foto debe pesar menos de 5 MB.'], 422);
            }
            $imageInfo = @getimagesize($photo['tmp_name']);
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $fileInfo->file($photo['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if ($imageInfo === false || !isset($extensions[$mime]) || $imageInfo['mime'] !== $mime
                || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 6000 || $imageInfo[1] > 6000
                || $imageInfo[0] * $imageInfo[1] > 24000000) {
                respond(['error' => 'La foto debe ser JPG, PNG o WebP y medir como máximo 6000 × 6000 px.'], 422);
            }
            $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                throw new RuntimeException('No se pudo preparar la carpeta de imágenes de productos.');
            }
            if (is_link($uploadDirectory) || !is_writable($uploadDirectory)) {
                throw new RuntimeException('La carpeta de imágenes de productos no es segura o no permite escritura.');
            }
            $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
            $newImagePath = 'uploads/products/' . $fileName;
            if (!move_uploaded_file($photo['tmp_name'], $uploadDirectory . DIRECTORY_SEPARATOR . $fileName)) {
                throw new RuntimeException('No se pudo guardar la foto del producto.');
            }
            $imagePath = $newImagePath;
        }

        try {
            $update = $pdo->prepare(
                'UPDATE products
                 SET name = ?, product_key = ?, description = ?, ingredients = ?, price = ?, 
                     small_price = ?, medium_price = ?, large_price = ?, image_path = ?, 
                     category = ?, stock_quantity = ?, is_available = ?
                 WHERE id = ?'
            );
            $update->execute([
                $name,
                $productKey,
                $description,
                $ingredients,
                $isDrink ? null : number_format((float) $price, 2, '.', ''),
                $isDrink ? number_format((float) $sizePrices['small_price'], 2, '.', '') : null,
                $isDrink ? number_format((float) $sizePrices['medium_price'], 2, '.', '') : null,
                $isDrink ? number_format((float) $sizePrices['large_price'], 2, '.', '') : null,
                $imagePath,
                $category,
                $stockQuantity,
                $isAvailable,
                $id,
            ]);
        } catch (PDOException $error) {
            if ($newImagePath !== null) remove_product_image($newImagePath);
            if ($error->getCode() === '23000') {
                respond(['error' => 'Esa clave de producto ya está registrada. Elige otra.'], 409);
            }
            throw $error;
        } catch (Throwable $error) {
            if ($newImagePath !== null) remove_product_image($newImagePath);
            throw $error;
        }

        if ($newImagePath !== null && $existing['image_path'] !== $newImagePath) {
            remove_product_image($existing['image_path']);
        }
        respond(['ok' => true]);
    }

    if ($action === 'remove_product') {
        require_role(['admin']);
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            respond(['error' => 'Producto no válido.'], 422);
        }
        $lookup = $pdo->prepare('SELECT image_path FROM products WHERE id = ? LIMIT 1');
        $lookup->execute([$id]);
        $product = $lookup->fetch();
        if (!$product) {
            respond(['error' => 'El producto ya no existe en el inventario.'], 404);
        }

        $remove = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $remove->execute([$id]);
        if (!remove_product_image($product['image_path'])) {
            error_log('Cafecito could not remove product image: ' . $product['image_path']);
            respond([
                'ok' => true,
                'warning' => 'El producto se eliminó, pero no se pudo borrar su archivo de imagen. Revisa los permisos de uploads/products.',
            ]);
        }
        respond(['ok' => true]);
    }

    if ($action === 'place_order') {
        $user = require_role(['cliente']);
        $items = $data['items'] ?? null;
        $paymentIntentId = trim((string) ($data['payment_intent_id'] ?? ''));
        $paymentMethod = (string) ($data['payment_method'] ?? 'card');
        $customerPhone = preg_replace('/\D+/', '', (string) ($data['phone'] ?? '')) ?: '';
        $serviceType = $data['service_type'] ?? '';
        if (!in_array($paymentMethod, ['card', 'cash'], true)
            || ($paymentMethod === 'card' && !preg_match('/^pi_[A-Za-z0-9]+$/', $paymentIntentId))
            || strlen($customerPhone) !== 10
            || !in_array($serviceType, ['recoger', 'comer_ahi'], true)) {
            respond(['error' => 'Faltan datos válidos para registrar el pedido.'], 422);
        }
        if ($paymentMethod === 'card') {
            $existingPayment = $pdo->prepare('SELECT id FROM orders WHERE payment_intent_id = ? LIMIT 1');
            $existingPayment->execute([$paymentIntentId]);
            if ($existingPayment->fetchColumn()) {
                respond(['error' => 'Este pago ya está asociado a un pedido.'], 409);
            }
        }
        if (!is_array($items) || count($items) === 0 || count($items) > 50) {
            respond(['error' => 'Agrega al menos un producto a tu pedido.'], 422);
        }

        $quantities = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                respond(['error' => 'El pedido contiene un producto no válido.'], 422);
            }
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $size = $item['size'] ?? null;
            $optionIds = $item['option_ids'] ?? [];
            if ($id === false || $id < 1 || $quantity === false || $quantity < 1 || $quantity > 99
                || ($size !== null && !in_array($size, ['small', 'medium', 'large'], true))
                || !is_array($optionIds) || count($optionIds) > 100) {
                respond(['error' => 'El pedido contiene una cantidad no válida.'], 422);
            }
            $normalizedOptionIds = [];
            foreach ($optionIds as $optionId) {
                $optionId = filter_var($optionId, FILTER_VALIDATE_INT);
                if ($optionId === false || $optionId < 1 || in_array($optionId, $normalizedOptionIds, true)) {
                    respond(['error' => 'El pedido contiene una personalización no válida.'], 422);
                }
                $normalizedOptionIds[] = $optionId;
            }
            sort($normalizedOptionIds);
            $key = $id . ':' . ($size ?? '') . ':' . implode(',', $normalizedOptionIds);
            $quantities[$key] = [
                'id' => $id,
                'size' => $size,
                'option_ids' => $normalizedOptionIds,
                'quantity' => ($quantities[$key]['quantity'] ?? 0) + $quantity,
            ];
            if ($quantities[$key]['quantity'] > 99) {
                respond(['error' => 'La cantidad máxima por producto es 99.'], 422);
            }
        }

        $intent = [];
        if ($paymentMethod === 'card') {
            try {
                $intent = stripe_api_request('GET', 'payment_intents/' . rawurlencode($paymentIntentId));
            } catch (Throwable $error) {
                error_log('Cafecito payment verification failed: ' . $error->getMessage());
                respond(['error' => 'No se pudo verificar el pago. No intentes pagar de nuevo; contacta con administración si hubo un cobro.'], 502);
            }
            $metadata = $intent['metadata'] ?? [];
            if (($intent['id'] ?? null) !== $paymentIntentId
                || ($intent['status'] ?? null) !== 'succeeded'
                || strtolower((string) ($intent['currency'] ?? '')) !== 'mxn'
                || (string) ($metadata['user_id'] ?? '') !== (string) $user['id']
                || (string) ($metadata['customer_phone'] ?? '') !== $customerPhone
                || (string) ($metadata['service_type'] ?? '') !== $serviceType
                || !hash_equals((string) ($metadata['cart_hash'] ?? ''), order_cart_hash($items))) {
                respond(['error' => 'El pago no coincide con los datos del pedido. Si ya se realizó el cobro, contacta con administración.'], 409);
            }
        }

        $pdo->beginTransaction();
        try {
            $productQuery = $pdo->prepare(
                'SELECT id, name, category, price, small_price, medium_price, large_price, stock_quantity
                 FROM products WHERE id = ? AND is_available = 1 FOR UPDATE'
            );
            $decreaseStock = $pdo->prepare(
                'UPDATE products SET stock_quantity = stock_quantity - ?
                 WHERE id = ? AND stock_quantity IS NOT NULL AND stock_quantity >= ?'
            );
            $orderItems = [];
            $totalCents = 0;
            foreach ($quantities as $entry) {
                $productQuery->execute([$entry['id']]);
                $product = $productQuery->fetch();
                if (!$product) {
                    throw new DomainException('Uno de los productos ya no está disponible.');
                }
                if ($paymentMethod === 'card' && $product['stock_quantity'] !== null) {
                    if ((int) $product['stock_quantity'] < $entry['quantity']) {
                        throw new DomainException('No hay existencias suficientes de ' . $product['name'] . '.');
                    }
                    $decreaseStock->execute([$entry['quantity'], $product['id'], $entry['quantity']]);
                    if ($decreaseStock->rowCount() !== 1) {
                        throw new DomainException('No hay existencias suficientes de ' . $product['name'] . '.');
                    }
                }
                $isDrink = is_drink_category($product['category']);
                if ($isDrink && $entry['size'] === null) {
                    throw new DomainException('Selecciona el tamaño de cada bebida.');
                }
                if (!$isDrink && $entry['size'] !== null) {
                    throw new DomainException('El tamaño solo se aplica a las bebidas.');
                }
                $priceColumn = match ($entry['size']) {
                    'small' => 'small_price',
                    'medium' => 'medium_price',
                    'large' => 'large_price',
                    default => 'price',
                };
                if ($product[$priceColumn] === null) {
                    throw new DomainException('Esta bebida aún no tiene precios configurados.');
                }
                $unitCents = (int) round((float) $product[$priceColumn] * 100);
                $customizations = [];
                if ($entry['option_ids']) {
                    $placeholders = implode(',', array_fill(0, count($entry['option_ids']), '?'));
                    $customizationQuery = $pdo->prepare(
                        'SELECT q.prompt, o.label, o.extra_price
                         FROM customization_options o
                         JOIN customization_questions q ON q.id = o.question_id
                         JOIN customization_question_products qp ON qp.question_id = q.id
                         WHERE o.id IN (' . $placeholders . ') AND qp.product_id = ?
                         ORDER BY q.id, o.sort_order, o.id'
                    );
                    $customizationQuery->execute([...$entry['option_ids'], $product['id']]);
                    $selectedOptions = $customizationQuery->fetchAll();
                    if (count($selectedOptions) !== count($entry['option_ids'])) {
                        throw new DomainException('Una personalización ya no está disponible. Actualiza el menú y vuelve a elegir.');
                    }
                    foreach ($selectedOptions as $option) {
                        $extraCents = (int) round((float) $option['extra_price'] * 100);
                        $unitCents += $extraCents;
                        $customizations[] = [
                            'question' => $option['prompt'],
                            'answer' => $option['label'],
                            'extra_price' => number_format($extraCents / 100, 2, '.', ''),
                        ];
                    }
                }
                $quantity = $entry['quantity'];
                $totalCents += $unitCents * $quantity;
                if ($totalCents > 9999999999) {
                    throw new DomainException('El total del pedido supera el límite permitido.');
                }
                $orderItems[] = [
                    'id' => (int) $product['id'],
                    'name' => $product['name'] . ($entry['size'] === null ? '' : ' (' . ['small' => 'Chico', 'medium' => 'Mediano', 'large' => 'Grande'][$entry['size']] . ')'),
                    'base_price' => number_format((int) round((float) $product[$priceColumn] * 100) / 100, 2, '.', ''),
                    'unit_price' => number_format($unitCents / 100, 2, '.', ''),
                    'quantity' => $quantity,
                    'station' => is_drink_category($product['category'])
                        ? 'barista'
                        : ($product['category'] === 'Mercancía' ? 'vendedor' : 'cocinero'),
                    'customizations' => $customizations,
                ];
            }

            if ($paymentMethod === 'card' && (int) ($intent['amount'] ?? 0) !== $totalCents) {
                throw new DomainException('El pago no coincide con los datos del pedido. Contacta con administración si ya se realizó el cobro.');
            }
            if ($totalCents < 1) {
                throw new DomainException('El total del pedido debe ser mayor que cero.');
            }

            $createOrder = $pdo->prepare(
                'INSERT INTO orders
                 (user_id, total, status, payment_status, payment_method, payment_intent_id, customer_phone, service_type)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $createOrder->execute([
                $user['id'],
                number_format($totalCents / 100, 2, '.', ''),
                $paymentMethod === 'card' ? 'en_espera' : 'pendiente_pago',
                $paymentMethod === 'card' ? 'paid' : 'pending',
                $paymentMethod,
                $paymentMethod === 'card' ? $paymentIntentId : null,
                $customerPhone,
                $serviceType,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            if ($paymentMethod === 'card') {
                $paidEvent = $pdo->prepare(
                    'INSERT INTO order_station_events (order_id, actor_id, action) VALUES (?, ?, ?)'
                );
                $paidEvent->execute([$orderId, (int) $user['id'], 'paid']);
            }
            $createItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, station)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $createCustomization = $pdo->prepare(
                'INSERT INTO order_item_customizations (order_item_id, question_text, option_text, extra_price) VALUES (?, ?, ?, ?)'
            );
            foreach ($orderItems as $item) {
                $createItem->execute([
                    $orderId, $item['id'], $item['name'], $item['quantity'], $item['base_price'], $item['station'],
                ]);
                $orderItemId = (int) $pdo->lastInsertId();
                foreach ($item['customizations'] as $customization) {
                    $createCustomization->execute([
                        $orderItemId,
                        $customization['question'],
                        $customization['answer'],
                        $customization['extra_price'],
                    ]);
                }
            }
            $createdAtQuery = $pdo->prepare('SELECT created_at FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
            $createdAtQuery->execute([$orderId, $user['id']]);
            $createdAt = $createdAtQuery->fetchColumn();
            if (!is_string($createdAt)) {
                throw new RuntimeException('No se pudo recuperar la fecha del pedido confirmado.');
            }
            $pdo->commit();

            $customerSmsSent = false;
            if ($customerPhone !== '') {
                $customerSmsSent = send_sms_message(
                    'Cafecito: recibimos tu pedido #' . $orderId . ' por $'
                        . number_format($totalCents / 100, 2, '.', '') . '. '
                        . ($paymentMethod === 'card' ? 'Pago confirmado.' : 'Pendiente de pago.'),
                    $customerPhone
                );
            }
        } catch (DomainException $error) {
            $pdo->rollBack();
            if ($paymentMethod === 'cash') {
                respond(['error' => $error->getMessage()], 409);
            }
            if (request_payment_refund($paymentIntentId)) {
                respond(['error' => $error->getMessage() . ' Se solicitó el reembolso automático.'], 409);
            }
            respond([
                'error' => 'El cobro se confirmó, pero el pedido no se guardó ni pudo reembolsarse automáticamente. Contacta con administración de inmediato.',
            ], 502);
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
                if ($paymentMethod === 'cash') {
                    throw $error;
                }
                if (request_payment_refund($paymentIntentId)) {
                    respond(['error' => 'No se pudo guardar el pedido. Se solicitó el reembolso automático.'], 502);
                }
                respond([
                    'error' => 'No se pudo guardar ni reembolsar el pedido automáticamente. Contacta con administración de inmediato.',
                ], 502);
            }
            throw $error;
        }

        respond([
            'ok' => true,
            'order_id' => $orderId,
            'customer_sms_sent' => $customerSmsSent ?? false,
            'receipt' => [
                'id' => $orderId,
                'created_at' => $createdAt,
                'total' => number_format($totalCents / 100, 2, '.', ''),
                'customer_name' => $user['name'],
                'customer_phone' => $customerPhone,
                'service_type' => $serviceType,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentMethod === 'card' ? 'paid' : 'pending',
                'items' => array_map(
                    static fn (array $item): array => [
                        'product_name' => $item['name'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['base_price'],
                        'customizations' => $item['customizations'],
                    ],
                    $orderItems
                ),
            ],
        ]);
    }

    if ($action === 'submit_customer_report') {
        $user = require_role(['cliente']);
        $subject = trim((string) ($data['subject'] ?? ''));
        $message = trim((string) ($data['message'] ?? ''));
        if ($subject === '' || strlen($subject) > 160 || $message === '' || strlen($message) > 4000) {
            respond(['error' => 'Escribe un asunto y un mensaje de hasta 4,000 caracteres.'], 422);
        }
        $save = $pdo->prepare(
            'INSERT INTO internal_reports (reporter_id, report_type, subject, message) VALUES (?, ?, ?, ?)'
        );
        $save->execute([(int) $user['id'], 'customer', $subject, $message]);
        $smsSent = ADMIN_PHONE !== ''
            && send_sms_message('Mensaje Cafecito de ' . $user['name'] . ': ' . $subject . '. ' . $message, ADMIN_PHONE);
        respond(['ok' => true, 'sms_sent' => $smsSent]);
    }

    if ($action === 'submit_supply_report') {
        $user = require_role(['encargado']);
        $message = trim((string) ($data['message'] ?? ''));
        if ($message === '' || strlen($message) > 4000) {
            respond(['error' => 'Escribe los ingredientes o insumos faltantes (máximo 4,000 caracteres).'], 422);
        }
        $subject = 'Insumos faltantes';
        $save = $pdo->prepare(
            'INSERT INTO internal_reports (reporter_id, report_type, subject, message) VALUES (?, ?, ?, ?)'
        );
        $save->execute([(int) $user['id'], 'supplies', $subject, $message]);
        $smsSent = ADMIN_PHONE !== ''
            && send_sms_message('Faltantes reportados por encargado ' . $user['name'] . ': ' . $message, ADMIN_PHONE);
        respond(['ok' => true, 'sms_sent' => $smsSent]);
    }

    if ($action === 'station_mark_ready') {
        $user = require_role(['barista', 'cocinero', 'vendedor']);
        $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
        if ($itemId === false || $itemId < 1) {
            respond(['error' => 'El artículo del pedido no es válido.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $itemQuery = $pdo->prepare(
                'SELECT oi.order_id, oi.station, oi.station_status,
                        TIMESTAMPDIFF(SECOND, oi.station_started_at, NOW()) AS elapsed_seconds
                 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE oi.id = ? AND o.payment_status = ? AND o.status <> ?
                 FOR UPDATE'
            );
            $itemQuery->execute([$itemId, 'paid', 'recibido']);
            $item = $itemQuery->fetch();
            if (!$item || $item['station'] !== $user['role'] || $item['station_status'] !== 'en_espera') {
                throw new DomainException('Este artículo no está disponible en tu estación.');
            }
            $update = $pdo->prepare(
                'UPDATE order_items SET station_status = ?, station_ready_at = NOW(), station_employee_id = ?
                 WHERE id = ? AND station_status = ?'
            );
            $update->execute(['listo', (int) $user['id'], $itemId, 'en_espera']);
            $event = $pdo->prepare(
                'INSERT INTO order_station_events (order_id, order_item_id, actor_id, action, elapsed_seconds)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $event->execute([
                (int) $item['order_id'], $itemId, (int) $user['id'], 'ready', max(0, (int) $item['elapsed_seconds']),
            ]);
            $pdo->commit();
        } catch (DomainException $error) {
            $pdo->rollBack();
            respond(['error' => $error->getMessage()], 409);
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        respond(['ok' => true]);
    }

    if ($action === 'cashier_confirm_cash_payment') {
        $user = require_role(['cajero']);
        $orderId = filter_var($data['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId === false || $orderId < 1) {
            respond(['error' => 'El pedido no es válido.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                'SELECT id FROM orders
                 WHERE id = ? AND payment_method = ? AND payment_status = ? AND status = ?
                 FOR UPDATE'
            );
            $lock->execute([$orderId, 'cash', 'pending', 'pendiente_pago']);
            if (!$lock->fetch()) {
                throw new DomainException('El pedido no está pendiente de pago en efectivo.');
            }

            $itemsQuery = $pdo->prepare(
                'SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY id'
            );
            $itemsQuery->execute([$orderId]);
            $items = $itemsQuery->fetchAll();
            if (!$items) {
                throw new DomainException('El pedido no contiene productos para cobrar.');
            }
            $productQuery = $pdo->prepare(
                'SELECT is_available, stock_quantity FROM products WHERE id = ? FOR UPDATE'
            );
            $stockUpdate = $pdo->prepare(
                'UPDATE products SET stock_quantity = stock_quantity - ?
                 WHERE id = ? AND stock_quantity IS NOT NULL AND stock_quantity >= ?'
            );
            foreach ($items as $item) {
                if ($item['product_id'] === null) {
                    continue;
                }
                $productQuery->execute([(int) $item['product_id']]);
                $product = $productQuery->fetch();
                if (!$product) {
                    continue;
                }
                if (!(bool) $product['is_available']) {
                    throw new DomainException('Uno de los productos del pedido ya no está disponible.');
                }
                if ($product['stock_quantity'] !== null) {
                    if ((int) $product['stock_quantity'] < (int) $item['quantity']) {
                        throw new DomainException('No hay existencias suficientes para cobrar este pedido.');
                    }
                    $stockUpdate->execute([
                        (int) $item['quantity'],
                        (int) $item['product_id'],
                        (int) $item['quantity'],
                    ]);
                    if ($stockUpdate->rowCount() !== 1) {
                        throw new DomainException('No se pudieron reservar las existencias del pedido.');
                    }
                }
            }

            $update = $pdo->prepare(
                'UPDATE orders SET payment_status = ?, status = ?, cashier_id = ? WHERE id = ?'
            );
            $update->execute(['paid', 'en_espera', (int) $user['id'], $orderId]);
            $startTimers = $pdo->prepare(
                'UPDATE order_items SET station_started_at = NOW() WHERE order_id = ?'
            );
            $startTimers->execute([$orderId]);
            $event = $pdo->prepare(
                'INSERT INTO order_station_events (order_id, actor_id, action) VALUES (?, ?, ?)'
            );
            $event->execute([$orderId, (int) $user['id'], 'paid']);
            $pdo->commit();
        } catch (DomainException $error) {
            $pdo->rollBack();
            respond(['error' => $error->getMessage()], 409);
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        respond(['ok' => true]);
    }

    if ($action === 'cashier_confirm_item') {
        $user = require_role(['cajero']);
        $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
        if ($itemId === false || $itemId < 1) {
            respond(['error' => 'El artículo del pedido no es válido.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $itemQuery = $pdo->prepare(
                'SELECT oi.order_id, oi.station_status FROM order_items oi
                 JOIN orders o ON o.id = oi.order_id
                 WHERE oi.id = ? AND o.payment_status = ? AND o.status <> ? FOR UPDATE'
            );
            $itemQuery->execute([$itemId, 'paid', 'recibido']);
            $item = $itemQuery->fetch();
            if (!$item || $item['station_status'] !== 'listo') {
                throw new DomainException('Solo puedes confirmar artículos que el área marcó como listos.');
            }
            $update = $pdo->prepare(
                'UPDATE order_items SET station_status = ?, cashier_confirmed_at = NOW(), cashier_id = ?
                 WHERE id = ? AND station_status = ?'
            );
            $update->execute(['confirmado', (int) $user['id'], $itemId, 'listo']);
            $event = $pdo->prepare(
                'INSERT INTO order_station_events (order_id, order_item_id, actor_id, action)
                 VALUES (?, ?, ?, ?)'
            );
            $event->execute([(int) $item['order_id'], $itemId, (int) $user['id'], 'cashier_confirmed']);
            $remaining = $pdo->prepare(
                'SELECT COUNT(*) FROM order_items WHERE order_id = ? AND station_status <> ?'
            );
            $remaining->execute([(int) $item['order_id'], 'confirmado']);
            $status = (int) $remaining->fetchColumn() === 0 ? 'listo_para_recoger' : 'en_preparacion';
            $updateOrder = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $updateOrder->execute([$status, (int) $item['order_id']]);
            $pdo->commit();
        } catch (DomainException $error) {
            $pdo->rollBack();
            respond(['error' => $error->getMessage()], 409);
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        respond(['ok' => true]);
    }

    if ($action === 'cashier_deliver_order') {
        $user = require_role(['cajero']);
        $orderId = filter_var($data['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId === false || $orderId < 1) {
            respond(['error' => 'El pedido no es válido.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND payment_status = ? FOR UPDATE');
            $lock->execute([$orderId, 'paid']);
            $order = $lock->fetch();
            $pending = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE order_id = ? AND station_status <> ?');
            $pending->execute([$orderId, 'confirmado']);
            if (!$order || $order['status'] !== 'listo_para_recoger' || (int) $pending->fetchColumn() !== 0) {
                throw new DomainException('El pedido solo puede entregarse cuando todos sus artículos estén confirmados.');
            }
            $update = $pdo->prepare(
                'UPDATE orders SET status = ?, cashier_id = ?, delivered_at = NOW() WHERE id = ?'
            );
            $update->execute(['entregado', (int) $user['id'], $orderId]);
            $event = $pdo->prepare(
                'INSERT INTO order_station_events (order_id, actor_id, action) VALUES (?, ?, ?)'
            );
            $event->execute([$orderId, (int) $user['id'], 'delivered']);
            $pdo->commit();
        } catch (DomainException $error) {
            $pdo->rollBack();
            respond(['error' => $error->getMessage()], 409);
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        respond(['ok' => true]);
    }

    if ($action === 'customer_confirm_received') {
        $user = require_role(['cliente']);
        $orderId = filter_var($data['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId === false || $orderId < 1) {
            respond(['error' => 'El pedido no es válido.'], 422);
        }
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                "UPDATE orders SET status = ?, customer_received_at = NOW()
                 WHERE id = ? AND user_id = ? AND status = ? AND customer_received_at IS NULL"
            );
            $update->execute(['recibido', $orderId, (int) $user['id'], 'entregado']);
            if ($update->rowCount() !== 1) {
                throw new DomainException('No hay una entrega pendiente de confirmar para este pedido.');
            }
            $event = $pdo->prepare(
                'INSERT INTO order_station_events (order_id, actor_id, action) VALUES (?, ?, ?)'
            );
            $event->execute([$orderId, (int) $user['id'], 'customer_received']);
            $pdo->commit();
        } catch (DomainException $error) {
            $pdo->rollBack();
            respond(['error' => $error->getMessage()], 409);
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        respond(['ok' => true]);
    }

    respond(['error' => 'Acción no reconocida.'], 400);
} catch (Throwable $error) {
    error_log('Cafecito API error: ' . $error->getMessage());
    respond(['error' => 'Ocurrió un error interno. Verifica la conexión con la base de datos.'], 500);
}
