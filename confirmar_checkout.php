<?php
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
$sessionId = trim($_GET['session_id'] ?? $_POST['session_id'] ?? '');
if (!$sessionId) { http_response_code(400); echo json_encode(['error'=>'Falta session_id.']); exit; }
$secret = getenv('STRIPE_SECRET_KEY') ?: getenv('CAFECITO_STRIPE_SECRET_KEY');
if (!$secret) { http_response_code(500); echo json_encode(['error'=>'Configura STRIPE_SECRET_KEY.']); exit; }
$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId));
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$secret]]);
$res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
$data = json_decode($res, true);
if ($code >= 400) { http_response_code(500); echo json_encode(['error'=>$data['error']['message'] ?? 'Error consultando sesión.']); exit; }
$paid = ($data['payment_status'] ?? '') === 'paid';
echo json_encode(['paid'=>$paid, 'session_id'=>$sessionId, 'amount_total'=>$data['amount_total'] ?? null, 'currency'=>$data['currency'] ?? null]);
