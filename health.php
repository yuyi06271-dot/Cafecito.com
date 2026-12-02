<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/config.php';
    database()->query('SELECT 1');
    echo json_encode(['ok' => true], JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Cafecito health check failed: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Servicio o base de datos no disponible.'], JSON_UNESCAPED_UNICODE);
}
