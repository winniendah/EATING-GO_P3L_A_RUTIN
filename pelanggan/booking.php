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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$reservationId = null;
$editReservation = null;
$reservationIdValue = request_string($_GET, 'reservation_id');
if ($reservationIdValue !== '') {
    $reservationId = filter_var($reservationIdValue, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($reservationId === false) {
        header('Location: ' . base_url('pelanggan/booking-history.php'));
        exit;
    }

    $editStatement = $pdo->prepare(
        'SELECT r.id, r.reservation_date, r.start_time, r.end_time,
                r.guest_count, r.status, r.notes, ct.id AS table_id, ct.cafe_id
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         WHERE r.id = :reservation_id AND r.user_id = :user_id'
    );
    $editStatement->execute([
        'reservation_id' => $reservationId,
        'user_id' => (int) current_user()['id'],
    ]);
    $editReservation = $editStatement->fetch();
    if (
        $editReservation === false ||
        !in_array($editReservation['status'], ['menunggu', 'dikonfirmasi'], true) ||
        new DateTime($editReservation['reservation_date'] . ' ' . $editReservation['start_time']) <= new DateTime()
    ) {
        $_SESSION['flash_error'] = 'Reservasi ini tidak dapat diubah.';
        header('Location: ' . base_url('pelanggan/booking-history.php'));
        exit;
    }
}

$cafeId = filter_var($editReservation['cafe_id'] ?? $_GET['cafe_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($cafeId === false) {
    header('Location: ' . base_url('pelanggan/cafes.php'));
    exit;
}

try {
    $cafeStatement = $pdo->prepare(
        'SELECT id, name, address, city, opening_time, closing_time
         FROM cafes
         WHERE id = :id AND status = :status'
    );
    $cafeStatement->execute(['id' => $cafeId, 'status' => 'aktif']);
    $cafe = $cafeStatement->fetch();
} catch (PDOException $exception) {
    error_log('Booking cafe query failed: ' . $exception->getMessage());
    throw new RuntimeException('Data kafe tidak dapat dimuat.', 0, $exception);
}

if ($cafe === false) {
    http_response_code(404);
    exit('Kafe tidak ditemukan atau sedang tidak aktif.');
}

$defaultDate = $editReservation['reservation_date'] ?? date('Y-m-d', strtotime('+1 day'));
$date = trim((string) ($_GET['date'] ?? $defaultDate));
$defaultDuration = $editReservation !== null
    ? (string) max(1, min(4, (int) ((strtotime($editReservation['end_time']) - strtotime($editReservation['start_time'])) / 3600)))
    : '2';
$startTime = trim((string) ($_GET['start_time'] ?? substr($editReservation['start_time'] ?? $cafe['opening_time'], 0, 5)));
$durationValue = trim((string) ($_GET['duration'] ?? $defaultDuration));
$guestCountValue = trim((string) ($_GET['guest_count'] ?? $editReservation['guest_count'] ?? '2'));
$selectedTableId = trim((string) ($_GET['table_id'] ?? $editReservation['table_id'] ?? ''));
$checkAvailability = isset($_GET['check_availability']);
$flashError = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;
$oldNotes = (string) ($_SESSION['old_booking_notes'] ?? ($editReservation['notes'] ?? ''));
unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['old_booking_notes']);

$dateObject = DateTime::createFromFormat('!Y-m-d', $date);
$dateIsValid = $dateObject !== false && $dateObject->format('Y-m-d') === $date;
$timeObject = DateTime::createFromFormat('!H:i', $startTime);
$timeIsValid = $timeObject !== false && $timeObject->format('H:i') === $startTime;
$duration = filter_var($durationValue, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4],
]);
$guestCount = filter_var($guestCountValue, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 255],
]);
$errors = [];
$availableTables = [];

