<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_role(['karyawan']);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

function redirectToCafeProfile(): void
{
    header('Location: ' . base_url('karyawan/cafe-profile.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToCafeProfile();
}

$postedToken = request_string($_POST, 'csrf_token');
if (!verify_csrf_token($postedToken)) {
    $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan coba kembali.';
    redirectToCafeProfile();
}

$cafeId = require_employee_cafe_id($pdo);
$values = [
    'name' => trim(request_string($_POST, 'name')),
    'description' => trim(request_string($_POST, 'description')),
    'address' => trim(request_string($_POST, 'address')),
    'city' => trim(request_string($_POST, 'city')),
    'phone' => trim(request_string($_POST, 'phone')),
    'opening_time' => trim(request_string($_POST, 'opening_time')),
    'closing_time' => trim(request_string($_POST, 'closing_time')),
    'image_url' => trim(request_string($_POST, 'image_url')),
];

if ($values['name'] === '' || mb_strlen($values['name']) > 150) {
    $_SESSION['flash_error'] = 'Nama kafe wajib diisi dan maksimal 150 karakter.';
    redirectToCafeProfile();
}
if ($values['address'] === '' || mb_strlen($values['address']) > 255) {
    $_SESSION['flash_error'] = 'Alamat kafe wajib diisi dan maksimal 255 karakter.';
    redirectToCafeProfile();
}
if ($values['city'] === '' || mb_strlen($values['city']) > 100) {
    $_SESSION['flash_error'] = 'Kota wajib diisi dan maksimal 100 karakter.';
    redirectToCafeProfile();
}
if ($values['phone'] !== '' && mb_strlen($values['phone']) > 20) {
    $_SESSION['flash_error'] = 'Nomor telepon maksimal 20 karakter.';
    redirectToCafeProfile();
}
if (mb_strlen($values['description']) > 65535) {
    $_SESSION['flash_error'] = 'Deskripsi kafe terlalu panjang.';
    redirectToCafeProfile();
}
if (mb_strlen($values['image_url']) > 500) {
    $_SESSION['flash_error'] = 'URL foto maksimal 500 karakter.';
    redirectToCafeProfile();
}
if (
    $values['image_url'] !== '' &&
    (
        (preg_match('/^https?:\/\//i', $values['image_url']) && filter_var($values['image_url'], FILTER_VALIDATE_URL) === false) ||
        (!preg_match('/^https?:\/\//i', $values['image_url']) &&
            !preg_match('#^assets/uploads/cafes/[A-Za-z0-9_.-]+$#D', $values['image_url']))
    )
) {
    $_SESSION['flash_error'] = 'URL foto harus berupa URL HTTP(S) atau path foto kafe lokal yang valid.';
    redirectToCafeProfile();
}

$validTimePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';
if (
    !preg_match($validTimePattern, $values['opening_time']) ||
    !preg_match($validTimePattern, $values['closing_time']) ||
    $values['closing_time'] <= $values['opening_time']
) {
    $_SESSION['flash_error'] = 'Jam operasional tidak valid. Jam tutup harus setelah jam buka.';
    redirectToCafeProfile();
}

try {
    $cafeStatement = $pdo->prepare('SELECT id FROM cafes WHERE id = :id');
    $cafeStatement->execute(['id' => $cafeId]);
    if ($cafeStatement->fetchColumn() === false) {
        $_SESSION['flash_error'] = 'Kafe yang terhubung ke akun Anda tidak ditemukan.';
        redirectToCafeProfile();
    }

    $statement = $pdo->prepare(
        'UPDATE cafes
         SET name = :name,
             description = :description,
             address = :address,
             city = :city,
             phone = :phone,
             opening_time = :opening_time,
             closing_time = :closing_time,
             image_url = :image_url
         WHERE id = :id'
    );
    $statement->execute([
        'name' => $values['name'],
        'description' => $values['description'] === '' ? null : $values['description'],
        'address' => $values['address'],
        'city' => $values['city'],
        'phone' => $values['phone'] === '' ? null : $values['phone'],
        'opening_time' => $values['opening_time'],
        'closing_time' => $values['closing_time'],
        'image_url' => $values['image_url'] === '' ? null : $values['image_url'],
        'id' => $cafeId,
    ]);

    $_SESSION['flash_success'] = 'Profil kafe berhasil diperbarui.';
} catch (PDOException $exception) {
    error_log('Update employee cafe profile failed: ' . $exception->getMessage());
    $_SESSION['flash_error'] = 'Profil kafe gagal diperbarui. Silakan coba kembali.';
}

redirectToCafeProfile();
