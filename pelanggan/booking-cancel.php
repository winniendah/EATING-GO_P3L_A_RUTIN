<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_role(['pelanggan']);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

function redirectToBookingHistory(): void
{
    header('Location: ' . base_url('pelanggan/booking-history.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode pembatalan tidak valid.');
}

if (!verify_csrf_token(request_string($_POST, 'csrf_token'))) {
    $_SESSION['flash_error'] = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    redirectToBookingHistory();
}

$reservationIdValue = request_string($_POST, 'reservation_id');
if ($reservationIdValue === '' || !ctype_digit($reservationIdValue) || (int) $reservationIdValue < 1) {
    $_SESSION['flash_error'] = 'ID reservasi tidak valid.';
    redirectToBookingHistory();
}

$user = current_user();
try {
    $pdo->beginTransaction();
    $statement = $pdo->prepare(
        'SELECT status, reservation_date, start_time
         FROM reservations
         WHERE id = :id AND user_id = :user_id
         FOR UPDATE'
    );
    $statement->execute([
        'id' => (int) $reservationIdValue,
        'user_id' => (int) $user['id'],
    ]);
    $reservation = $statement->fetch();

    if ($reservation === false) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Reservasi tidak ditemukan pada akun Anda.';
        redirectToBookingHistory();
    }

    $startAt = new DateTime($reservation['reservation_date'] . ' ' . $reservation['start_time']);
    if (
        !in_array($reservation['status'], ['menunggu', 'dikonfirmasi'], true) ||
        $startAt <= new DateTime()
    ) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Reservasi ini tidak dapat dibatalkan.';
        redirectToBookingHistory();
    }

    $update = $pdo->prepare(
        'UPDATE reservations SET status = :status WHERE id = :id AND user_id = :user_id'
    );
    $update->execute([
        'status' => 'dibatalkan',
        'id' => (int) $reservationIdValue,
        'user_id' => (int) $user['id'],
    ]);
    $pdo->commit();
    $_SESSION['flash_success'] = 'Reservasi berhasil dibatalkan.';
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Customer reservation cancellation failed: ' . $exception->getMessage());
    $_SESSION['flash_error'] = 'Pembatalan gagal diproses. Silakan coba kembali.';
}

redirectToBookingHistory();
