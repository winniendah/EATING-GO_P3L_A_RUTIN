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
$statuses = ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'];
$statusFilter = trim(request_string($_GET, 'status'));
if (!in_array($statusFilter, $statuses, true)) {
    $statusFilter = '';
}
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$page = $page === false ? 1 : $page;
$pageSize = 25;

$where = ['ct.cafe_id = :cafe_id'];
$parameters = ['cafe_id' => $cafeId];
if ($statusFilter !== '') {
    $where[] = 'r.status = :status';
    $parameters['status'] = $statusFilter;
}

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
        'SELECT r.id, r.reservation_date, r.start_time, r.end_time,
                r.guest_count, r.status, r.notes,
                u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                ct.table_code
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         INNER JOIN users u ON u.id = r.user_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY FIELD(r.status, \'menunggu\', \'dikonfirmasi\', \'selesai\', \'dibatalkan\'),
                  r.reservation_date ASC, r.start_time ASC, r.id ASC
         LIMIT :page_size OFFSET :offset'
    );
    $countStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         WHERE ' . implode(' AND ', $where)
    );
    $countStatement->execute($parameters);
    $totalReservations = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalReservations / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;
    foreach ($parameters as $key => $value) {
        $statement->bindValue(':' . $key, $value);
    }
    $statement->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    $reservations = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Employee reservation list query failed: ' . $exception->getMessage());
    throw new RuntimeException('Daftar reservasi tidak dapat dimuat.', 0, $exception);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservasi Kafe - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>
<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Reservasi Kafe</h1>
            <p class="page-subtitle"><?= e($cafeName) ?> · Tinjau reservasi dan perbarui statusnya.</p>
        </div>
        <a href="<?= e(base_url('karyawan/index.php')) ?>" class="btn btn-outline">Kembali ke dashboard</a>
    </div>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" role="status"><?= e((string) $flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <form action="<?= e(base_url('karyawan/booking-list.php')) ?>" method="GET" class="form-card form-filter">
        <div class="form-row form-row-filter">
            <div class="form-group">
                <label for="status">Filter status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-outline">Terapkan filter</button>
        </div>
    </form>

    <?php if ($reservations === []): ?>
        <div class="empty-state"><p>Tidak ada reservasi untuk filter ini.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Meja / Jadwal</th>
                        <th>Tamu / Catatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td>
                            <strong><?= e($reservation['customer_name']) ?></strong><br>
                            <small><?= e($reservation['customer_email']) ?></small>
                            <?php if (!empty($reservation['customer_phone'])): ?><br><small><?= e($reservation['customer_phone']) ?></small><?php endif; ?>
                        </td>
                        <td>
                            <?= e($reservation['table_code']) ?><br>
                            <?= e(date('d-m-Y', strtotime($reservation['reservation_date']))) ?><br>
                            <?= e(substr($reservation['start_time'], 0, 5)) ?>–<?= e(substr($reservation['end_time'], 0, 5)) ?>
                        </td>
                        <td>
                            <?= e((string) $reservation['guest_count']) ?> orang
                            <?php if (!empty($reservation['notes'])): ?><br><small><?= e($reservation['notes']) ?></small><?php endif; ?>
                        </td>
                        <td><span class="status-badge status-<?= e($reservation['status']) ?>"><?= e(ucfirst($reservation['status'])) ?></span></td>
                        <td>
                            <?php if (in_array($reservation['status'], ['menunggu', 'dikonfirmasi'], true)): ?>
                                <div class="table-actions">
                                    <?php if ($reservation['status'] === 'menunggu'): ?>
                                        <form action="<?= e(base_url('karyawan/booking-status.php')) ?>" method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="reservation_id" value="<?= e((string) $reservation['id']) ?>">
                                            <input type="hidden" name="status" value="dikonfirmasi">
                                            <button type="submit" class="btn btn-primary btn-sm">Konfirmasi</button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= e(base_url('karyawan/booking-status.php')) ?>" method="POST">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="reservation_id" value="<?= e((string) $reservation['id']) ?>">
                                            <input type="hidden" name="status" value="selesai">
                                            <button type="submit" class="btn btn-outline btn-sm">Tandai selesai</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= e(base_url('karyawan/booking-status.php')) ?>" method="POST" onsubmit="return confirm('Batalkan reservasi ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="reservation_id" value="<?= e((string) $reservation['id']) ?>">
                                        <input type="hidden" name="status" value="dibatalkan">
                                        <button type="submit" class="btn btn-danger btn-sm"><?= $reservation['status'] === 'menunggu' ? 'Tolak' : 'Batalkan' ?></button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav class="form-actions pagination" aria-label="Navigasi halaman reservasi">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline" href="<?= e(base_url('karyawan/booking-list.php')) ?>?<?= e(http_build_query(['status' => $statusFilter, 'page' => $page - 1])) ?>">Sebelumnya</a>
            <?php endif; ?>
            <span>Halaman <?= e((string) $page) ?> dari <?= e((string) $totalPages) ?> (<?= e((string) $totalReservations) ?> reservasi)</span>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-outline" href="<?= e(base_url('karyawan/booking-list.php')) ?>?<?= e(http_build_query(['status' => $statusFilter, 'page' => $page + 1])) ?>">Berikutnya</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
