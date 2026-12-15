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
    $cafeStatement = $pdo->prepare('SELECT name FROM cafes WHERE id = :id');
    $cafeStatement->execute(['id' => $cafeId]);
    $cafeName = $cafeStatement->fetchColumn();

    if ($cafeName === false) {
        http_response_code(404);
        exit('Kafe yang ditautkan ke akun ini tidak ditemukan.');
    }

    $statement = $pdo->prepare(
        'SELECT id, table_code, capacity
         FROM cafe_tables
         WHERE cafe_id = :cafe_id
         ORDER BY table_code ASC'
    );
    $statement->execute(['cafe_id' => $cafeId]);
    $tables = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Employee seat list query failed: ' . $exception->getMessage());
    throw new RuntimeException('Data meja tidak dapat dimuat.', 0, $exception);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Meja - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>
<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Kelola Meja</h1>
            <p class="page-subtitle"><?= e($cafeName) ?> · Tambah, ubah, atau hapus meja kafe.</p>
        </div>
        <a href="<?= e(base_url('karyawan/index.php')) ?>" class="btn btn-outline">Kembali ke dashboard</a>
    </div>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" role="status"><?= e((string) $flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <form action="<?= e(base_url('actions/seat-process.php')) ?>" method="POST" class="form-card form-filter">
        <h2 class="cafe-title">Tambah meja</h2>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-row">
            <div class="form-group">
                <label for="new_table_code">Kode meja *</label>
                <input id="new_table_code" name="table_code" type="text" maxlength="30" required>
            </div>
            <div class="form-group">
                <label for="new_capacity">Kapasitas *</label>
                <input id="new_capacity" name="capacity" type="number" min="1" max="255" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Tambah meja</button>
    </form>

    <?php if ($tables === []): ?>
        <div class="empty-state"><p>Belum ada meja untuk kafe ini.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th colspan="2">Meja dan kapasitas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tables as $table): ?>
                    <tr>
                        <td colspan="2">
                            <form action="<?= e(base_url('actions/seat-process.php')) ?>" method="POST" class="seat-edit-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="table_id" value="<?= e((string) $table['id']) ?>">
                                <div class="form-group">
                                    <label for="table_code_<?= e((string) $table['id']) ?>">Kode meja</label>
                                    <input id="table_code_<?= e((string) $table['id']) ?>" name="table_code" type="text" maxlength="30" value="<?= e($table['table_code']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="capacity_<?= e((string) $table['id']) ?>">Kapasitas</label>
                                    <input id="capacity_<?= e((string) $table['id']) ?>" name="capacity" type="number" min="1" max="255" value="<?= e((string) $table['capacity']) ?>" required>
                                </div>
                                <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                            </form>
                        </td>
                        <td>
                            <form action="<?= e(base_url('actions/seat-process.php')) ?>" method="POST" class="table-actions" onsubmit="return confirm('Hapus meja <?= e(addslashes($table['table_code'])) ?>?');">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="table_id" value="<?= e((string) $table['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
