<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';

$databaseConfig = require __DIR__ . '/database.example.php';
$databaseHost = $databaseConfig['host'];
$databasePort = $databaseConfig['port'];
$databaseName = $databaseConfig['name'];
$databaseUser = $databaseConfig['user'];
$databasePassword = $databaseConfig['password'];
$appEnvironment = getenv('EATING_GO_ENV') ?: 'development';

if (
    $appEnvironment === 'production' &&
    ($databaseUser === 'root' || $databasePassword === '')
) {
    throw new RuntimeException('Konfigurasi database produksi harus menggunakan akun non-root dan kata sandi.');
}

$databaseDsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $databaseHost,
    $databasePort,
    $databaseName
);

try {
    $pdo = new PDO($databaseDsn, $databaseUser, $databasePassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    throw new RuntimeException('Koneksi database gagal.', 0, $exception);
}