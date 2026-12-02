<?php

declare(strict_types=1);

function ensure_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return session_status() === PHP_SESSION_ACTIVE
        && !empty($_SESSION['csrf_token'])
        && $token !== null
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function request_string(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    return is_string($value) ? $value : '';
}

function require_employee_cafe_id(PDO $pdo): int
{
    $user = current_user();
    $userId = filter_var($user['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);

    if ($userId === false) {
        http_response_code(403);
        exit('Akun karyawan tidak valid.');
    }

    try {
        $statement = $pdo->prepare(
            'SELECT cafe_id
             FROM users
             WHERE id = :id AND role = :role'
        );
        $statement->execute([
            'id' => $userId,
            'role' => 'karyawan',
        ]);
        $cafeId = $statement->fetchColumn();
    } catch (PDOException $exception) {
        error_log('Employee cafe assignment lookup failed: ' . $exception->getMessage());
        throw new RuntimeException('Penempatan kafe karyawan tidak dapat diverifikasi.', 0, $exception);
    }

    $cafeId = filter_var($cafeId, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($cafeId === false) {
        http_response_code(403);
        exit('Akun karyawan belum ditautkan ke kafe.');
    }

    return $cafeId;
}
