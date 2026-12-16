<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentUser = current_user();
$role = $currentUser['role'] ?? null;
$csrfToken = ensure_csrf_token();
?>

<nav class="navbar">
    <div class="nav-container">
        <a href="<?= htmlspecialchars(appUrl('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-brand">
            ☕ Eating Go
        </a>

        <ul class="nav-links">
            <?php if ($currentUser !== null && $role !== 'karyawan'): ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('pelanggan/cafes.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Daftar Kafe</a>
                </li>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('admin/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Dashboard Admin</a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('admin/cafes/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Kelola Kafe</a>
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
                <li>
                    <a href="<?= htmlspecialchars(appUrl('karyawan/cafe-profile.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Profil Kafe</a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('karyawan/seats.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Meja</a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('karyawan/booking-list.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Reservasi</a>
                </li>
            <?php elseif ($role === 'pelanggan'): ?>
                <li>
                    <a href="<?= htmlspecialchars(appUrl('pelanggan/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link">Reservasi Saya</a>
                </li>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <li>
                    <span class="nav-link nav-user">
                        👤 <?= htmlspecialchars((string) $currentUser['name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </li>
                <li>
                    <form action="<?= htmlspecialchars(appUrl('logout.php'), ENT_QUOTES, 'UTF-8') ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="nav-link nav-logout">Logout</button>
                    </form>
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