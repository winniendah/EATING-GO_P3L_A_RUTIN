<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_role(['admin']);
require_once dirname(__DIR__) . '/config/database.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

try {
    $cafeCounts = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = \'aktif\'), 0) AS active,
            COALESCE(SUM(status = \'nonaktif\'), 0) AS inactive
         FROM cafes'
    )->fetch();

    $userCounts = $pdo->query(
        'SELECT
            COALESCE(SUM(role = \'pelanggan\'), 0) AS customers,
            COALESCE(SUM(role = \'karyawan\'), 0) AS employees,
            COALESCE(SUM(role = \'admin\'), 0) AS admins
         FROM users'
    )->fetch();

    $reservationCounts = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = \'menunggu\'), 0) AS pending,
            COALESCE(SUM(status = \'dikonfirmasi\'), 0) AS confirmed,
            COALESCE(SUM(status = \'selesai\'), 0) AS completed,
            COALESCE(SUM(status = \'dibatalkan\'), 0) AS cancelled
         FROM reservations'
    )->fetch();

    $recentStatement = $pdo->query(
        'SELECT r.id, r.reservation_date, r.start_time, r.status,
                c.name AS cafe_name, u.name AS customer_name, ct.table_code
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         INNER JOIN cafes c ON c.id = ct.cafe_id
         INNER JOIN users u ON u.id = r.user_id
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 8'
    );
    $recentReservations = $recentStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Admin dashboard query failed: ' . $exception->getMessage());
    throw new RuntimeException('Data dashboard admin tidak dapat dimuat.', 0, $exception);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>
<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard Admin</h1>
            <p class="page-subtitle">Ringkasan operasional platform Eating Go.</p>
        </div>
        <a href="<?= e(base_url('admin/reports/bookings.php')) ?>" class="btn btn-primary">Lihat laporan reservasi</a>
    </div>

    <section class="summary-grid" aria-label="Ringkasan aplikasi">
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $cafeCounts['total']) ?> kafe</h2><p class="cafe-desc"><?= e((string) $cafeCounts['active']) ?> aktif · <?= e((string) $cafeCounts['inactive']) ?> nonaktif</p><a href="<?= e(base_url('admin/cafes/index.php')) ?>" class="btn btn-outline btn-sm">Kelola kafe</a></div></article>
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $userCounts['customers']) ?> pelanggan</h2><p class="cafe-desc"><?= e((string) $userCounts['employees']) ?> karyawan · <?= e((string) $userCounts['admins']) ?> admin</p><a href="<?= e(base_url('admin/users/index.php')) ?>" class="btn btn-outline btn-sm">Kelola akun</a></div></article>
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $reservationCounts['total']) ?> reservasi</h2><p class="cafe-desc"><?= e((string) $reservationCounts['pending']) ?> menunggu · <?= e((string) $reservationCounts['confirmed']) ?> dikonfirmasi</p><p class="cafe-desc"><?= e((string) $reservationCounts['completed']) ?> selesai · <?= e((string) $reservationCounts['cancelled']) ?> dibatalkan</p></div></article>
    </section>

    <section class="dashboard-section">
        <h2 class="section-heading">Reservasi terbaru</h2>
        <?php if ($recentReservations === []): ?>
            <div class="empty-state"><p>Belum ada reservasi.</p></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Pelanggan</th><th>Kafe / Meja</th><th>Jadwal</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentReservations as $reservation): ?>
                        <tr>
                            <td><?= e($reservation['customer_name']) ?></td>
                            <td><?= e($reservation['cafe_name']) ?> / <?= e($reservation['table_code']) ?></td>
                            <td><?= e(date('d-m-Y', strtotime($reservation['reservation_date']))) ?> <?= e(substr($reservation['start_time'], 0, 5)) ?></td>
                            <td><span class="status-badge status-<?= e($reservation['status']) ?>"><?= e(ucfirst($reservation['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
