# Software Design Description (SDD)

## Ringkasan

EATING-GO adalah aplikasi PHP dengan MySQL/MariaDB untuk melihat kafe dan memesan meja. Aplikasi menggunakan halaman PHP server-rendered, sesi PHP untuk autentikasi, dan PDO prepared statements untuk akses database.

## Komponen

- `config/database.php`: koneksi PDO berdasarkan environment variables; konfigurasi lokal contoh berada di `config/database.example.php`.
- `includes/auth.php`: sesi, identitas pengguna, dan pembatasan akses berdasarkan role.
- `pelanggan/`: penjelajahan kafe, pemeriksaan ketersediaan, pembuatan reservasi, dan riwayat.
- `admin/`: pengelolaan kafe/pengguna, dashboard, dan laporan.
- `karyawan/`: profil kafe, meja, serta pengelolaan reservasi untuk kafe yang ditugaskan.
- `actions/`: endpoint mutasi formulir.

## Data dan alur reservasi

Relasi utama: `users` memiliki role, `cafes` memiliki `cafe_tables`, dan `reservations` menghubungkan pelanggan ke meja. Saat membuat reservasi, server memvalidasi waktu, kapasitas, status kafe, token CSRF, dan benturan jadwal dalam transaksi. Status yang digunakan: `menunggu`, `dikonfirmasi`, `selesai`, dan `dibatalkan`.

## Batasan operasional

Pelanggan dapat mengubah atau membatalkan reservasi mendatang yang masih menunggu atau sudah dikonfirmasi. Status dan waktu pembaruan tampil di riwayat sebagai pemberitahuan dalam aplikasi. Pengingat email/SMS dan pemulihan kata sandi mandiri memerlukan layanan pengiriman yang belum dikonfigurasi; admin dapat mengatur ulang kata sandi akun.
