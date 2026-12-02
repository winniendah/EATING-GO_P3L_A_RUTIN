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


1. Clone repository.
2. Siapkan web server dan database lokal.
3. Buat database sesuai skrip di folder database.
4. Sesuaikan konfigurasi database lokal.


## Catatan
Petunjuk instalasi dan penggunaan akan diperbarui
sesuai perkembangan proyek.

## Struktur Aplikasi

Fitur pengelolaan kafe yang sudah tersedia berada di `pelanggan/cafes.php` dan `admin/cafes/`. Halaman pengelolaan kafe menggunakan koneksi database di `config/database.php`; skema dan data contoh tersedia di folder `database/`.

Folder pelanggan, admin pengguna, karyawan, autentikasi, dan reservasi sudah disiapkan sebagai kerangka. Halaman kerangka yang belum memiliki implementasi akan menampilkan status bahwa fiturnya belum tersedia.
