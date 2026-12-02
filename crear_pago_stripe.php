<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/order_pricing.php';
start_app_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(['error' => 'Método no permitido.'], 405);
}
require_role(['cliente']);
require_csrf();
$data = request_data();
$phone = preg_replace('/\D+/', '', (string) ($data['phone'] ?? '')) ?: '';
$serviceType = $data['service_type'] ?? '';
if (strlen($phone) !== 10 || !in_array($serviceType, ['recoger', 'comer_ahi'], true)) {
    respond(['error' => 'Ingresa un teléfono mexicano de 10 dígitos y elige cómo recibirás tu pedido.'], 422);
}

try {
    $amount = calculate_order_total_cents(database(), $data['items'] ?? null);
    if ($amount < 100) {
        respond(['error' => 'El monto mínimo para pagar es $1.00 MXN.'], 422);
    }
    $intent = stripe_api_request('POST', 'payment_intents', [
        'amount' => $amount,
        'currency' => 'mxn',
        'payment_method_types[0]' => 'card',
        'metadata[user_id]' => (string) current_user()['id'],
        'metadata[customer_phone]' => $phone,
        'metadata[service_type]' => $serviceType,
        'metadata[cart_hash]' => order_cart_hash($data['items'] ?? null),
    ]);
    if (!isset($intent['id'], $intent['client_secret']) || $intent['status'] !== 'requires_payment_method') {
        throw new RuntimeException('Stripe no pudo preparar el método de pago.');
    }
    respond([
        'client_secret' => $intent['client_secret'],
        'payment_intent_id' => $intent['id'],
        'amount' => $amount,
    ]);
} catch (DomainException $error) {
    respond(['error' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Cafecito PaymentIntent error: ' . $error->getMessage());
    respond(['error' => 'No se pudo iniciar el pago. Verifica la configuración de Stripe e inténtalo de nuevo.'], 502);
}
