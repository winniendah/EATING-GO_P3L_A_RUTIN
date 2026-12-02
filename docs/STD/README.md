# Software Test Description (STD)

## Pemeriksaan otomatis

Jalankan pemeriksaan sintaks dan endpoint placeholder dari root repository:

```powershell
powershell -ExecutionPolicy Bypass -File tests\smoke.ps1 -PhpPath "D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"
```

## Kasus uji manual

| Area | Kasus | Hasil yang diharapkan |
| --- | --- | --- |
| Akses | Buka halaman operasional tanpa login | Dialihkan ke login |
| Akun | Daftar dengan email yang valid dan kata sandi cocok | Akun pelanggan dibuat dengan hash kata sandi |
| Akun | Daftar dengan token CSRF salah, email duplikat, atau kata sandi kurang dari 8 karakter | Ditolak dengan pesan validasi |
| Kafe | Cari berdasarkan nama/kota/alamat dan lanjutkan halaman | Hasil cocok, filter tetap saat pindah halaman |
| Reservasi | Buat reservasi dengan jadwal bentrok atau kapasitas berlebih | Ditolak; tidak ada reservasi ganda |
| Reservasi | Pelanggan mengubah jadwal mendatang miliknya | Jadwal disimpan dan status kembali menjadi `menunggu` |
| Reservasi | Pelanggan membatalkan reservasi mendatang miliknya | Status menjadi `dibatalkan` |
| Reservasi | Pelanggan mencoba membatalkan reservasi milik pengguna lain atau yang sudah dimulai | Ditolak |
| Operasional | Karyawan mengubah status reservasi di kafe yang ditugaskan | Status tampil di riwayat pelanggan; akses kafe lain ditolak |
| Daftar | Buka laporan, daftar akun, atau daftar reservasi dengan banyak data | Maksimal 25 baris per halaman dan filter dipertahankan |

Kasus mutasi sebaiknya dijalankan pada database uji, bukan database produksi.
