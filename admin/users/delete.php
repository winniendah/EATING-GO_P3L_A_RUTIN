<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['admin']);

require_once dirname(__DIR__, 2) . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

$token = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['flash_error'] = 'Token keamanan tidak valid.';
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

$idParam = (string) ($_POST['id'] ?? '');
if ($idParam === '' || !ctype_digit($idParam)) {
    $_SESSION['flash_error'] = 'ID pengguna tidak valid.';
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

$targetUserId = (int) $idParam;
$currentUser = current_user();

if ($targetUserId === (int) ($currentUser['id'] ?? 0)) {
    $_SESSION['flash_error'] = 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.';
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

try {
    $deleteStmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $deleteStmt->execute(['id' => $targetUserId]);

    header('Location: ' . base_url('admin/users/index.php?deleted=1'));
    exit;
} catch (PDOException $exception) {
    error_log('Delete user failed: ' . $exception->getMessage());
    $_SESSION['flash_error'] = 'Akun tidak dapat dihapus karena masih memiliki data reservasi terkait.';
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}