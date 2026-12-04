# SIPESAT — PHP Native MVC

Implementasi sederhana desain SIPESAT (Sistem Informasi Pengelolaan Sampah Terpadu) menggunakan PHP Native, pola MVC, PDO SQLite, dan Leaflet + OpenStreetMap.

## Fitur yang tersedia
- Login dan pembatasan akses berdasarkan role: admin, petugas, masyarakat.
- Dashboard statistik dan ringkasan laporan.
- Masyarakat membuat laporan dengan kategori, alamat, koordinat, deskripsi, dan foto.
- Daftar laporan sesuai hak akses pengguna.
- Admin memverifikasi/menolak laporan dan menugaskan petugas.
- Petugas memperbarui progres hingga selesai dan menambahkan catatan/foto bukti.
- Riwayat perubahan status.
- Peta titik laporan (hanya laporan yang memiliki koordinat).
- Database SQLite dibuat otomatis saat aplikasi pertama dijalankan.

## Kebutuhan
- PHP 8.1+ dengan ekstensi `pdo_sqlite`, `fileinfo`.
- Apache/Nginx atau PHP built-in server.
- Koneksi internet untuk memuat tile peta OpenStreetMap dan font.

## Menjalankan di komputer lokal
1. Ekstrak folder `sipesat-php` ke direktori web server (contoh Laragon: `C:\laragon\www\sipesat-php`).
2. Pastikan `pdo_sqlite` dan `fileinfo` aktif pada PHP.
3. Buka `config/config.php`. Nilai `BASE_URL` default `/sipesat-php/public`; sesuaikan jika nama folder atau document root berbeda.
4. Pastikan folder `database/` dan `storage/uploads/` dapat ditulis oleh PHP.
5. Akses `http://localhost/sipesat-php/public/`.

Alternatif server bawaan PHP dari folder proyek:
```bash
php -S localhost:8000 -t public
```
Lalu ubah `BASE_URL` menjadi string kosong atau `/` dan akses `http://localhost:8000`.

## Akun demo
| Role | Email | Password |
|---|---|---|
| Admin | admin@sipesat.test | password |
| Petugas | petugas@sipesat.test | password |
| Masyarakat | warga@sipesat.test | password |

## Struktur MVC
- `app/controllers`: alur request dan validasi proses.
- `app/models`: query database.
- `app/views`: tampilan.
- `app/core`: koneksi database, controller dasar, router.
- `config`: konfigurasi aplikasi.
- `database`: file SQLite otomatis.
- `public`: front controller dan aset publik.
- `storage/uploads`: foto laporan dan bukti penanganan.

## Catatan pengembangan
Ini adalah starter project pembelajaran, bukan sistem siap produksi. Sebelum dipakai secara publik, tambahkan CSRF token, pembatasan percobaan login, validasi koordinat yang lebih ketat, audit log, kebijakan privasi, backup database, konfigurasi HTTPS, dan pengamanan file upload. Status dan alur kerja juga perlu divalidasi oleh pemilik proses SIPESAT.
