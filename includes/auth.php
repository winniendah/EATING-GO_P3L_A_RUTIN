<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || getenv('EATING_GO_SECURE_COOKIES') === '1',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Menghasilkan URL relatif ke root proyek secara otomatis,
 * aman dipanggil dari root maupun dari subfolder (misal /actions, /admin/users, /pelanggan, /karyawan).
 */
function base_url(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptDir = str_replace('\\', '/', dirname($scriptName));

    // Hapus akhiran subfolder modul untuk mendapatkan root proyek
    $root = preg_replace('#/(actions|admin(?:/(?:users|cafes|reports))?|karyawan|pelanggan)$#', '', $scriptDir);
    $root = rtrim(str_replace('\\', '/', (string) $root), '/');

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

    $userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($userId === false) {
        logout_user();
        header('Location: ' . base_url('login.php'));
        exit;
    }

    global $pdo;
    require_once dirname(__DIR__) . '/config/database.php';

    try {
        $statement = $pdo->prepare(
            'SELECT role, cafe_id
             FROM users
             WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
        $databaseUser = $statement->fetch();
    } catch (PDOException $exception) {
        error_log('Role validation failed: ' . $exception->getMessage());
        throw new RuntimeException('Izin akun tidak dapat diverifikasi.', 0, $exception);
    }

    if ($databaseUser === false) {
        logout_user();
        header('Location: ' . base_url('login.php'));
        exit;
    }

    $_SESSION['user']['role'] = (string) $databaseUser['role'];
    $_SESSION['user']['cafe_id'] = $databaseUser['cafe_id'] !== null
        ? (int) $databaseUser['cafe_id']
        : null;
    $userRole = $_SESSION['user']['role'];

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