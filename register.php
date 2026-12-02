<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$error = $_SESSION['flash_error'] ?? null;
$old = $_SESSION['old_register'] ?? ['name' => '', 'email' => '', 'phone' => ''];
unset($_SESSION['flash_error'], $_SESSION['old_register']);

if (file_exists(__DIR__ . '/includes/navbar.php')) {
    require_once __DIR__ . '/includes/navbar.php';
}
?>

<main class="container py-5" style="max-width: 480px; margin: 2rem auto;">
    <div class="card shadow-sm p-4">
        <h2 class="mb-3">Daftar Akun Pelanggan</h2>
        <p class="text-muted mb-4">Buat akun Eating Go untuk mulai memesan meja kafe favorit Anda.</p>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert" style="color: #842029; background-color: #f8d7da; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(base_url('actions/register-process.php'), ENT_QUOTES, 'UTF-8') ?>" method="POST">
            <div class="mb-3" style="margin-bottom: 12px;">
                <label for="name" class="form-label">Nama Lengkap *</label>
                <input type="text" id="name" name="name" class="form-control" required
                       value="<?= htmlspecialchars((string) $old['name'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="mb-3" style="margin-bottom: 12px;">
                <label for="email" class="form-label">Email *</label>
                <input type="email" id="email" name="email" class="form-control" required
                       value="<?= htmlspecialchars((string) $old['email'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="mb-3" style="margin-bottom: 12px;">
                <label for="phone" class="form-label">Nomor Telepon / WhatsApp</label>
                <input type="text" id="phone" name="phone" class="form-control" placeholder="081234567890"
                       value="<?= htmlspecialchars((string) $old['phone'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="mb-3" style="margin-bottom: 12px;">
                <label for="password" class="form-label">Kata Sandi (Minimal 6 Karakter) *</label>
                <input type="password" id="password" name="password" class="form-control" minlength="6" required>
            </div>

            <div class="mb-3" style="margin-bottom: 16px;">
                <label for="password_confirm" class="form-label">Konfirmasi Kata Sandi *</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary w-100" style="width: 100%; padding: 10px;">Daftar Sekarang</button>
        </form>

        <p class="mt-3 text-center" style="margin-top: 16px; text-align: center;">
            Sudah punya akun? <a href="<?= htmlspecialchars(base_url('login.php'), ENT_QUOTES, 'UTF-8') ?>">Login di sini</a>
        </p>
    </div>
</main>

<?php
if (file_exists(__DIR__ . '/includes/footer.php')) {
    require_once __DIR__ . '/includes/footer.php';
}