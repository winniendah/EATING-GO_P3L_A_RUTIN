<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_role(['karyawan']);
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$cafeId = require_employee_cafe_id($pdo);
$csrfToken = ensure_csrf_token();
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

try {
    $statement = $pdo->prepare(
        'SELECT name, description, address, city, phone, opening_time, closing_time, image_url
         FROM cafes
         WHERE id = :id'
    );
    $statement->execute(['id' => $cafeId]);
    $cafe = $statement->fetch();
} catch (PDOException $exception) {
    error_log('Employee cafe profile query failed: ' . $exception->getMessage());
    throw new RuntimeException('Profil kafe tidak dapat dimuat.', 0, $exception);
}

if ($cafe === false) {
    http_response_code(404);
    exit('Kafe yang ditautkan ke akun ini tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Kafe - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>
<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Profil Kafe</h1>
            <p class="page-subtitle">Perbarui informasi kafe yang terhubung dengan akun Anda.</p>
        </div>
        <a href="<?= e(base_url('karyawan/index.php')) ?>" class="btn btn-outline">Kembali ke dashboard</a>
    </div>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" role="status"><?= e((string) $flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <form action="<?= e(base_url('actions/cafe-process.php')) ?>" method="POST" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="form-group">
            <label for="name">Nama kafe *</label>
            <input id="name" name="name" type="text" maxlength="150" value="<?= e($cafe['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Deskripsi</label>
            <textarea id="description" name="description" rows="4" maxlength="65535"><?= e($cafe['description']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="image_url">URL foto kafe (opsional)</label>
            <input id="image_url" name="image_url" type="text" maxlength="500" value="<?= e($cafe['image_url']) ?>" placeholder="https://... atau assets/uploads/cafes/nama-file.jpg">
        </div>
        <div class="form-group">
            <label for="address">Alamat *</label>
            <textarea id="address" name="address" rows="2" maxlength="255" required><?= e($cafe['address']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="city">Kota *</label>
                <input id="city" name="city" type="text" maxlength="100" value="<?= e($cafe['city']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Telepon</label>
                <input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($cafe['phone']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="opening_time">Jam buka *</label>
                <input id="opening_time" name="opening_time" type="time" value="<?= e(substr($cafe['opening_time'], 0, 5)) ?>" required>
            </div>
            <div class="form-group">
                <label for="closing_time">Jam tutup *</label>
                <input id="closing_time" name="closing_time" type="time" value="<?= e(substr($cafe['closing_time'], 0, 5)) ?>" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan profil</button>
        </div>
    </form>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
