<?php require_once __DIR__ . '/../config/app.php'; ?>

<nav class="navbar">
    <div class="nav-container">
        <a href="<?= htmlspecialchars(appUrl('pelanggan/cafes.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-brand">
            ☕ Eating Go
        </a>
        <ul class="nav-links">
            <li>
                <a href="<?= htmlspecialchars(appUrl('pelanggan/cafes.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Daftar Kafe</a>
            </li>
            <li>
                <a href="<?= htmlspecialchars(appUrl('admin/cafes/create.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">+ Tambah Kafe</a>
            </li>
        </ul>
    </div>
</nav>

