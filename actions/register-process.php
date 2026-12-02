<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

function redirectToRegister(): void
{
    header('Location: ' . base_url('register.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToRegister();
}

if (!verify_csrf_token(request_string($_POST, 'csrf_token'))) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    redirectToRegister();
}

$name = trim(request_string($_POST, 'name'));
$email = strtolower(trim(request_string($_POST, 'email')));
$phone = trim(request_string($_POST, 'phone'));
$password = request_string($_POST, 'password');
$passwordConfirm = request_string($_POST, 'password_confirm');
$_SESSION['old_register'] = [
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
];

$errors = [];
if ($name === '' || mb_strlen($name) > 150) {
    $errors[] = 'Nama wajib diisi dan maksimal 150 karakter.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
    $errors[] = 'Alamat email tidak valid atau terlalu panjang.';
}
if ($phone !== '' && mb_strlen($phone) > 20) {
    $errors[] = 'Nomor telepon maksimal 20 karakter.';
}
if (strlen($password) < 8) {
    $errors[] = 'Kata sandi minimal 8 karakter.';
}
if (!hash_equals($password, $passwordConfirm)) {
    $errors[] = 'Konfirmasi kata sandi tidak cocok.';
}

if ($errors !== []) {
    $_SESSION['flash_error'] = implode(' ', $errors);
    redirectToRegister();
}

try {
    $statement = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, phone, role)
         VALUES (:name, :email, :password_hash, :phone, :role)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'phone' => $phone === '' ? null : $phone,
        'role' => 'pelanggan',
    ]);

    unset($_SESSION['old_register']);
    $_SESSION['flash_success'] = 'Pendaftaran berhasil. Silakan masuk menggunakan akun Anda.';
    header('Location: ' . base_url('login.php'));
    exit;
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        $_SESSION['flash_error'] = 'Alamat email tersebut sudah terdaftar.';
    } else {
        error_log('Customer registration failed: ' . $exception->getMessage());
        $_SESSION['flash_error'] = 'Pendaftaran gagal. Silakan coba kembali.';
    }

    redirectToRegister();
}
