<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['admin']);
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$validStatuses = ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'];
$dateFrom = trim(request_string($_GET, 'date_from'));
$dateTo = trim(request_string($_GET, 'date_to'));
$statusFilter = trim(request_string($_GET, 'status'));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$page = $page === false ? 1 : $page;
$pageSize = 25;
$errors = [];

foreach (['Tanggal awal' => $dateFrom, 'Tanggal akhir' => $dateTo] as $label => $dateValue) {
    if ($dateValue === '') {
        continue;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $dateValue);
    if ($date === false || $date->format('Y-m-d') !== $dateValue) {
        $errors[] = $label . ' tidak valid.';
    }
}

if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $errors[] = 'Tanggal awal tidak boleh setelah tanggal akhir.';
}
if ($statusFilter !== '' && !in_array($statusFilter, $validStatuses, true)) {
    $errors[] = 'Status reservasi tidak valid.';
}

$conditions = [];
$parameters = [];
if ($dateFrom !== '') {
    $conditions[] = 'r.reservation_date >= :date_from';
    $parameters['date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $conditions[] = 'r.reservation_date <= :date_to';
    $parameters['date_to'] = $dateTo;
}
if ($statusFilter !== '' && in_array($statusFilter, $validStatuses, true)) {
    $conditions[] = 'r.status = :status';
    $parameters['status'] = $statusFilter;
}
$whereSql = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
$summary = array_fill_keys($validStatuses, 0);
$reservations = [];
$totalPages = 1;
$totalRows = 0;

if ($errors === []) {
    try {
        $summaryStatement = $pdo->prepare(
            'SELECT r.status, COUNT(*) AS total
             FROM reservations r' . $whereSql . '
             GROUP BY r.status'
        );
        $summaryStatement->execute($parameters);
        foreach ($summaryStatement->fetchAll() as $row) {
            $summary[$row['status']] = (int) $row['total'];
        }

        $countStatement = $pdo->prepare(
            'SELECT COUNT(*)
             FROM reservations r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
             INNER JOIN cafes c ON c.id = ct.cafe_id' . $whereSql
        );
        $countStatement->execute($parameters);
        $totalRows = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;

        $reservationStatement = $pdo->prepare(
            'SELECT r.id, r.reservation_date, r.start_time, r.end_time,
                    r.guest_count, r.status, r.notes,
                    u.name AS customer_name, u.email AS customer_email,
                    c.name AS cafe_name, c.city,
                    ct.table_code
             FROM reservations r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
             INNER JOIN cafes c ON c.id = ct.cafe_id' . $whereSql . '
             ORDER BY r.reservation_date DESC, r.start_time DESC, r.id DESC
             LIMIT :page_size OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $reservationStatement->bindValue(':' . $key, $value);
        }
        $reservationStatement->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
        $reservationStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $reservationStatement->execute();
        $reservations = $reservationStatement->fetchAll();
    } catch (PDOException $exception) {
        error_log('Booking report query failed: ' . $exception->getMessage());
        throw new RuntimeException('Laporan reservasi tidak dapat dimuat.', 0, $exception);
    }
}

$totalReservations = array_sum($summary);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Reservasi - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__, 2) . '/includes/navbar.php'; ?>
<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Laporan Reservasi</h1>
            <p class="page-subtitle">Pantau <?= e((string) $totalRows) ?> reservasi seluruh kafe berdasarkan tanggal dan status.</p>
        </div>
        <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline">Kembali ke dashboard</a>
    </div>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form action="<?= e(base_url('admin/reports/bookings.php')) ?>" method="GET" class="form-card form-filter">
        <div class="form-row">
            <div class="form-group">
                <label for="date_from">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="<?= e($dateFrom) ?>">
            </div>
            <div class="form-group">
                <label for="date_to">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="<?= e($dateTo) ?>">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach ($validStatuses as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Tampilkan laporan</button>
            <a href="<?= e(base_url('admin/reports/bookings.php')) ?>" class="btn btn-outline">Reset filter</a>
        </div>
    </form>

    <section class="summary-grid" aria-label="Ringkasan status reservasi">
        <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $totalReservations) ?> reservasi</h2><p class="cafe-desc">Sesuai filter yang dipilih.</p></div></article>
        <?php foreach ($validStatuses as $status): ?>
            <article class="summary-card"><div class="cafe-body"><h2 class="cafe-title"><?= e((string) $summary[$status]) ?></h2><p class="cafe-desc"><?= e(ucfirst($status)) ?></p></div></article>
        <?php endforeach; ?>
    </section>

    <section class="dashboard-section">
        <h2 class="section-heading">Rincian reservasi</h2>
        <?php if ($reservations === []): ?>
            <div class="empty-state"><p>Tidak ada reservasi yang sesuai dengan filter.</p></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Kafe / Meja</th>
                            <th>Jadwal</th>
                            <th>Jumlah tamu</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reservations as $reservation): ?>
                        <tr>
                            <td><?= e($reservation['customer_name']) ?><br><small><?= e($reservation['customer_email']) ?></small></td>
                            <td><?= e($reservation['cafe_name']) ?> (<?= e($reservation['city']) ?>)<br><?= e($reservation['table_code']) ?></td>
                            <td><?= e(date('d-m-Y', strtotime($reservation['reservation_date']))) ?><br><?= e(substr($reservation['start_time'], 0, 5)) ?>–<?= e(substr($reservation['end_time'], 0, 5)) ?></td>
                            <td><?= e((string) $reservation['guest_count']) ?></td>
                            <td><span class="status-badge status-<?= e($reservation['status']) ?>"><?= e(ucfirst($reservation['status'])) ?></span></td>
                            <td><?= e($reservation['notes'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($totalPages > 1): ?>
            <nav class="form-actions pagination" aria-label="Navigasi halaman laporan">
                <?php if ($page > 1): ?>
                    <a class="btn btn-outline" href="<?= e(base_url('admin/reports/bookings.php')) ?>?<?= e(http_build_query(['date_from' => $dateFrom, 'date_to' => $dateTo, 'status' => $statusFilter, 'page' => $page - 1])) ?>">Sebelumnya</a>
                <?php endif; ?>
                <span>Halaman <?= e((string) $page) ?> dari <?= e((string) $totalPages) ?></span>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-outline" href="<?= e(base_url('admin/reports/bookings.php')) ?>?<?= e(http_build_query(['date_from' => $dateFrom, 'date_to' => $dateTo, 'status' => $statusFilter, 'page' => $page + 1])) ?>">Berikutnya</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
</body>
</html>