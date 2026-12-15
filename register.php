<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$error = $_SESSION['flash_error'] ?? null;
$csrfToken = ensure_csrf_token();
$old = $_SESSION['old_register'] ?? ['name' => '', 'email' => '', 'phone' => ''];
unset($_SESSION['flash_error'], $_SESSION['old_register']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Eating Go</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(base_url('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<main class="container auth-layout">
    <section class="auth-card" aria-labelledby="register-title">
        <h1 id="register-title" class="auth-title">Buat akun pelanggan</h1>
        <p class="auth-copy">Daftar untuk mulai memesan meja di kafe favorit Anda.</p>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(base_url('actions/register-process.php'), ENT_QUOTES, 'UTF-8') ?>" method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="name" class="form-label">Nama Lengkap *</label>
                <input type="text" id="name" name="name" class="form-control" maxlength="150" autocomplete="name" required
                       value="<?= htmlspecialchars((string) $old['name'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email *</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="191" autocomplete="email" required
                       value="<?= htmlspecialchars((string) $old['email'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="phone" class="form-label">Nomor Telepon / WhatsApp</label>
                <input type="text" id="phone" name="phone" class="form-control" maxlength="20" autocomplete="tel" placeholder="081234567890"
                       value="<?= htmlspecialchars((string) $old['phone'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi (Minimal 8 Karakter) *</label>
                <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
            </div>

            <div class="form-group">
                <label for="password_confirm" class="form-label">Konfirmasi Kata Sandi *</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
        </form>

        <p class="auth-footer">
            Sudah punya akun? <a href="<?= htmlspecialchars(base_url('login.php'), ENT_QUOTES, 'UTF-8') ?>">Login di sini</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
