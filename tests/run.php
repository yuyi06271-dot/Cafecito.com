<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../order_pricing.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$tests = 0;
$assertPhone = static function (string $input, ?string $expected) use (&$tests): void {
    check(normalize_mexican_phone($input) === $expected, 'Normalización telefónica incorrecta: ' . $input);
    $tests++;
};

$assertPhone('5512345678', '5512345678');
$assertPhone('+52 55 1234 5678', '5512345678');
$assertPhone('(55) 1234-5678', '5512345678');
$assertPhone('551234567', null);
$assertPhone('1234567890123', null);

$firstCart = [
    ['id' => 12, 'quantity' => 2, 'size' => 'medium', 'option_ids' => [8, 3]],
    ['id' => 4, 'quantity' => 1, 'size' => null, 'option_ids' => []],
];
$sameCartDifferentOrder = [
    ['id' => 4, 'quantity' => 1, 'size' => null, 'option_ids' => []],
    ['id' => 12, 'quantity' => 2, 'size' => 'medium', 'option_ids' => [3, 8]],
];
$tests++;
check(order_cart_hash($firstCart) === order_cart_hash($sameCartDifferentOrder), 'El hash del carrito debe ser independiente del orden.');
$tests++;
check(order_cart_hash($firstCart) !== order_cart_hash([['id' => 12, 'quantity' => 1, 'size' => 'medium', 'option_ids' => [3, 8]]]), 'El hash debe cambiar cuando cambian cantidades o productos.');
$tests++;
check(order_cart_hash('carrito inválido') === '', 'Un carrito inválido debe producir un hash vacío.');

fwrite(STDOUT, "OK: {$tests} comprobaciones.\n");
