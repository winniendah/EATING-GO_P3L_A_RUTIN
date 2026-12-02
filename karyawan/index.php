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
$user = current_user();

try {
    $cafeStatement = $pdo->prepare(
        'SELECT id, name, city, status
         FROM cafes
         WHERE id = :id'
    );
    $cafeStatement->execute(['id' => $cafeId]);
    $cafe = $cafeStatement->fetch();

    if ($cafe === false) {
        http_response_code(404);
        exit('Kafe yang ditautkan ke akun ini tidak ditemukan.');
    }

    $seatStatement = $pdo->prepare(
        'SELECT COUNT(*) FROM cafe_tables WHERE cafe_id = :cafe_id'
    );
    $seatStatement->execute(['cafe_id' => $cafeId]);
    $seatCount = (int) $seatStatement->fetchColumn();

    $reservationStatement = $pdo->prepare(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(r.status = \'menunggu\'), 0) AS pending,
            COALESCE(SUM(r.status = \'dikonfirmasi\'), 0) AS confirmed,
            COALESCE(SUM(r.status = \'selesai\'), 0) AS completed
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         WHERE ct.cafe_id = :cafe_id'
    );
    $reservationStatement->execute(['cafe_id' => $cafeId]);
    $reservationCounts = $reservationStatement->fetch();

    $upcomingStatement = $pdo->prepare(
        'SELECT r.id, r.reservation_date, r.start_time, r.guest_count,
                r.status, u.name AS customer_name, ct.table_code
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         INNER JOIN users u ON u.id = r.user_id
         WHERE ct.cafe_id = :cafe_id
           AND r.reservation_date >= CURRENT_DATE
           AND r.status IN (\'menunggu\', \'dikonfirmasi\')
         ORDER BY r.reservation_date ASC, r.start_time ASC
         LIMIT 8'
    );
    $upcomingStatement->execute(['cafe_id' => $cafeId]);
    $upcomingReservations = $upcomingStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Employee dashboard query failed: ' . $exception->getMessage());
    throw new RuntimeException('Data dashboard karyawan tidak dapat dimuat.', 0, $exception);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Karyawan - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>
<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard Karyawan</h1>
            <p class="page-subtitle"><?= e($cafe['name']) ?>, <?= e($cafe['city']) ?> · Halo, <?= e($user['name']) ?>.</p>
        </div>
        <a href="<?= e(base_url('karyawan/booking-list.php')) ?>" class="btn btn-primary">Kelola reservasi</a>
    </div>

    <?php if ($cafe['status'] !== 'aktif'): ?>
        <div class="alert alert-warning" role="status">Kafe ini sedang nonaktif dan tidak ditampilkan kepada pelanggan.</div>
    <?php endif; ?>

    <section class="summary-grid" aria-label="Ringkasan kafe">
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $seatCount) ?> meja</h2><p class="cafe-desc">Meja yang terdaftar untuk kafe ini.</p><a href="<?= e(base_url('karyawan/seats.php')) ?>" class="btn btn-outline btn-sm">Kelola meja</a></div></article>
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $reservationCounts['pending']) ?> menunggu</h2><p class="cafe-desc"><?= e((string) $reservationCounts['confirmed']) ?> dikonfirmasi · <?= e((string) $reservationCounts['completed']) ?> selesai</p><a href="<?= e(base_url('karyawan/booking-list.php')) ?>" class="btn btn-outline btn-sm">Lihat reservasi</a></div></article>
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title">Profil kafe</h2><p class="cafe-desc">Perbarui informasi dan jam operasional kafe.</p><a href="<?= e(base_url('karyawan/cafe-profile.php')) ?>" class="btn btn-outline btn-sm">Kelola profil</a></div></article>
    </section>

    <section class="dashboard-section">
        <h2 class="section-heading">Reservasi mendatang</h2>
        <?php if ($upcomingReservations === []): ?>
            <div class="empty-state"><p>Belum ada reservasi mendatang.</p></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Pelanggan</th><th>Meja</th><th>Jadwal</th><th>Tamu</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($upcomingReservations as $reservation): ?>
                        <tr>
                            <td><?= e($reservation['customer_name']) ?></td>
                            <td><?= e($reservation['table_code']) ?></td>
                            <td><?= e(date('d-m-Y', strtotime($reservation['reservation_date']))) ?> <?= e(substr($reservation['start_time'], 0, 5)) ?></td>
                            <td><?= e((string) $reservation['guest_count']) ?></td>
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
