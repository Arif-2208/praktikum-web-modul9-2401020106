# Aplikasi Katalog Buku Laboratorium (Modul 9 – Modul 15)

Proyek individu **Praktikum Pemrograman Web (INF11197)** — Fakultas Teknik dan Teknologi Kemaritiman.

- **Nama**: Arif Himawan Aulady
- **NIM**: 2401020106
- **Framework & Bahasa**: Laravel 12, PHP 8.2
- **Basis Data**: MySQL / MariaDB (`praktikum_web`)

---

## Ringkasan Fitur Terintegrasi
1. **Skema Relasional & Seeder (Modul 10)**: Tabel `users`, `kategoris`, dan `bukus` (`foreign key` `kategori_id` ke `kategoris.id`), beserta seeder idempoten (`KategoriSeeder` & `BukuSeeder`: `BK001 Dasar PHP` dan `BK002 Belajar Laravel`).
2. **Autentikasi & Session (Modul 11)**: Penyimpanan kata sandi ter-*hash* (`Hash::make`), login `Auth::attempt` dengan regenerasi ID sesi, logout `POST` ber-token `@csrf` (`invalidate` + `regenerateToken`), dan proteksi `Route::middleware('auth')`.
3. **Otorisasi Multi-Role & Keamanan Input (Modul 12)**: Peran `admin` dan `pembaca`, `Gate::define('kelola-buku')`, *middleware* `can:kelola-buku` (`403 Forbidden` bagi `pembaca` pada route tulis), direktif Blade `@can`, validasi unik, serta *auto-escaping* `{{ }}`.
4. **Filter & Integrasi Katalog (Modul 13–14)**: Pencarian judul (`cari`) dan filter kategori (`kategori_id`) melalui `GET /buku` yang divalidasi di `BukuController@index` dan difilter menggunakan Eloquent `when()`.
5. **UAT, Uji Otomatis, & Kesiapan Rilis (Modul 15)**: Suite pengujian otomatis (`AksesBukuTest`, `FilterKatalogTest`, `MultiRoleAuthzTest`, `AuthSessionTest`, `BukuCrudTest`) serta dokumentasi checklist deployment aman.

---

## Cara Menjalankan Aplikasi Secara Lokal

1. Salin berkas konfigurasi contoh dan sesuaikan koneksi MySQL lokal secara privat (jangan unggah `.env` ke repository):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. Buat basis data kosong `praktikum_web` pada MySQL/MariaDB lokal, lalu jalankan migrasi dan seeder:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
3. Siapkan dua akun uji lokal (`admin` dan `pembaca`) melalui `php artisan tinker` menggunakan `Hash::make()` sesuai panduan modul praktikum (kredensial aktif tidak disimpan di dalam repository).
4. Jalankan server pengembangan lokal:
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000/login` pada browser.

---

## Menjalankan Pengujian Otomatis

```bash
php artisan test --filter=AksesBukuTest
php artisan test
```

---

## Status Deployment & Catatan Keamanan Produksi
- **Status Saat Ini**: Dijalankan dan didemonstrasikan pada lingkungan lokal (`http://127.0.0.1:8000` dengan `php artisan serve` dan MySQL XAMPP) — **belum dideploy ke hosting publik** (`php artisan serve` hanya untuk pengembangan lokal, bukan layanan produksi).
- **Checklist Bila Dideploy ke Staging/Produksi**:
  - Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai domain pada `.env` privat di server.
  - Arahkan *document root* web server (Nginx/Apache) ke direktori `public/`.
  - Pastikan direktori `storage/` dan `bootstrap/cache/` memiliki izin tulis bagi web server.
  - Jalankan `composer install --no-dev --optimize-autoloader`, backup database sebelum `php artisan migrate --force`, dan jalankan `php artisan optimize`.
