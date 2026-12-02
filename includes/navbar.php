<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';

$currentUser = current_user();
$role = $currentUser['role'] ?? null;
?>

<nav class="navbar">
    <div class="nav-container">
        <a href="<?= htmlspecialchars(appUrl('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-brand">
            ☕ Eating Go
        </a>

        <ul class="nav-links">
            <li>
                <a href="<?= htmlspecialchars(appUrl('pelanggan/cafes.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Daftar Kafe</a>
            </li>

            <?php if ($role === 'admin'): ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('admin/cafes/create.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">+ Tambah Kafe</a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('admin/users/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Kelola Akun</a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('admin/reports/bookings.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Laporan</a>
                </li>
            <?php elseif ($role === 'karyawan'): ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('karyawan/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Dashboard Karyawan</a>
                </li>
            <?php elseif ($role === 'pelanggan'): ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('pelanggan/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Reservasi Saya</a>
                </li>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <li>
                    <span class="nav-link" style="font-weight: 600;">
                        👤 <?= htmlspecialchars((string) $currentUser['name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('logout.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link" style="color: #dc3545;">Logout</a>
                </li>
            <?php else: ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('login.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Login</a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('register.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Daftar</a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>