if ($checkAvailability) {
    if (!$dateIsValid) {
        $errors[] = 'Tanggal reservasi tidak valid.';
    }
    if (!$timeIsValid) {
        $errors[] = 'Jam mulai tidak valid.';
    }
    if ($duration === false) {
        $errors[] = 'Durasi reservasi harus antara 1 sampai 4 jam.';
    }
    if ($guestCount === false) {
        $errors[] = 'Jumlah pelanggan harus antara 1 sampai 255 orang.';
    }

    if ($errors === []) {
        $endTimeObject = clone $timeObject;
        $endTimeObject->modify('+' . $duration . ' hours');
        $startValue = $timeObject->format('H:i:s');
        $endValue = $endTimeObject->format('H:i:s');

        if ($date < date('Y-m-d') || ($date === date('Y-m-d') && $startValue <= date('H:i:s'))) {
            $errors[] = 'Jadwal reservasi harus berada di waktu mendatang.';
        } elseif (
            $startValue < $cafe['opening_time'] ||
            $endValue > $cafe['closing_time'] ||
            $endValue <= $startValue
        ) {
            $errors[] = 'Jadwal reservasi harus berada dalam jam operasional kafe.';
        } else {
            try {
                $excludeReservationSql = $reservationId === null ? '' : ' AND r.id <> :exclude_reservation_id';
                $availabilityParameters = [
                    'cafe_id' => $cafeId,
                    'guest_count' => $guestCount,
                    'reservation_date' => $date,
                    'end_time' => $endValue,
                    'start_time' => $startValue,
                ];
                if ($reservationId !== null) {
                    $availabilityParameters['exclude_reservation_id'] = $reservationId;
                }
                $availableStatement = $pdo->prepare(
                    'SELECT ct.id, ct.table_code, ct.capacity
                     FROM cafe_tables ct
                     WHERE ct.cafe_id = :cafe_id
                       AND ct.capacity >= :guest_count
                       AND NOT EXISTS (
                           SELECT 1
                           FROM reservations r
                           WHERE r.cafe_table_id = ct.id
                             AND r.reservation_date = :reservation_date
                             AND r.status IN (\'menunggu\', \'dikonfirmasi\')
                             AND r.start_time < :end_time
                             AND r.end_time > :start_time
                             ' . $excludeReservationSql . '
                       )
                     ORDER BY ct.capacity ASC, ct.table_code ASC'
                );
                $availableStatement->execute($availabilityParameters);
                $availableTables = $availableStatement->fetchAll();
            } catch (PDOException $exception) {
                error_log('Available tables query failed: ' . $exception->getMessage());
                throw new RuntimeException('Ketersediaan meja tidak dapat diperiksa.', 0, $exception);
            }
        }
    }
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservasi <?= e($cafe['name']) ?> - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= $reservationId === null ? 'Reservasi meja' : 'Ubah reservasi' ?></h1>
            <p class="page-subtitle"><?= e($cafe['name']) ?> — <?= e($cafe['address']) ?>, <?= e($cafe['city']) ?></p>
        </div>
        <a href="<?= e(base_url('pelanggan/cafe-detail.php')) ?>?id=<?= e((string) $cafe['id']) ?>" class="btn btn-outline">Detail kafe</a>
    </div>

    <?php if ($flashError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e((string) $flashError) ?></div>
    <?php endif; ?>
    <?php if ($flashSuccess !== null): ?>
        <div class="alert alert-success" role="status"><?= e((string) $flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form action="<?= e(base_url('pelanggan/booking.php')) ?>" method="GET" class="form-card booking-search">
        <input type="hidden" name="cafe_id" value="<?= e((string) $cafe['id']) ?>">
        <?php if ($reservationId !== null): ?>
            <input type="hidden" name="reservation_id" value="<?= e((string) $reservationId) ?>">
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label for="date">Tanggal</label>
                <input type="date" id="date" name="date" min="<?= e($today) ?>" value="<?= e($date) ?>" required>
            </div>
            <div class="form-group">
                <label for="start_time">Jam mulai</label>
                <input type="time" id="start_time" name="start_time" value="<?= e($startTime) ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="duration">Durasi</label>
                <select id="duration" name="duration" required>
                    <?php foreach ([1, 2, 3, 4] as $hours): ?>
                        <option value="<?= $hours ?>" <?= (string) $hours === $durationValue ? 'selected' : '' ?>><?= $hours ?> jam</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="guest_count">Jumlah pelanggan</label>
                <input type="number" id="guest_count" name="guest_count" min="1" max="255" value="<?= e($guestCountValue) ?>" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" name="check_availability" value="1" class="btn btn-outline">Cek meja tersedia</button>
        </div>
    </form>

    <?php if ($checkAvailability && $errors === []): ?>
        <form action="<?= e(base_url('actions/booking-process.php')) ?>" method="POST" class="form-card booking-confirmation">
            <h2 class="cafe-title"><?= $reservationId === null ? 'Pilih meja' : 'Konfirmasi perubahan' ?></h2>
            <p class="page-subtitle booking-summary">
                <?= e($date) ?>, <?= e($startTime) ?> selama <?= e((string) $duration) ?> jam untuk <?= e((string) $guestCount) ?> orang.
            </p>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <?php if ($reservationId !== null): ?>
                <input type="hidden" name="reservation_id" value="<?= e((string) $reservationId) ?>">
            <?php endif; ?>
            <input type="hidden" name="cafe_id" value="<?= e((string) $cafe['id']) ?>">
            <input type="hidden" name="reservation_date" value="<?= e($date) ?>">
            <input type="hidden" name="start_time" value="<?= e($startTime) ?>">
            <input type="hidden" name="duration" value="<?= e((string) $duration) ?>">
            <input type="hidden" name="guest_count" value="<?= e((string) $guestCount) ?>">
            <?php if ($availableTables === []): ?>
                <div class="empty-state"><p>Tidak ada meja yang tersedia dengan kapasitas sesuai pada jadwal ini.</p></div>
            <?php else: ?>
                <div class="form-group">
                    <label for="table_id">Meja tersedia</label>
                    <select id="table_id" name="table_id" required>
                        <?php foreach ($availableTables as $table): ?>
                            <option value="<?= e((string) $table['id']) ?>" <?= $selectedTableId === (string) $table['id'] ? 'selected' : '' ?>>
                                <?= e($table['table_code']) ?> — kapasitas <?= e((string) $table['capacity']) ?> orang
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="notes">Catatan (opsional)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500"><?= e($oldNotes) ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $reservationId === null ? 'Konfirmasi reservasi' : 'Simpan perubahan' ?></button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
