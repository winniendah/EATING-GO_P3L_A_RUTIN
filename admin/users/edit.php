<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['admin']);

require_once dirname(__DIR__, 2) . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$idParam = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
if ($idParam === '' || !ctype_digit($idParam)) {
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}
$userId = (int) $idParam;

$stmt = $pdo->prepare('SELECT id, cafe_id, name, email, phone, role FROM users WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_error'] = 'Data pengguna tidak ditemukan.';
    header('Location: ' . base_url('admin/users/index.php'));
    exit;
}

$cafesStmt = $pdo->query('SELECT id, name FROM cafes ORDER BY name ASC');
$cafes = $cafesStmt->fetchAll();

$errors = [];
$old = [
    'name'    => (string) $user['name'],
    'email'   => (string) $user['email'],
    'phone'   => (string) ($user['phone'] ?? ''),
    'role'    => (string) $user['role'],
    'cafe_id' => $user['cafe_id'] !== null ? (string) $user['cafe_id'] : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Sesi keamanan tidak valid. Silakan muat ulang halaman.';
    }

    $old['name'] = trim((string) ($_POST['name'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $old['role'] = (string) ($_POST['role'] ?? 'pelanggan');
    $old['cafe_id'] = (string) ($_POST['cafe_id'] ?? '');
    $newPassword = (string) ($_POST['password'] ?? '');

    if ($old['name'] === '' || $old['email'] === '') {
        $errors[] = 'Nama dan email wajib diisi.';
    }

    if ($old['name'] !== '' && mb_strlen($old['name']) > 150) {
        $errors[] = 'Nama maksimal 150 karakter.';
    }

    if ($old['email'] !== '' && (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 191)) {
        $errors[] = 'Format email tidak valid atau terlalu panjang.';
    }

    if ($old['phone'] !== '' && mb_strlen($old['phone']) > 20) {
        $errors[] = 'Nomor telepon maksimal 20 karakter.';
    }

    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'Kata sandi baru minimal 8 karakter.';
    }

    if (!in_array($old['role'], ['admin', 'karyawan', 'pelanggan'], true)) {
        $errors[] = 'Role tidak valid.';
    }

    $cafeIdValue = null;
    if ($old['role'] === 'karyawan') {
        if ($old['cafe_id'] === '' || !ctype_digit($old['cafe_id'])) {
            $errors[] = 'Karyawan wajib ditempatkan pada salah satu kafe.';
        } else {
            $cafeIdValue = (int) $old['cafe_id'];
            $cafeCheck = $pdo->prepare('SELECT id FROM cafes WHERE id = :id');
            $cafeCheck->execute(['id' => $cafeIdValue]);
            if ($cafeCheck->fetchColumn() === false) {
                $errors[] = 'Kafe yang dipilih tidak ditemukan.';
            }
        }
    }

    if ($errors === []) {
        try {
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
            $checkStmt->execute(['email' => $old['email'], 'id' => $userId]);
            if ($checkStmt->fetch()) {
                $errors[] = 'Email sudah digunakan oleh akun lain.';
            } elseif ($newPassword !== '') {
                $updateStmt = $pdo->prepare(
                    'UPDATE users
                     SET cafe_id = :cafe_id, name = :name, email = :email, password_hash = :password_hash, phone = :phone, role = :role
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    'cafe_id'       => $cafeIdValue,
                    'name'          => $old['name'],
                    'email'         => $old['email'],
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'phone'         => $old['phone'] !== '' ? $old['phone'] : null,
                    'role'          => $old['role'],
                    'id'            => $userId,
                ]);
                header('Location: ' . base_url('admin/users/index.php?updated=1'));
                exit;
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE users
                     SET cafe_id = :cafe_id, name = :name, email = :email, phone = :phone, role = :role
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    'cafe_id' => $cafeIdValue,
                    'name'    => $old['name'],
                    'email'   => $old['email'],
                    'phone'   => $old['phone'] !== '' ? $old['phone'] : null,
                    'role'    => $old['role'],
                    'id'      => $userId,
                ]);
                header('Location: ' . base_url('admin/users/index.php?updated=1'));
                exit;
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Email atau penempatan kafe tidak valid atau sudah digunakan.';
            } else {
                error_log('Update user failed: ' . $exception->getMessage());
                $errors[] = 'Akun gagal diperbarui. Silakan coba kembali.';
            }
        }

    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Akun Pengguna - Eating Go</title>
    <link rel="stylesheet" href="<?= e(function_exists('appUrl') ? appUrl('assets/css/style.css') : base_url('assets/css/style.css')) ?>">
</head>
<body>

<?php require_once dirname(__DIR__, 2) . '/includes/navbar.php'; ?>

<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Akun Pengguna</h1>
            <p class="page-subtitle">Perbarui informasi akun, role, atau penempatan kafe</p>
        </div>
        <a href="<?= e(base_url('admin/users/index.php')) ?>" class="btn btn-outline">← Kembali</a>
    </div>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="id" value="<?= e((string) $userId) ?>">

        <div class="form-group">
            <label for="name">Nama Lengkap *</label>
            <input type="text" id="name" name="name" maxlength="150" required value="<?= e($old['name']) ?>">
        </div>

        <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" maxlength="191" required value="<?= e($old['email']) ?>">
        </div>

        <div class="form-group">
            <label for="phone">Nomor Telepon</label>
            <input type="text" id="phone" name="phone" maxlength="20" value="<?= e($old['phone']) ?>">
        </div>

        <div class="form-group">
            <label for="password">Kata Sandi Baru (Kosongkan jika tidak ingin mengubah)</label>
            <input type="password" id="password" name="password" minlength="8">
        </div>

        <div class="form-group">
            <label for="role">Role Akun *</label>
            <select id="role" name="role" required>
                <option value="karyawan" <?= $old['role'] === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                <option value="admin" <?= $old['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="pelanggan" <?= $old['role'] === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
            </select>
        </div>

        <div class="form-group">
            <label for="cafe_id">Penempatan Kafe (Wajib jika Role = Karyawan)</label>
            <select id="cafe_id" name="cafe_id">
                <option value="">-- Tidak terikat kafe (Admin / Pelanggan) --</option>
                <?php foreach ($cafes as $cafe): ?>
                    <option value="<?= e((string) $cafe['id']) ?>" <?= $old['cafe_id'] === (string) $cafe['id'] ? 'selected' : '' ?>>
                        <?= e($cafe['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Perbarui Akun</button>
    </form>
</main>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>

</body>
</html>