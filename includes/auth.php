<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Menghasilkan URL relatif ke root proyek secara otomatis,
 * aman dipanggil dari root maupun dari subfolder (misal /actions, /admin/users, /pelanggan, /karyawan).
 */
function base_url(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptDir = dirname($scriptName);

    // Hapus akhiran subfolder modul untuk mendapatkan root proyek
    $root = preg_replace('#/(actions|admin(?:/users|/cafes)?|karyawan|pelanggan)$#', '', $scriptDir);
    $root = rtrim((string) $root, '/');

    return $root . '/' . ltrim($path, '/');
}

/**
 * Mengecek apakah pengguna sudah login.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user']['logged_in']) && $_SESSION['user']['logged_in'] === true;
}

/**
 * Mengambil array data pengguna yang sedang login (atau null jika belum login).
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Menyimpan data pengguna ke dalam session setelah login berhasil.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'name'      => (string) $user['name'],
        'email'     => (string) $user['email'],
        'role'      => (string) $user['role'], // 'admin' | 'karyawan' | 'pelanggan'
        'cafe_id'   => isset($user['cafe_id']) && $user['cafe_id'] !== null ? (int) $user['cafe_id'] : null,
        'logged_in' => true,
    ];
}

/**
 * Menghapus session pengguna saat logout.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Mewajibkan pengguna sudah login untuk mengakses halaman.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Membatasi akses halaman hanya untuk role tertentu.
 * Contoh: require_role(['admin']); atau require_role(['admin', 'karyawan']);
 */
function require_role(array $allowedRoles): void
{
    require_login();

    $userRole = $_SESSION['user']['role'] ?? '';
    if (!in_array($userRole, $allowedRoles, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>403 Akses Ditolak</title></head><body>';
        echo '<h1>403 - Akses Ditolak</h1>';
        echo '<p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>';
        echo '<a href="' . htmlspecialchars(base_url('index.php'), ENT_QUOTES, 'UTF-8') . '">Kembali ke Beranda</a>';
        echo '</body></html>';
        exit;
    }
}

/**
 * Mengarahkan pengguna ke halaman utama masing-masing setelah login.
 */
function redirect_by_role(string $role): void
{
    $destination = match ($role) {
        'admin'    => 'admin/index.php',
        'karyawan' => 'karyawan/index.php',
        default    => 'pelanggan/index.php',
    };

    header('Location: ' . base_url($destination));
    exit;
}