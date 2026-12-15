<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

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

if (!verify_csrf_token(request_string($_POST, 'csrf_token'))) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    header('Location: ' . base_url('login.php'));
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$email = strtolower($email);

$_SESSION['old_login_email'] = $email;

if (
    $email === '' ||
    $password === '' ||
    mb_strlen($email) > 191 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    $_SESSION['flash_error'] = 'Email dan kata sandi wajib diisi.';
    header('Location: ' . base_url('login.php'));
    exit;
}

try {
    $emailHash = hash('sha256', $email);
    $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $pdo->exec(
        'DELETE FROM login_attempts
         WHERE window_started_at < UTC_TIMESTAMP() - INTERVAL 1 DAY'
    );
    $rateLimitStatement = $pdo->prepare(
        'SELECT attempt_count, window_started_at, locked_until, UTC_TIMESTAMP() AS now_utc
         FROM login_attempts
         WHERE email_hash = :email_hash AND ip_hash = :ip_hash'
    );
    $rateLimitStatement->execute([
        'email_hash' => $emailHash,
        'ip_hash' => $ipHash,
    ]);
    $rateLimit = $rateLimitStatement->fetch();
    if (
        $rateLimit !== false &&
        $rateLimit['locked_until'] !== null &&
        strtotime($rateLimit['locked_until'] . ' UTC') > strtotime($rateLimit['now_utc'] . ' UTC')
    ) {
        $_SESSION['flash_error'] = 'Email atau kata sandi salah. Silakan coba lagi setelah beberapa menit.';
        header('Location: ' . base_url('login.php'));
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, cafe_id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        $pdo->beginTransaction();
        $lockStatement = $pdo->prepare(
            'INSERT INTO login_attempts (email_hash, ip_hash, attempt_count, window_started_at)
             VALUES (:email_hash, :ip_hash, 0, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE attempt_count = attempt_count'
        );
        $lockStatement->execute([
            'email_hash' => $emailHash,
            'ip_hash' => $ipHash,
        ]);
        $lockStatement = $pdo->prepare(
            'SELECT attempt_count, window_started_at
             FROM login_attempts
             WHERE email_hash = :email_hash AND ip_hash = :ip_hash
             FOR UPDATE'
        );
        $lockStatement->execute([
            'email_hash' => $emailHash,
            'ip_hash' => $ipHash,
        ]);
        $attempt = $lockStatement->fetch();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $windowStarted = new DateTimeImmutable($attempt['window_started_at'], new DateTimeZone('UTC'));
        $attemptCount = $windowStarted < $now->modify('-15 minutes')
            ? 1
            : (int) $attempt['attempt_count'] + 1;
        $lockedUntil = $attemptCount >= 5
            ? $now->modify('+15 minutes')->format('Y-m-d H:i:s')
            : null;
        $updateAttempts = $pdo->prepare(
            'UPDATE login_attempts
             SET attempt_count = :attempt_count,
                 window_started_at = :window_started_at,
                 locked_until = :locked_until
             WHERE email_hash = :email_hash AND ip_hash = :ip_hash'
        );
        $updateAttempts->execute([
            'attempt_count' => $attemptCount,
            'window_started_at' => $attemptCount === 1
                ? $now->format('Y-m-d H:i:s')
                : $attempt['window_started_at'],
            'locked_until' => $lockedUntil,
            'email_hash' => $emailHash,
            'ip_hash' => $ipHash,
        ]);
        $pdo->commit();

        $_SESSION['flash_error'] = 'Email atau kata sandi salah.';
        header('Location: ' . base_url('login.php'));
        exit;
    }

    $clearAttempts = $pdo->prepare(
        'DELETE FROM login_attempts WHERE email_hash = :email_hash AND ip_hash = :ip_hash'
    );
    $clearAttempts->execute([
        'email_hash' => $emailHash,
        'ip_hash' => $ipHash,
    ]);
    unset($_SESSION['old_login_email']);
    login_user($user);
    redirect_by_role((string) $user['role']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Login error: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Terjadi kesalahan sistem saat login.';
    header('Location: ' . base_url('login.php'));
    exit;
}