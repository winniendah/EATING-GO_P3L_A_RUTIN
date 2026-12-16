# EATING-GO_P3L_A_RUTIN
Eating Go adalah platform berbasis web untuk pencarian lokasi kafe dan reservasi tempat duduk (booking seat) secara real-time.  Fitur Utama:  Pencarian daftar kafe  Reservasi tempat duduk real-time untuk pengguna terdaftar  Autentikasi login pengguna (Pelanggan) dan Admin/Karyawan kafe


## Anggota Tim
- Zaskiya Salwa Navitri - Ketua
- Anastasya Salsabila Khoirunnisa - Anggota 1
- Nur Diah Indah Claryza - Anggota 2
- Syarifah Nazwa Aulia Hikmah - Anggota 3
- Vera Friska - Anggota 4

## Teknologi
- PHP
- MySQL/MariaDB
- HTML, CSS, dan Bootstrap


## Struktur Dokumentasi
- docs/SDD: dokumen desain perangkat lunak
- docs/STD: dokumen pengujian perangkat lunak


## Menjalankan Secara Lokal

1. Letakkan repository di folder web server lokal, misalnya `D:\laragon\www\EATING-GO\EATING-GO_P3L_A_RUTIN`.
2. Jalankan Apache dan MySQL/MariaDB di Laragon.
3. Dari Laragon Terminal (Command Prompt), buka folder proyek dan siapkan skema:

   ```bat
   cd /d D:\laragon\www\EATING-GO\EATING-GO_P3L_A_RUTIN
   mysql -u root < database\schema.sql
   ```

   Untuk data contoh, jalankan `mysql -u root < database\sample_data.sql` satu kali. Jika MySQL memakai kata sandi, tambahkan `-p`.
4. Buka `http://localhost/EATING-GO/EATING-GO_P3L_A_RUTIN/`; halaman awal mengarahkan ke login. Akun pelanggan dapat dibuat melalui halaman daftar.

Koneksi lokal menggunakan nilai bawaan di `config/database.example.php`. Untuk pengaturan berbeda, atur `EATING_GO_DB_HOST`, `EATING_GO_DB_PORT`, `EATING_GO_DB_NAME`, `EATING_GO_DB_USER`, dan `EATING_GO_DB_PASSWORD`. Untuk server publik, tetapkan `EATING_GO_ENV=production`, gunakan akun database non-root dengan kata sandi, dan aktifkan HTTPS.

Setelah mengambil pembaruan skema, jalankan kembali `database\schema.sql`; perintah `CREATE TABLE IF NOT EXISTS` menambahkan tabel baru tanpa mengimpor ulang data contoh.

## Deployment dengan Docker

Docker Compose menjalankan aplikasi PHP/Apache dari `dockerfile` dan MySQL 8.0 sebagai layanan terpisah. Salin `.env.example` menjadi `.env` (PowerShell: `Copy-Item .env.example .env`), lalu ganti kedua nilai kata sandi dengan nilai acak yang kuat dan berbeda. Jalankan `docker compose up -d --build`, kemudian buka `http://localhost:8080` (atau port yang diatur melalui `APP_PORT`).

Pada inisialisasi pertama, MySQL membuat skema dari `database/schema.sql` dan mengisi data kafe serta meja dari `database/deployment_seed.sql`. Volume `eating_go_db` menyimpan data; skrip inisialisasi tidak dijalankan ulang pada volume yang sudah berisi database. Daftarkan akun melalui aplikasi, lalu jadikan admin pertama lewat database: jalankan `docker compose exec db mysql -uroot -p eating_go` dan eksekusi `UPDATE users SET role = 'admin' WHERE email = 'email-akun-anda';`. Jangan gunakan `database/sample_data.sql` pada deployment publik karena file tersebut membuat akun contoh dengan kata sandi bersama.


Untuk pemeriksaan sintaks PHP, jalankan `powershell -ExecutionPolicy Bypass -File tests\smoke.ps1 -PhpPath "D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"`.

## Struktur Aplikasi

Fitur pengelolaan kafe yang sudah tersedia berada di `pelanggan/cafes.php` dan `admin/cafes/`. Pelanggan dapat mencari kafe berdasarkan nama, kota, atau alamat. Halaman pengelolaan kafe menggunakan koneksi database di `config/database.php`; skema dan data contoh tersedia di folder `database/`.

Pelanggan dapat melihat detail kafe dan kapasitas meja, memeriksa ketersediaan berdasarkan jadwal serta jumlah tamu, membuat, mengubah, dan membatalkan reservasi mendatang, serta melihat status terbaru di riwayat. Pemesanan menggunakan durasi 1–4 jam dan status awal `menunggu`; sistem menolak meja dengan kapasitas tidak sesuai, jadwal di luar jam operasional, dan waktu yang bertabrakan dengan reservasi aktif.

Reservasi memerlukan akun pelanggan yang sudah login. Jika pelanggan lupa kata sandi, admin dapat mengatur kata sandi baru melalui menu pengelolaan akun; pengiriman email/SMS otomatis belum dikonfigurasi.

## Operasional Admin dan Karyawan

Admin dapat melihat ringkasan aplikasi pada `admin/index.php`, mengelola kafe dan akun, serta memfilter laporan reservasi berdasarkan tanggal dan status pada `admin/reports/bookings.php`. Karyawan hanya dapat mengelola kafe yang ditautkan ke akunnya: memperbarui profil, mengelola meja, dan melihat reservasi kafe tersebut.

Reservasi berstatus `menunggu` dapat dikonfirmasi atau ditolak oleh karyawan. Karena skema saat ini tidak memiliki status `ditolak`, penolakan disimpan sebagai `dibatalkan`. Reservasi yang sudah dikonfirmasi dapat ditandai selesai setelah waktu reservasinya berakhir.
