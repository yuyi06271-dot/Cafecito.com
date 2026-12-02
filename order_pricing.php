<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function calculate_order_total_cents(PDO $pdo, mixed $items): int
{
    if (!is_array($items) || count($items) < 1 || count($items) > 50) {
        throw new DomainException('Agrega entre 1 y 50 productos a tu pedido.');
    }

    $totalCents = 0;
    $productQuery = $pdo->prepare(
        'SELECT id, category, price, small_price, medium_price, large_price, stock_quantity
         FROM products WHERE id = ? AND is_available = 1 AND (stock_quantity IS NULL OR stock_quantity > 0)'
    );
    foreach ($items as $item) {
        if (!is_array($item)) {
            throw new DomainException('El pedido contiene un producto no válido.');
        }
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        $size = $item['size'] ?? null;
        $optionIds = $item['option_ids'] ?? [];
        if ($id === false || $id < 1 || $quantity === false || $quantity < 1 || $quantity > 99
            || ($size !== null && !in_array($size, ['small', 'medium', 'large'], true))
            || !is_array($optionIds) || count($optionIds) > 100) {
            throw new DomainException('El pedido contiene una cantidad o personalización no válida.');
        }

        $productQuery->execute([$id]);
        $product = $productQuery->fetch();
        if (!$product) {
            throw new DomainException('Uno de los productos ya no está disponible.');
        }
        if ($product['stock_quantity'] !== null && (int) $product['stock_quantity'] < $quantity) {
            throw new DomainException('No hay existencias suficientes del producto seleccionado.');
        }
        $isDrink = in_array($product['category'], ['Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té'], true);
        if (($isDrink && $size === null) || (!$isDrink && $size !== null)) {
            throw new DomainException($isDrink ? 'Selecciona el tamaño de cada bebida.' : 'El tamaño solo se aplica a las bebidas.');
        }

        $priceColumn = match ($size) {
            'small' => 'small_price',
            'medium' => 'medium_price',
            'large' => 'large_price',
            default => 'price',
        };
        if ($product[$priceColumn] === null) {
            throw new DomainException('Este producto aún no tiene precio configurado.');
        }
        $unitCents = (int) round((float) $product[$priceColumn] * 100);
        $normalizedOptionIds = [];
        foreach ($optionIds as $optionId) {
            $optionId = filter_var($optionId, FILTER_VALIDATE_INT);
            if ($optionId === false || $optionId < 1 || in_array($optionId, $normalizedOptionIds, true)) {
                throw new DomainException('El pedido contiene una personalización no válida.');
            }
            $normalizedOptionIds[] = $optionId;
        }
        if ($normalizedOptionIds) {
            $placeholders = implode(',', array_fill(0, count($normalizedOptionIds), '?'));
            $options = $pdo->prepare(
                'SELECT o.extra_price
                 FROM customization_options o
                 JOIN customization_question_products qp ON qp.question_id = o.question_id
                 WHERE o.id IN (' . $placeholders . ') AND qp.product_id = ?'
            );
            $options->execute([...$normalizedOptionIds, $id]);
            $prices = $options->fetchAll(PDO::FETCH_COLUMN);
            if (count($prices) !== count($normalizedOptionIds)) {
                throw new DomainException('Una personalización ya no está disponible. Actualiza el menú y vuelve a elegir.');
            }
            foreach ($prices as $price) {
                $unitCents += (int) round((float) $price * 100);
            }
        }
        $totalCents += $unitCents * $quantity;
        if ($totalCents > 9999999999) {
            throw new DomainException('El total del pedido supera el límite permitido.');
        }
    }

    return $totalCents;
}

function order_cart_hash(mixed $items): string
{
    if (!is_array($items)) {
        return '';
    }
    $normalized = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            return '';
        }
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        $size = $item['size'] ?? '';
        $optionIds = $item['option_ids'] ?? [];
        if ($id === false || $quantity === false || !is_array($optionIds)) {
            return '';
        }
        $options = array_map('intval', $optionIds);
        sort($options);
        $normalized[] = [$id, $quantity, $size, $options];
    }
    usort($normalized, static fn (array $left, array $right): int => $left <=> $right);
    return hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR));
}

function stripe_api_request(
    string $method,
    string $path,
    array $parameters = [],
    ?string $idempotencyKey = null
): array
{
    $secret = getenv('CAFECITO_STRIPE_SECRET_KEY');
    if (!is_string($secret) || !str_starts_with($secret, 'sk_')) {
        throw new RuntimeException('Configura CAFECITO_STRIPE_SECRET_KEY en el entorno del servidor.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extensión cURL de PHP debe estar habilitada para Stripe.');
    }
    $handle = curl_init('https://api.stripe.com/v1/' . ltrim($path, '/'));
    if ($handle === false) {
        throw new RuntimeException('No se pudo iniciar la conexión con Stripe.');
    }
    $headers = ['Authorization: Bearer ' . $secret];
    if ($idempotencyKey !== null && $idempotencyKey !== '') {
        $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
    }
    $options = [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ];
    if ($method === 'POST') {
        $options[CURLOPT_POSTFIELDS] = http_build_query($parameters);
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
    }
    curl_setopt_array($handle, $options);
    $response = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $error = curl_error($handle);
    curl_close($handle);
    if (!is_string($response) || $status < 200 || $status >= 300) {
        error_log('Cafecito Stripe request failed: ' . ($error !== '' ? $error : 'HTTP ' . $status));
        throw new RuntimeException('No se pudo procesar el pago con Stripe.');
    }
    $result = json_decode($response, true);
    if (!is_array($result)) {
        throw new RuntimeException('Stripe devolvió una respuesta no válida.');
    }
    return $result;
}

function request_payment_refund(string $paymentIntentId): bool
{
    try {
        $refund = stripe_api_request(
            'POST',
            'refunds',
            ['payment_intent' => $paymentIntentId],
            'cafecito-refund-' . $paymentIntentId
        );
        return isset($refund['id']);
    } catch (Throwable $error) {
        error_log('Cafecito payment refund failed for ' . $paymentIntentId . ': ' . $error->getMessage());
        return false;
    }
}
