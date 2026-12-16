<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$error = $_SESSION['flash_error'] ?? null;
$success = $_SESSION['flash_success'] ?? null;
$oldEmail = $_SESSION['old_login_email'] ?? '';
$csrfToken = ensure_csrf_token();
$styleVersion = (string) filemtime(__DIR__ . '/assets/css/style.css');
unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['old_login_email']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Eating Go</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/css/style.css?v=' . $styleVersion), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<main class="container login-layout">
    <aside class="login-intro" aria-label="Tentang Eating Go">
        <p class="login-kicker">Temukan tempat favoritmu</p>
        <div class="login-illustration" aria-hidden="true">
            <span class="login-orbit login-orbit-one"></span>
            <span class="login-orbit login-orbit-two"></span>
            <span class="login-cup">☕</span>
            <span class="login-spark login-spark-one">✦</span>
            <span class="login-spark login-spark-two">✦</span>
        </div>
        <h1 class="login-heading">Waktu berkualitas <span>dimulai dari meja yang tepat.</span></h1>
        <p class="login-description">Jelajahi kafe, pilih jadwal, dan atur reservasi dengan mudah dalam satu tempat.</p>
        <ul class="login-benefits">
            <li>Temukan kafe sesuai suasana</li>
            <li>Pesan meja tanpa antre</li>
            <li>Pantau reservasi kapan saja</li>
        </ul>
    </aside>

    <section class="auth-card login-card" aria-labelledby="login-title">
        <p class="login-card-eyebrow">Akun Eating Go</p>
        <h2 id="login-title" class="auth-title">Selamat datang kembali</h2>
        <p class="auth-copy">Masuk untuk melanjutkan ke akun Anda.</p>
        <p class="auth-helper">Lupa kata sandi? Hubungi administrator untuk mengatur ulang kata sandi akun.</p>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== null): ?>
            <div class="alert alert-success" role="status">
                <?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(base_url('actions/login-process.php'), ENT_QUOTES, 'UTF-8') ?>" method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="191" autocomplete="email" required
                       value="<?= htmlspecialchars((string) $oldEmail, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>

        <p class="auth-footer">
            Belum punya akun? <a href="<?= htmlspecialchars(base_url('register.php'), ENT_QUOTES, 'UTF-8') ?>">Daftar sebagai Pelanggan</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
