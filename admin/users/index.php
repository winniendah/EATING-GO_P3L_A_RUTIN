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
    $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $page = $page === false ? 1 : $page;
    $pageSize = 25;
    $totalPages = max(1, (int) ceil($totalUsers / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;
    $stmt = $pdo->prepare(
        'SELECT u.id, u.name, u.email, u.phone, u.role, u.cafe_id, c.name AS cafe_name
         FROM users u
         LEFT JOIN cafes c ON u.cafe_id = c.id
         ORDER BY FIELD(u.role, "admin", "karyawan", "pelanggan"), u.name ASC
         LIMIT :page_size OFFSET :offset'
    );
    $stmt->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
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
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Role</th>
                        <th>Penempatan Kafe</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?= e($u['name']) ?></strong></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['phone'] ?: '-') ?></td>
                            <td><span class="status-badge"><?= e(ucfirst($u['role'])) ?></span></td>
                            <td><?= e($u['cafe_name'] ?: '-') ?></td>
                            <td>
                                <div class="table-actions">
                                <a href="<?= e(base_url('admin/users/edit.php')) ?>?id=<?= e((string) $u['id']) ?>" class="btn btn-outline btn-sm">
                                    ✏️ Edit
                                </a>

                                <?php if ((int) $u['id'] !== (int) ($currentUser['id'] ?? 0)): ?>
                                    <form action="<?= e(base_url('admin/users/delete.php')) ?>" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus akun <?= e(addslashes($u['name'])) ?>?');">
                                        <input type="hidden" name="id" value="<?= e((string) $u['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">🗑️ Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-sm"
                                        disabled
                                        title="Anda tidak dapat menghapus akun yang sedang login."
                                        aria-label="Hapus akun sendiri tidak tersedia"
                                    >🗑️ Hapus</button>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="form-actions pagination" aria-label="Navigasi halaman akun">
                <?php if ($page > 1): ?>
                    <a class="btn btn-outline" href="<?= e(base_url('admin/users/index.php')) ?>?page=<?= e((string) ($page - 1)) ?>">Sebelumnya</a>
                <?php endif; ?>
                <span>Halaman <?= e((string) $page) ?> dari <?= e((string) $totalPages) ?> (<?= e((string) $totalUsers) ?> akun)</span>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-outline" href="<?= e(base_url('admin/users/index.php')) ?>?page=<?= e((string) ($page + 1)) ?>">Berikutnya</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>

</main>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>

</body>
</html>