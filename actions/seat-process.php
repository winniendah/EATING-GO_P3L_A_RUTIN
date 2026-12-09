<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_role(['karyawan']);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

function redirectToSeats(): void
{
    header('Location: ' . base_url('karyawan/seats.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToSeats();
}

$postedToken = request_string($_POST, 'csrf_token');
if (!verify_csrf_token($postedToken)) {
    $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan coba kembali.';
    redirectToSeats();
}

$cafeId = require_employee_cafe_id($pdo);
$action = request_string($_POST, 'action');
$tableIdValue = request_string($_POST, 'table_id');
$tableCode = trim(request_string($_POST, 'table_code'));
$capacityValue = request_string($_POST, 'capacity');
$tableId = null;
$capacity = null;

if (!in_array($action, ['create', 'update', 'delete'], true)) {
    $_SESSION['flash_error'] = 'Aksi meja tidak valid.';
    redirectToSeats();
}

if ($action !== 'create') {
    if ($tableIdValue === '' || !ctype_digit($tableIdValue) || (int) $tableIdValue < 1) {
        $_SESSION['flash_error'] = 'ID meja tidak valid.';
        redirectToSeats();
    }
    $tableId = (int) $tableIdValue;
}

if ($action !== 'delete') {
    if ($tableCode === '' || mb_strlen($tableCode) > 30) {
        $_SESSION['flash_error'] = 'Kode meja wajib diisi dan maksimal 30 karakter.';
        redirectToSeats();
    }

    if (!ctype_digit($capacityValue)) {
        $_SESSION['flash_error'] = 'Kapasitas meja harus berupa bilangan bulat.';
        redirectToSeats();
    }
    $capacity = (int) $capacityValue;
    if ($capacity < 1 || $capacity > 255) {
        $_SESSION['flash_error'] = 'Kapasitas meja harus antara 1 sampai 255 orang.';
        redirectToSeats();
    }
}

try {
    if ($action === 'create') {
        $statement = $pdo->prepare(
            'INSERT INTO cafe_tables (cafe_id, table_code, capacity)
             VALUES (:cafe_id, :table_code, :capacity)'
        );
        $statement->execute([
            'cafe_id' => $cafeId,
            'table_code' => $tableCode,
            'capacity' => $capacity,
        ]);
        $_SESSION['flash_success'] = 'Meja berhasil ditambahkan.';
        redirectToSeats();
    }

    if ($action === 'update') {
        $pdo->beginTransaction();
    }

    $lockClause = $action === 'update' ? ' FOR UPDATE' : '';
    $existingStatement = $pdo->prepare(
        'SELECT id FROM cafe_tables
         WHERE id = :id AND cafe_id = :cafe_id' . $lockClause
    );
    $existingStatement->execute([
        'id' => $tableId,
        'cafe_id' => $cafeId,
    ]);

    if ($existingStatement->fetchColumn() === false) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = 'Meja tidak ditemukan pada kafe Anda.';
        redirectToSeats();
    }

    if ($action === 'update') {
        $reservationStatement = $pdo->prepare(
            'SELECT COUNT(*)
             FROM reservations
             WHERE cafe_table_id = :table_id
               AND status IN (\'menunggu\', \'dikonfirmasi\')
               AND guest_count > :capacity'
        );
        $reservationStatement->execute([
            'table_id' => $tableId,
            'capacity' => $capacity,
        ]);
        if ((int) $reservationStatement->fetchColumn() > 0) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Kapasitas tidak dapat dikurangi karena ada reservasi aktif dengan jumlah tamu lebih besar.';
            redirectToSeats();
        }

        $statement = $pdo->prepare(
            'UPDATE cafe_tables
             SET table_code = :table_code, capacity = :capacity
             WHERE id = :id AND cafe_id = :cafe_id'
        );
        $statement->execute([
            'table_code' => $tableCode,
            'capacity' => $capacity,
            'id' => $tableId,
            'cafe_id' => $cafeId,
        ]);
        $pdo->commit();
        $_SESSION['flash_success'] = 'Data meja berhasil diperbarui.';
        redirectToSeats();
    }

    $statement = $pdo->prepare(
        'DELETE FROM cafe_tables WHERE id = :id AND cafe_id = :cafe_id'
    );
    $statement->execute([
        'id' => $tableId,
        'cafe_id' => $cafeId,
    ]);
    $_SESSION['flash_success'] = 'Meja berhasil dihapus.';
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Seat management failed: ' . $exception->getMessage());

    if ($exception->getCode() === '23000' && $action === 'delete') {
        $_SESSION['flash_error'] = 'Meja tidak dapat dihapus karena sudah memiliki reservasi.';
    } elseif ($exception->getCode() === '23000') {
        $_SESSION['flash_error'] = 'Kode meja tersebut sudah digunakan di kafe Anda.';
    } else {
        $_SESSION['flash_error'] = 'Perubahan meja gagal disimpan. Silakan coba kembali.';
    }
}

redirectToSeats();
