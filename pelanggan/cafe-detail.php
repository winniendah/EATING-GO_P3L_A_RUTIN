<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$cafeId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($cafeId === false) {
    header('Location: ' . base_url('pelanggan/cafes.php'));
    exit;
}

try {
    $cafeStatement = $pdo->prepare(
        'SELECT id, name, description, address, city, phone,
                opening_time, closing_time, image_url
         FROM cafes
         WHERE id = :id AND status = :status'
    );
    $cafeStatement->execute(['id' => $cafeId, 'status' => 'aktif']);
    $cafe = $cafeStatement->fetch();

    if ($cafe === false) {
        http_response_code(404);
        exit('Kafe tidak ditemukan atau sedang tidak aktif.');
    }

    $tablesStatement = $pdo->prepare(
        'SELECT table_code, capacity
         FROM cafe_tables
         WHERE cafe_id = :cafe_id
         ORDER BY capacity ASC, table_code ASC'
    );
    $tablesStatement->execute(['cafe_id' => $cafeId]);
    $tables = $tablesStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Cafe detail query failed: ' . $exception->getMessage());
    throw new RuntimeException('Detail kafe tidak dapat dimuat.', 0, $exception);
}

$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($cafe['name']) ?> - Eating Go</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= e($cafe['name']) ?></h1>
            <p class="page-subtitle"><?= e($cafe['address']) ?>, <?= e($cafe['city']) ?></p>
        </div>
        <a href="<?= e(base_url('pelanggan/cafes.php')) ?>" class="btn btn-outline">Kembali ke daftar kafe</a>
    </div>

    <article class="cafe-card">
        <?php if (!empty($cafe['image_url'])): ?>
            <div class="cafe-image-wrapper">
                <img
                    src="<?= e(appImageUrl($cafe['image_url'])) ?>"
                    alt="Foto <?= e($cafe['name']) ?>"
                    class="cafe-image"
                >
            </div>
        <?php endif; ?>
        <div class="cafe-body">
            <p class="cafe-desc"><?= e($cafe['description'] ?: 'Tidak ada deskripsi kafe.') ?></p>
            <div class="cafe-info">
                <div class="cafe-info-item"><span class="icon">📍</span><span><?= e($cafe['address']) ?>, <?= e($cafe['city']) ?></span></div>
                <div class="cafe-info-item"><span class="icon">🕒</span><span><?= e(substr($cafe['opening_time'], 0, 5)) ?> - <?= e(substr($cafe['closing_time'], 0, 5)) ?></span></div>
                <?php if (!empty($cafe['phone'])): ?>
                    <div class="cafe-info-item"><span class="icon">📞</span><span><?= e($cafe['phone']) ?></span></div>
                <?php endif; ?>
            </div>

            <h2 class="cafe-title">Kapasitas meja</h2>
            <?php if ($tables === []): ?>
                <p class="page-subtitle">Belum ada meja yang terdaftar di kafe ini.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($tables as $table): ?>
                        <li>Meja <?= e($table['table_code']) ?> — kapasitas <?= e((string) $table['capacity']) ?> orang</li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="form-actions">
                <?php if ($tables !== [] && ($user['role'] ?? null) === 'pelanggan'): ?>
                    <a href="<?= e(base_url('pelanggan/booking.php')) ?>?cafe_id=<?= e((string) $cafe['id']) ?>" class="btn btn-primary">Buat reservasi</a>
                <?php elseif ($tables !== [] && $user === null): ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn btn-primary">Login untuk reservasi</a>
                <?php endif; ?>
            </div>
        </div>
    </article>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
