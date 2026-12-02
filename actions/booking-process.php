<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

require_role(['pelanggan']);

function redirectToBooking(array $values, string $error, string $notes = ''): void
{
    $_SESSION['flash_error'] = $error;
    $_SESSION['old_booking_notes'] = $notes;
    $query = http_build_query([
        'cafe_id' => $values['cafe_id'] ?? '',
        'date' => $values['date'] ?? '',
        'start_time' => $values['start_time'] ?? '',
        'duration' => $values['duration'] ?? '',
        'guest_count' => $values['guest_count'] ?? '',
        'table_id' => $values['table_id'] ?? '',
        'check_availability' => '1',
    ]);
    if (!empty($values['reservation_id'])) {
        $query .= '&' . http_build_query(['reservation_id' => $values['reservation_id']]);
    }
    header('Location: ' . base_url('pelanggan/booking.php') . '?' . $query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('pelanggan/cafes.php'));
    exit;
}

$values = [
    'cafe_id' => trim((string) ($_POST['cafe_id'] ?? '')),
    'date' => trim((string) ($_POST['reservation_date'] ?? '')),
    'start_time' => trim((string) ($_POST['start_time'] ?? '')),
    'duration' => trim((string) ($_POST['duration'] ?? '')),
    'guest_count' => trim((string) ($_POST['guest_count'] ?? '')),
    'table_id' => trim((string) ($_POST['table_id'] ?? '')),
    'reservation_id' => trim((string) ($_POST['reservation_id'] ?? '')),
];
$notes = trim((string) ($_POST['notes'] ?? ''));

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))
) {
    redirectToBooking($values, 'Permintaan tidak valid. Silakan coba kembali.', $notes);
}

