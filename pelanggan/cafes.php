<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

$currentUser = current_user();
$isAdmin = ($currentUser['role'] ?? null) === 'admin';
$search = trim(request_string($_GET, 'q'));
$cityFilter = trim(request_string($_GET, 'city'));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$page = $page === false ? 1 : $page;
$pageSize = 12;
$offset = ($page - 1) * $pageSize;
$conditions = ['status = :status'];
$parameters = ['status' => 'aktif'];
if ($search !== '') {
    $conditions[] = '(name LIKE :name_search OR address LIKE :address_search OR city LIKE :city_search)';
    $searchValue = '%' . $search . '%';
    $parameters['name_search'] = $searchValue;
    $parameters['address_search'] = $searchValue;
    $parameters['city_search'] = $searchValue;
}
if ($cityFilter !== '') {
    $conditions[] = 'city = :city_filter';
    $parameters['city_filter'] = $cityFilter;
}
$whereSql = ' WHERE ' . implode(' AND ', $conditions);

try {
    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM cafes' . $whereSql);
    $countStatement->execute($parameters);
    $totalCafes = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalCafes / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;

    $statement = $pdo->prepare(
        'SELECT id, name, description, address, city, phone,
                opening_time, closing_time, image_url
         FROM cafes' . $whereSql . '
         ORDER BY name ASC
         LIMIT :page_size OFFSET :offset'
    );
    foreach ($parameters as $key => $value) {
        $statement->bindValue(':' . $key, $value);
    }
    $statement->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    $cafes = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Cafe list query failed: ' . $exception->getMessage());
    throw new RuntimeException('Data kafe tidak dapat dimuat.', 0, $exception);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatTime(?string $time): string
{
    if ($time === null || $time === '') {
        return '-';
    }

    return date('H:i', strtotime($time));
}

try {
    $cityStatement = $pdo->prepare(
        'SELECT DISTINCT city
         FROM cafes
         WHERE status = :status
         ORDER BY city ASC'
    );
    $cityStatement->execute(['status' => 'aktif']);
    $cities = $cityStatement->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $exception) {
    error_log('Cafe city list query failed: ' . $exception->getMessage());
    throw new RuntimeException('Daftar kota kafe tidak dapat dimuat.', 0, $exception);
}
$csrfToken = ensure_csrf_token();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Kafe - Eating Go</title>
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/style.css')) ?>">
</head>
<body>

<?php require_once dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container">

    <div class="page-header">
        <div>
            <h1 class="page-title">Daftar Kafe</h1>
            <p class="page-subtitle">Jelajahi dan temukan tempat nongkrong terbaik di Eating Go</p>
        </div>
        <?php if ($isAdmin): ?>
            <div>
                <a href="<?= e(appUrl('admin/cafes/create.php')) ?>" class="btn btn-primary">
                    + Tambah Kafe
                </a>
            </div>
        <?php endif; ?>
    </div>

    <form action="<?= e(appUrl('pelanggan/cafes.php')) ?>" method="GET" class="form-card form-filter">
        <div class="form-row">
            <div class="form-group">
                <label for="q">Cari nama, alamat, atau kota</label>
                <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Contoh: Bandung">
            </div>
            <div class="form-group">
                <label for="city">Filter kota</label>
                <select id="city" name="city">
                    <option value="">Semua kota</option>
                    <?php foreach ($cities as $city): ?>
                        <option value="<?= e($city) ?>" <?= $cityFilter === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Cari kafe</button>
            <a href="<?= e(appUrl('pelanggan/cafes.php')) ?>" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <?php if (isset($_GET['created']) && $_GET['created'] === '1'): ?>
        <div class="alert alert-success" role="status">
            ✓ Data kafe berhasil ditambahkan!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
        <div class="alert alert-success" role="status">
            ✓ Data kafe berhasil diperbarui!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
        <div class="alert alert-success" role="status">
            ✓ Data kafe berhasil dihapus!
        </div>
    <?php endif; ?>

    <?php if ($cafes === []): ?>

        <div class="empty-state">
            <p><?= $search !== '' || $cityFilter !== '' ? 'Tidak ada kafe yang cocok dengan pencarian.' : 'Belum ada kafe aktif yang tersedia saat ini.' ?></p>
            <?php if ($isAdmin): ?>
                <a href="<?= e(appUrl('admin/cafes/create.php')) ?>" class="btn btn-primary">+ Tambah Kafe Pertama</a>
            <?php endif; ?>
        </div>

    <?php else: ?>

        <section class="cafe-grid" aria-label="Daftar kafe">

            <?php foreach ($cafes as $cafe): ?>

                <article class="cafe-card">

                    <div class="cafe-image-wrapper">
                        <?php if (!empty($cafe['image_url'])): ?>
                            <img
                                src="<?= e(appImageUrl($cafe['image_url'])) ?>"
                                alt="Foto <?= e($cafe['name']) ?>"
                                class="cafe-image"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="cafe-image-placeholder">
                                ☕
                                <span>No Image</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="cafe-body">
                        <h2 class="cafe-title"><?= e($cafe['name']) ?></h2>

                        <p class="cafe-desc">
                            <?= e($cafe['description'] ?: 'Tidak ada deskripsi kafe.') ?>
                        </p>

                        <div class="cafe-info">
                            <div class="cafe-info-item">
                                <span class="icon">📍</span>
                                <span><?= e($cafe['address']) ?>, <?= e($cafe['city']) ?></span>
                            </div>
                            <div class="cafe-info-item">
                                <span class="icon">🕒</span>
                                <span><?= e(formatTime($cafe['opening_time'])) ?> - <?= e(formatTime($cafe['closing_time'])) ?></span>
                            </div>
                            <?php if (!empty($cafe['phone'])): ?>
                                <div class="cafe-info-item">
                                    <span class="icon">📞</span>
                                    <span><?= e($cafe['phone']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="cafe-actions">
                            <a href="<?= e(base_url('pelanggan/cafe-detail.php')) ?>?id=<?= e((string) $cafe['id']) ?>" class="btn btn-primary btn-sm">
                                Detail kafe &amp; reservasi
                            </a>
                        </div>

                        <?php if ($isAdmin): ?>
                            <div class="cafe-actions">
                                <a href="<?= e(appUrl('admin/cafes/edit.php')) ?>?id=<?= e((string) $cafe['id']) ?>" class="btn btn-outline btn-sm">
                                    ✏️ Perbarui
                                </a>

                                <form action="<?= e(appUrl('admin/cafes/delete.php')) ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kafe <?= e(addslashes($cafe['name'])) ?>?');">
                                    <input type="hidden" name="id" value="<?= e((string) $cafe['id']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        🗑️ Hapus
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <nav class="form-actions pagination" aria-label="Navigasi halaman kafe">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline" href="<?= e(appUrl('pelanggan/cafes.php')) ?>?<?= e(http_build_query(['q' => $search, 'city' => $cityFilter, 'page' => $page - 1])) ?>">Sebelumnya</a>
            <?php endif; ?>
            <span>Halaman <?= e((string) $page) ?> dari <?= e((string) $totalPages) ?></span>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-outline" href="<?= e(appUrl('pelanggan/cafes.php')) ?>?<?= e(http_build_query(['q' => $search, 'city' => $cityFilter, 'page' => $page + 1])) ?>">Berikutnya</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

</body>
</html>