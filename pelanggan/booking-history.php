<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

require_role(['pelanggan']);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$user = current_user();
$userId = (int) $user['id'];
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success']);
unset($_SESSION['flash_error']);
$csrfToken = ensure_csrf_token();

try {
    $statement = $pdo->prepare(
        'SELECT r.id, r.reservation_date, r.start_time, r.end_time,
                r.guest_count, r.status, r.notes, r.updated_at,
                c.id AS cafe_id, c.name AS cafe_name, c.address, c.city,
                ct.table_code
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         INNER JOIN cafes c ON c.id = ct.cafe_id
         WHERE r.user_id = :user_id
         ORDER BY r.reservation_date DESC, r.start_time DESC, r.id DESC'
    );
    $statement->execute(['user_id' => $userId]);
    $reservations = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Reservation history query failed: ' . $exception->getMessage());
    throw new RuntimeException('Riwayat reservasi tidak dapat dimuat.', 0, $exception);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservasi Saya - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Reservasi Saya</h1>
            <p class="page-subtitle">Riwayat pemesanan meja dari akun Anda.</p>
        </div>
        <a href="<?= e(base_url('pelanggan/cafes.php')) ?>" class="btn btn-primary">Cari kafe</a>
    </div>

    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" role="status"><?= e((string) $flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e((string) $flashError) ?></div>
    <?php endif; ?>

    <?php if ($reservations === []): ?>
        <div class="empty-state">
            <p>Anda belum memiliki reservasi.</p>
            <a href="<?= e(base_url('pelanggan/cafes.php')) ?>" class="btn btn-primary">Jelajahi kafe</a>
        </div>
    <?php else: ?>
        <section class="cafe-grid" aria-label="Riwayat reservasi">
            <?php foreach ($reservations as $reservation): ?>
                <article class="cafe-card">
                    <div class="cafe-body">
                        <h2 class="cafe-title"><?= e($reservation['cafe_name']) ?> — <?= e($reservation['table_code']) ?></h2>
                        <div class="cafe-info">
                            <div class="cafe-info-item"><span class="icon">📍</span><span><?= e($reservation['address']) ?>, <?= e($reservation['city']) ?></span></div>
                            <div class="cafe-info-item"><span class="icon">📅</span><span><?= e(date('d-m-Y', strtotime($reservation['reservation_date']))) ?></span></div>
                            <div class="cafe-info-item"><span class="icon">🕒</span><span><?= e(substr($reservation['start_time'], 0, 5)) ?> - <?= e(substr($reservation['end_time'], 0, 5)) ?></span></div>
                            <div class="cafe-info-item"><span class="icon">👥</span><span><?= e((string) $reservation['guest_count']) ?> orang</span></div>
                            <div class="cafe-info-item"><span class="icon">•</span><span>Status: <span class="status-badge status-<?= e($reservation['status']) ?>"><?= e(ucfirst($reservation['status'])) ?></span></span></div>
                            <?php
                            $statusMessage = [
                                'menunggu' => 'Menunggu konfirmasi dari kafe.',
                                'dikonfirmasi' => 'Reservasi Anda sudah dikonfirmasi.',
                                'selesai' => 'Reservasi ini telah selesai.',
                                'dibatalkan' => 'Reservasi ini dibatalkan atau ditolak.',
                            ][$reservation['status']] ?? 'Status reservasi diperbarui.';
                            ?>
                            <div class="cafe-info-item"><span class="icon">🔔</span><span><?= e($statusMessage) ?> Terakhir diperbarui <?= e(date('d-m-Y H:i', strtotime($reservation['updated_at']))) ?>.</span></div>
                        </div>
                        <?php if (!empty($reservation['notes'])): ?>
                            <p class="cafe-desc">Catatan: <?= e($reservation['notes']) ?></p>
                        <?php endif; ?>
                        <div class="cafe-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(base_url('pelanggan/cafe-detail.php')) ?>?id=<?= e((string) $reservation['cafe_id']) ?>">Detail kafe</a>
                            <?php
                            $canCancel = in_array($reservation['status'], ['menunggu', 'dikonfirmasi'], true)
                                && new DateTime($reservation['reservation_date'] . ' ' . $reservation['start_time']) > new DateTime();
                            ?>
                            <?php if ($canCancel): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(base_url('pelanggan/booking.php')) ?>?reservation_id=<?= e((string) $reservation['id']) ?>">Ubah jadwal</a>
                            <?php endif; ?>
                            <?php if ($canCancel): ?>
                                <form action="<?= e(base_url('pelanggan/booking-cancel.php')) ?>" method="POST" onsubmit="return confirm('Batalkan reservasi ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="reservation_id" value="<?= e((string) $reservation['id']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Batalkan reservasi</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