$cafeId = filter_var($values['cafe_id'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$tableId = filter_var($values['table_id'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$guestCount = filter_var($values['guest_count'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 255],
]);
$duration = filter_var($values['duration'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4],
]);
$reservationId = $values['reservation_id'] === ''
    ? null
    : filter_var($values['reservation_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
$date = DateTime::createFromFormat('!Y-m-d', $values['date']);
$time = DateTime::createFromFormat('!H:i', $values['start_time']);

if ($cafeId === false) {
    redirectToBooking($values, 'Kafe tidak valid.', $notes);
}
if ($tableId === false) {
    redirectToBooking($values, 'Silakan pilih meja yang tersedia.', $notes);
}
if ($guestCount === false) {
    redirectToBooking($values, 'Jumlah pelanggan harus antara 1 sampai 255 orang.', $notes);
}
if ($duration === false) {
    redirectToBooking($values, 'Durasi reservasi harus antara 1 sampai 4 jam.', $notes);
}
if ($reservationId === false) {
    redirectToBooking($values, 'ID reservasi tidak valid.', $notes);
}
if ($date === false || $date->format('Y-m-d') !== $values['date']) {
    redirectToBooking($values, 'Tanggal reservasi tidak valid.', $notes);
}
if ($time === false || $time->format('H:i') !== $values['start_time']) {
    redirectToBooking($values, 'Jam mulai tidak valid.', $notes);
}
if (mb_strlen($notes) > 500) {
    redirectToBooking($values, 'Catatan maksimal 500 karakter.', $notes);
}

$reservationDate = $date->format('Y-m-d');
$startTime = $time->format('H:i:s');
$endTimeObject = clone $time;
$endTimeObject->modify('+' . $duration . ' hours');
$endTime = $endTimeObject->format('H:i:s');

if (
    $reservationDate < date('Y-m-d') ||
    ($reservationDate === date('Y-m-d') && $startTime <= date('H:i:s'))
) {
    redirectToBooking($values, 'Jadwal reservasi harus berada di waktu mendatang.', $notes);
}

try {
    $pdo->beginTransaction();
    $user = current_user();
    if ($reservationId !== null) {
        $existingReservationStatement = $pdo->prepare(
            'SELECT status, reservation_date, start_time
             FROM reservations
             WHERE id = :reservation_id AND user_id = :user_id
             FOR UPDATE'
        );
        $existingReservationStatement->execute([
            'reservation_id' => $reservationId,
            'user_id' => (int) $user['id'],
        ]);
        $existingReservation = $existingReservationStatement->fetch();
        if (
            $existingReservation === false ||
            !in_array($existingReservation['status'], ['menunggu', 'dikonfirmasi'], true) ||
            new DateTime($existingReservation['reservation_date'] . ' ' . $existingReservation['start_time']) <= new DateTime()
        ) {
            $pdo->rollBack();
            redirectToBooking($values, 'Reservasi ini tidak dapat diubah.', $notes);
        }
    }

    $tableStatement = $pdo->prepare(
        'SELECT ct.id, ct.capacity, c.opening_time, c.closing_time
         FROM cafe_tables ct
         INNER JOIN cafes c ON c.id = ct.cafe_id
         WHERE ct.id = :table_id
           AND ct.cafe_id = :cafe_id
           AND c.status = :status
         FOR UPDATE'
    );
    $tableStatement->execute([
        'table_id' => $tableId,
        'cafe_id' => $cafeId,
        'status' => 'aktif',
    ]);
    $table = $tableStatement->fetch();

    if ($table === false) {
        $pdo->rollBack();
        redirectToBooking($values, 'Meja yang dipilih tidak tersedia di kafe tersebut.', $notes);
    }
    if ((int) $table['capacity'] < $guestCount) {
        $pdo->rollBack();
        redirectToBooking($values, 'Kapasitas meja tidak mencukupi jumlah pelanggan.', $notes);
    }
    if (
        $startTime < $table['opening_time'] ||
        $endTime > $table['closing_time'] ||
        $endTime <= $startTime
    ) {
        $pdo->rollBack();
        redirectToBooking($values, 'Jadwal reservasi harus berada dalam jam operasional kafe.', $notes);
    }

    $excludeReservationSql = $reservationId === null ? '' : ' AND id <> :exclude_reservation_id';
    $conflictStatement = $pdo->prepare(
        'SELECT id
         FROM reservations
         WHERE cafe_table_id = :table_id
           AND reservation_date = :reservation_date
           AND status IN (\'menunggu\', \'dikonfirmasi\')
           AND start_time < :end_time
           AND end_time > :start_time
           ' . $excludeReservationSql . '
         LIMIT 1
         FOR UPDATE'
    );
    $conflictParameters = [
        'table_id' => $tableId,
        'reservation_date' => $reservationDate,
        'end_time' => $endTime,
        'start_time' => $startTime,
    ];
    if ($reservationId !== null) {
        $conflictParameters['exclude_reservation_id'] = $reservationId;
    }
    $conflictStatement->execute($conflictParameters);

    if ($conflictStatement->fetchColumn() !== false) {
        $pdo->rollBack();
        redirectToBooking($values, 'Meja sudah dipesan pada jadwal tersebut. Silakan pilih waktu atau meja lain.', $notes);
    }

    if ($reservationId === null) {
        $reservationStatement = $pdo->prepare(
            'INSERT INTO reservations
                (user_id, cafe_table_id, reservation_date, start_time, end_time, guest_count, status, notes)
             VALUES
                (:user_id, :table_id, :reservation_date, :start_time, :end_time, :guest_count, :status, :notes)'
        );
        $reservationStatement->execute([
            'user_id' => (int) $user['id'],
            'table_id' => $tableId,
            'reservation_date' => $reservationDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'guest_count' => $guestCount,
            'status' => 'menunggu',
            'notes' => $notes === '' ? null : $notes,
        ]);
        $successMessage = 'Reservasi berhasil dibuat dan menunggu konfirmasi kafe.';
    } else {
        $reservationStatement = $pdo->prepare(
            'UPDATE reservations
             SET cafe_table_id = :table_id,
                 reservation_date = :reservation_date,
                 start_time = :start_time,
                 end_time = :end_time,
                 guest_count = :guest_count,
                 status = :status,
                 notes = :notes
             WHERE id = :id AND user_id = :user_id'
        );
        $reservationStatement->execute([
            'table_id' => $tableId,
            'reservation_date' => $reservationDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'guest_count' => $guestCount,
            'status' => 'menunggu',
            'notes' => $notes === '' ? null : $notes,
            'id' => $reservationId,
            'user_id' => (int) $user['id'],
        ]);
        $successMessage = 'Perubahan berhasil disimpan dan menunggu konfirmasi ulang dari kafe.';
    }

    $pdo->commit();
    $_SESSION['flash_success'] = $successMessage;
    header('Location: ' . base_url('pelanggan/booking-history.php'));
    exit;
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Create reservation failed: ' . $exception->getMessage());
    redirectToBooking($values, 'Reservasi gagal disimpan. Silakan coba kembali.', $notes);
}
