<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/config.php';

$role = $argv[1] ?? '';
$email = strtolower(trim($argv[2] ?? ''));
$name = trim($argv[3] ?? '');
$positions = [
    'admin' => 'Administrador',
    'cajero' => 'Cajero',
    'barista' => 'Barista',
    'cocinero' => 'Cocinero',
    'vendedor' => 'Vendedor',
    'encargado' => 'Encargado',
];
if (!array_key_exists($role, $positions) || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || $name === '' || strlen($name) > 100) {
    fwrite(STDERR, "Uso: php create_staff.php <admin|cajero|barista|cocinero|vendedor|encargado> <correo> <nombre>\n");
    exit(1);
}

$password = getenv('CAFECITO_STAFF_PASSWORD');
if (!is_string($password) || strlen($password) < 10 || strlen($password) > 72) {
    fwrite(STDERR, "Configura CAFECITO_STAFF_PASSWORD con una contraseña de 10 a 72 bytes usando el bloque seguro de README.md.\n");
    exit(1);
}

try {
    $pdo = database();
    $pdo->beginTransaction();
    $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    $userId = (int) $pdo->lastInsertId();
    $profile = $pdo->prepare(
        'INSERT INTO staff_profiles (user_id, position, employment_status) VALUES (?, ?, ?)'
    );
    $profile->execute([$userId, $positions[$role], 'active']);
    $pdo->commit();
    fwrite(STDOUT, "Cuenta de {$role} creada para {$email}.\n");
} catch (PDOException $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error->getCode() === '23000') {
        fwrite(STDERR, "Ya existe una cuenta con ese correo.\n");
        exit(1);
    }
    fwrite(STDERR, "No se pudo crear la cuenta. Verifica MySQL y la configuración de base de datos.\n");
    error_log('Cafecito staff setup error: ' . $error->getMessage());
    exit(1);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "No se pudo crear la cuenta. Verifica MySQL y la configuración de base de datos.\n");
    error_log('Cafecito staff setup error: ' . $error->getMessage());
    exit(1);
}
