<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
} elseif (file_exists(__DIR__ . '/../includes/database.php')) {
    require_once __DIR__ . '/../includes/database.php';
} else {
    require_once __DIR__ . '/../db.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('login.php'));
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

$_SESSION['old_login_email'] = $email;

if ($email === '' || $password === '') {
    $_SESSION['flash_error'] = 'Email dan kata sandi wajib diisi.';
    header('Location: ' . base_url('login.php'));
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, cafe_id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        $_SESSION['flash_error'] = 'Email atau kata sandi salah.';
        header('Location: ' . base_url('login.php'));
        exit;
    }

    unset($_SESSION['old_login_email']);
    login_user($user);
    redirect_by_role((string) $user['role']);
} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Terjadi kesalahan sistem saat login.';
    header('Location: ' . base_url('login.php'));
    exit;
}