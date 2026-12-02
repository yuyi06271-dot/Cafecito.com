<?php
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$items = $input['items'] ?? [];
if (!is_array($items) || !$items) {
    http_response_code(400);
    echo json_encode(['error' => 'Carrito vacío.']);
    exit;
}

$pdo = database();
$ids = array_values(array_unique(array_map(fn($i) => (int)($i['id'] ?? 0), $items)));
$ids = array_filter($ids);
if (!$ids) {
    http_response_code(400);
    echo json_encode(['error' => 'No hay artículos válidos.']);
    exit;
}
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT id, name, price, small_price, medium_price, large_price FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = [];
foreach ($stmt->fetchAll() as $p) $products[(int)$p['id']] = $p;

$lineItems = [];
foreach ($items as $item) {
    $id = (int)($item['id'] ?? 0);
    if (!isset($products[$id])) continue;
    $p = $products[$id];
    $size = strtolower((string)($item['size'] ?? ''));
    $price = $p['price'];
    if ($size === 'small' && $p['small_price'] !== null) $price = $p['small_price'];
    if ($size === 'medium' && $p['medium_price'] !== null) $price = $p['medium_price'];
    if ($size === 'large' && $p['large_price'] !== null) $price = $p['large_price'];
    $quantity = max(1, (int)($item['quantity'] ?? 1));
    $unitAmount = (int)round(((float)$price) * 100);
    $lineItems[] = [
        'price_data' => [
            'currency' => 'mxn',
            'product_data' => ['name' => $p['name']],
            'unit_amount' => $unitAmount,
        ],
        'quantity' => $quantity,
    ];
}
if (!$lineItems) {
    http_response_code(400);
    echo json_encode(['error' => 'No hay artículos válidos.']);
    exit;
}

$secret = getenv('STRIPE_SECRET_KEY') ?: getenv('CAFECITO_STRIPE_SECRET_KEY');
if (!$secret) {
    http_response_code(500);
    echo json_encode(['error' => 'Configura STRIPE_SECRET_KEY en el entorno.']);
    exit;
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$payload = [
    'mode' => 'payment',
    'line_items' => $lineItems,
    'success_url' => $base . '/index.php?session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $base . '/index.php?canceled=1',
    'metadata' => [
        'phone' => (string)($input['phone'] ?? ''),
        'service_type' => (string)($input['service_type'] ?? ''),
    ],
];

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret],
    CURLOPT_POSTFIELDS => http_build_query($payload, '', '&', PHP_QUERY_RFC3986),
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$data = json_decode($res, true);
if ($code >= 400 || empty($data['url'])) {
    http_response_code(500);
    echo json_encode(['error' => $data['error']['message'] ?? 'No se pudo crear la sesión de pago.']);
    exit;
}
echo json_encode(['url' => $data['url'], 'id' => $data['id']]);
