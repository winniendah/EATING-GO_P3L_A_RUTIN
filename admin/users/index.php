<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['admin']);

require_once dirname(__DIR__, 2) . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

try {
    $stmt = $pdo->query(
        'SELECT u.id, u.name, u.email, u.phone, u.role, u.cafe_id, c.name AS cafe_name
         FROM users u
         LEFT JOIN cafes c ON u.cafe_id = c.id
         ORDER BY FIELD(u.role, "admin", "karyawan", "pelanggan"), u.name ASC'
    );
    $users = $stmt->fetchAll();
} catch (PDOException $exception) {
    error_log('User list query failed: ' . $exception->getMessage());
    throw new RuntimeException('Data pengguna tidak dapat dimuat.', 0, $exception);
}

$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun Pengguna - Eating Go</title>
    <link rel="stylesheet" href="<?= e(function_exists('appUrl') ? appUrl('assets/css/style.css') : base_url('assets/css/style.css')) ?>">
</head>
<body>

<?php require_once dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

<main class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">Kelola Akun Pengguna</h1>
            <p class="page-subtitle">Atur akun Admin, Karyawan Kafe, dan Pelanggan Eating Go</p>
        </div>
        <div>
            <a href="<?= e(base_url('admin/users/create.php')) ?>" class="btn btn-primary">
                + Tambah Akun
            </a>
        </div>
    </div>

    <?php if (isset($_GET['created']) && $_GET['created'] === '1'): ?>
        <div class="alert alert-success" role="status">✓ Akun pengguna berhasil ditambahkan!</div>
    <?php endif; ?>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
        <div class="alert alert-success" role="status">✓ Data pengguna berhasil diperbarui!</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
        <div class="alert alert-success" role="status">✓ Akun pengguna berhasil dihapus!</div>
    <?php endif; ?>

    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e($flashError) ?></div>
    <?php endif; ?>

    <?php if ($users === []): ?>
        <div class="empty-state">
            <p>Belum ada data pengguna.</p>
            <a href="<?= e(base_url('admin/users/create.php')) ?>" class="btn btn-primary">+ Tambah Akun Pertama</a>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto; background: #fff; border-radius: 12px; padding: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 2px solid #eee;">
                        <th style="padding: 12px;">Nama</th>
                        <th style="padding: 12px;">Email</th>
                        <th style="padding: 12px;">Telepon</th>
                        <th style="padding: 12px;">Role</th>
                        <th style="padding: 12px;">Penempatan Kafe</th>
                        <th style="padding: 12px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 12px; font-weight: 600;"><?= e($u['name']) ?></td>
                            <td style="padding: 12px;"><?= e($u['email']) ?></td>
                            <td style="padding: 12px;"><?= e($u['phone'] ?: '-') ?></td>
                            <td style="padding: 12px; text-transform: capitalize;"><?= e($u['role']) ?></td>
                            <td style="padding: 12px;"><?= e($u['cafe_name'] ?: '-') ?></td>
                            <td style="padding: 12px; display: flex; gap: 8px; align-items: center;">
                                <a href="<?= e(base_url('admin/users/edit.php')) ?>?id=<?= e((string) $u['id']) ?>" class="btn btn-outline btn-sm">
                                    ✏️ Edit
                                </a>

                                <?php if ((int) $u['id'] !== (int) ($currentUser['id'] ?? 0)): ?>
                                    <form action="<?= e(base_url('admin/users/delete.php')) ?>" method="POST" style="margin: 0;"
                                          onsubmit="return confirm('Yakin ingin menghapus akun <?= e(addslashes($u['name'])) ?>?');">
                                        <input type="hidden" name="id" value="<?= e((string) $u['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">🗑️ Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</main>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>

</body>
</html>