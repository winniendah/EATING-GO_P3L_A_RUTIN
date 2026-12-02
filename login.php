<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$error = $_SESSION['flash_error'] ?? null;
$success = $_SESSION['flash_success'] ?? null;
$oldEmail = $_SESSION['old_login_email'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['old_login_email']);

if (file_exists(__DIR__ . '/includes/navbar.php')) {
    require_once __DIR__ . '/includes/navbar.php';
}
?>

<main class="container py-5" style="max-width: 450px; margin: 2rem auto;">
    <div class="card shadow-sm p-4">
        <h2 class="mb-3">Login Eating Go</h2>
        <p class="text-muted mb-4">Masuk menggunakan akun Anda untuk melanjutkan.</p>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert" style="color: #842029; background-color: #f8d7da; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== null): ?>
            <div class="alert alert-success" role="alert" style="color: #0f5132; background-color: #d1e7dd; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(base_url('actions/login-process.php'), ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <div class="mb-3" style="margin-bottom: 12px;">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" required autofocus
                       value="<?= htmlspecialchars((string) $oldEmail, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="mb-3" style="margin-bottom: 16px;">
                <label for="password" class="form-label">Kata Sandi</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary w-100" style="width: 100%; padding: 10px;">Masuk</button>
        </form>

        <p class="mt-3 text-center" style="margin-top: 16px; text-align: center;">
            Belum punya akun? <a href="<?= htmlspecialchars(base_url('register.php'), ENT_QUOTES, 'UTF-8') ?>">Daftar sebagai Pelanggan</a>
        </p>
    </div>
</main>

<?php
if (file_exists(__DIR__ . '/includes/footer.php')) {
    require_once __DIR__ . '/includes/footer.php';
}