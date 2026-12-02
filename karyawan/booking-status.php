<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_role(['karyawan']);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

function redirectToBookingList(): void
{
    header('Location: ' . base_url('karyawan/booking-list.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToBookingList();
}

$postedToken = request_string($_POST, 'csrf_token');
if (!verify_csrf_token($postedToken)) {
    $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan coba kembali.';
    redirectToBookingList();
}

$cafeId = require_employee_cafe_id($pdo);
$reservationIdValue = request_string($_POST, 'reservation_id');
$newStatus = request_string($_POST, 'status');
if ($reservationIdValue === '' || !ctype_digit($reservationIdValue) || (int) $reservationIdValue < 1) {
    $_SESSION['flash_error'] = 'ID reservasi tidak valid.';
    redirectToBookingList();
}

$reservationId = (int) $reservationIdValue;
$allowedTransitions = [
    'menunggu' => ['dikonfirmasi', 'dibatalkan'],
    'dikonfirmasi' => ['selesai', 'dibatalkan'],
];

try {
    $pdo->beginTransaction();
    $statement = $pdo->prepare(
        'SELECT r.status, r.reservation_date, r.end_time
         FROM reservations r
         INNER JOIN cafe_tables ct ON ct.id = r.cafe_table_id
         WHERE r.id = :reservation_id
           AND ct.cafe_id = :cafe_id
         FOR UPDATE'
    );
    $statement->execute([
        'reservation_id' => $reservationId,
        'cafe_id' => $cafeId,
    ]);
    $reservation = $statement->fetch();

    if ($reservation === false) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Reservasi tidak ditemukan pada kafe Anda.';
        redirectToBookingList();
    }

    $currentStatus = $reservation['status'];
    if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Perubahan status reservasi tidak diizinkan.';
        redirectToBookingList();
    }

    if ($newStatus === 'selesai') {
        $reservationEnd = new DateTime(
            $reservation['reservation_date'] . ' ' . $reservation['end_time']
        );
        if ($reservationEnd > new DateTime()) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Reservasi hanya dapat ditandai selesai setelah waktu reservasinya berakhir.';
            redirectToBookingList();
        }
    }

    $updateStatement = $pdo->prepare(
        'UPDATE reservations SET status = :status WHERE id = :id'
    );
    $updateStatement->execute([
        'status' => $newStatus,
        'id' => $reservationId,
    ]);
    $pdo->commit();

    $labels = [
        'dikonfirmasi' => 'dikonfirmasi',
        'dibatalkan' => 'ditolak/dibatalkan',
        'selesai' => 'ditandai selesai',
    ];
    $_SESSION['flash_success'] = 'Reservasi berhasil ' . $labels[$newStatus] . '.';
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Update reservation status failed: ' . $exception->getMessage());
    $_SESSION['flash_error'] = 'Status reservasi gagal diperbarui. Silakan coba kembali.';
}

redirectToBookingList();
