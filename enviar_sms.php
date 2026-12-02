<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
start_app_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(['exito' => false, 'error' => 'Método no permitido.'], 405);
}
$user = require_role(['cliente', 'admin']);
require_csrf();
$data = request_data();
$orderId = filter_var($data['order_id'] ?? null, FILTER_VALIDATE_INT);
$submittedPhone = preg_replace('/\D+/', '', (string) ($data['telefono'] ?? '')) ?: '';
if (strlen($submittedPhone) === 12 && str_starts_with($submittedPhone, '52')) {
    $submittedPhone = substr($submittedPhone, 2);
}
if ($orderId === false || $orderId < 1 || strlen($submittedPhone) !== 10) {
    respond(['exito' => false, 'mensaje' => 'Envía un pedido válido y un teléfono mexicano de 10 dígitos.'], 422);
}

$query = database()->prepare(
    'SELECT id, user_id, customer_phone, total, payment_status
     FROM orders WHERE id = ? LIMIT 1'
);
$query->execute([$orderId]);
$order = $query->fetch();
if (!$order || $order['payment_status'] !== 'paid'
    || ($user['role'] !== 'admin' && (int) $order['user_id'] !== (int) $user['id'])) {
    respond(['exito' => false, 'mensaje' => 'No tienes permiso para enviar el SMS de este pedido.'], 404);
}

$phone = preg_replace('/\D+/', '', (string) $order['customer_phone']) ?: '';
if (strlen($phone) !== 10 || !hash_equals($phone, $submittedPhone)) {
    respond(['exito' => false, 'mensaje' => 'El teléfono no coincide con el registrado en el pedido.'], 422);
}
$sms = send_sms_message_result(
    'Cafecito: Tu pago (#' . $order['id'] . ') por $' . number_format((float) $order['total'], 2, '.', ',')
        . ' fue aprobado. Tu pedido esta en preparacion.',
    $phone
);
respond([
    'exito' => $sms['exito'],
    'mensaje' => $sms['detalle'],
    'detalle' => $sms['respuesta_api'] ?? null,
    'http_status' => $sms['http_status'] ?? null,
]);
