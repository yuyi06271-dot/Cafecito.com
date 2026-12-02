<?php
declare(strict_types=1);

$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        if ($k !== '' && getenv($k) === false) {
            putenv($k . '=' . $v);
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
        }
    }
}

if (!defined('ADMIN_PHONE')) {
    $adminPhone = preg_replace('/\D+/', '', getenv('CAFECITO_ADMIN_PHONE') ?: '') ?: '';
    if (strlen($adminPhone) === 12 && str_starts_with($adminPhone, '52')) {
        $adminPhone = substr($adminPhone, -10);
    }
    define('ADMIN_PHONE', $adminPhone);
}

function send_sms_message(string $message, string $number): bool
{
    return send_sms_message_result($message, $number)['exito'];
}

function normalize_mexican_phone(string $number): ?string
{
    $digits = preg_replace('/\D+/', '', $number) ?: '';
    if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
        $digits = substr($digits, 2);
    }

    return strlen($digits) === 10 ? $digits : null;
}

function send_sms_message_result(string $message, string $number): array
{
    $digits = normalize_mexican_phone($number);
    if ($digits === null) {
        return ['exito' => false, 'detalle' => 'El teléfono debe contener 10 dígitos mexicanos.'];
    }
    $apiKey = getenv('CAFECITO_SMS_API_KEY');
    if (!is_string($apiKey) || $apiKey === '') {
        return ['exito' => false, 'detalle' => 'Falta configurar CAFECITO_SMS_API_KEY en Apache.'];
    }
    if (!function_exists('curl_init')) {
        return ['exito' => false, 'detalle' => 'La extensión cURL de PHP no está habilitada.'];
    }

    $handle = curl_init('https://api.smsmasivos.com.mx/sms/send');
    if ($handle === false) {
        return ['exito' => false, 'detalle' => 'No se pudo iniciar cURL.'];
    }
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'message' => $message,
            'numbers' => $digits,
            'country_code' => '52',
        ]),
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $apiKey,
            'Content-Type: application/x-www-form-urlencoded',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
    ]);
    $response = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $error = curl_error($handle);
    curl_close($handle);
    $providerResponse = is_string($response) ? substr($response, 0, 4000) : '';
    if ($response === false || $status < 200 || $status >= 300) {
        $detail = $error !== '' ? $error : 'HTTP ' . $status;
        error_log('Cafecito SMS request failed: ' . $detail);
        return [
            'exito' => false,
            'detalle' => $detail,
            'http_status' => $status,
            'respuesta_api' => $providerResponse,
        ];
    }

    return [
        'exito' => true,
        'detalle' => 'SMS aceptado por el proveedor.',
        'http_status' => $status,
        'respuesta_api' => $providerResponse,
    ];
}

function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $databaseSettings = [
        'DB_HOST' => getenv('DB_HOST'),
        'DB_PORT' => getenv('DB_PORT'),
        'DB_NAME' => getenv('DB_NAME'),
        'DB_USER' => getenv('DB_USER'),
        'DB_PASS' => getenv('DB_PASS'),
    ];
    if (getenv('APP_ENV') === 'production') {
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $key) {
            if (!is_string($databaseSettings[$key]) || $databaseSettings[$key] === '') {
                throw new RuntimeException("Falta configurar {$key} en el entorno de producción.");
            }
        }
    }

    $host = $databaseSettings['DB_HOST'] ?: '127.0.0.1';
    $name = $databaseSettings['DB_NAME'] ?: 'cafecito';
    $user = $databaseSettings['DB_USER'] ?: 'root';
    $password = $databaseSettings['DB_PASS'] ?: '';
    $port = $databaseSettings['DB_PORT'] ?: '3306';
    if (!ctype_digit((string) $port) || (int) $port < 1 || (int) $port > 65535) {
        throw new RuntimeException('CAFECITO_DB_PORT debe ser un puerto válido entre 1 y 65535.');
    }
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
<<<<<<< HEAD
    $sslCa = getenv('CAFECITO_DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
    if (is_readable($sslCa)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
=======

    if (!in_array($host, ['127.0.0.1', 'localhost'], true) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $caPath = '/etc/ssl/certs/ca-certificates.crt';
        if (is_file($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
>>>>>>> 51bba1092b634e3aa793d2daccb6c36e4826dc37
    }

    $pdo = new PDO($dsn, $user, $password, $options);

    return $pdo;
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function current_user(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    if (($_SESSION['user']['role'] ?? null) === 'client') {
        $_SESSION['user']['role'] = 'cliente';
    }
    return $_SESSION['user'];
}

function require_role(array $roles): array
{
    $user = current_user();
    if ($user === null || !in_array($user['role'], $roles, true)) {
        respond(['error' => 'No tienes permiso para realizar esta acción.'], 403);
    }

    return $user;
}

function respond(array $body, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_data(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($data)) {
        respond(['error' => 'La solicitud no tiene un formato válido.'], 400);
    }

    return $data;
}

function require_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        respond(['error' => 'La sesión expiró. Actualiza la página e inténtalo de nuevo.'], 419);
    }
}

function order_history(PDO $pdo, int $userId): array
{
    $ordersQuery = $pdo->prepare(
        'SELECT id, total, status, payment_status, payment_method, service_type, customer_phone,
                delivered_at, customer_received_at, created_at
         FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 25'
    );
    $ordersQuery->execute([$userId]);
    $orders = $ordersQuery->fetchAll();

    if (!$orders) {
        return [];
    }

    $itemQuery = $pdo->prepare(
        'SELECT id, product_name, quantity, unit_price, station_status
         FROM order_items WHERE order_id = ? ORDER BY id'
    );
    $progressQuery = $pdo->prepare(
        'SELECT COALESCE(SUM(quantity), 0) AS total,
                COALESCE(SUM(CASE WHEN station_status = ? THEN quantity ELSE 0 END), 0) AS confirmed
         FROM order_items WHERE order_id = ?'
    );
    $customizationQuery = $pdo->prepare(
        'SELECT question_text, option_text, extra_price
         FROM order_item_customizations WHERE order_item_id = ? ORDER BY id'
    );
    foreach ($orders as &$order) {
        $itemQuery->execute([$order['id']]);
        $order['items'] = $itemQuery->fetchAll();
        $progressQuery->execute(['confirmado', $order['id']]);
        $progress = $progressQuery->fetch();
        $order['progress'] = (int) $progress['total'] > 0
            ? (int) round(((int) $progress['confirmed'] / (int) $progress['total']) * 100)
            : 0;
        foreach ($order['items'] as &$item) {
            $customizationQuery->execute([$item['id']]);
            $item['customizations'] = $customizationQuery->fetchAll();
        }
        unset($item);
    }
    unset($order);

    return $orders;
}
