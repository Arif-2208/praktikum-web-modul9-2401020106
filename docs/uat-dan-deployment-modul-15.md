# Artefak UAT, Uji Keamanan, dan Checklist Deployment — Modul 15

- **Nama / NIM**: Arif Himawan Aulady / 2401020106
- **Status Deployment**: Lingkungan lokal (`http://127.0.0.1:8000` via `php artisan serve` + MySQL XAMPP) — **belum dideploy ke server staging/hosting publik**.

---

## 1. Matriks UAT (User Acceptance Testing)

Kondisi data awal: `BK001` (*Dasar PHP*, `Pemrograman`), `BK002` (*Belajar Laravel*, `Pemrograman`), kategori `Pemrograman` & `Basis Data`, serta dua akun uji lokal (`admin` dan `pembaca`).

| ID | Langkah Uji | Peran | Hasil yang Diharapkan | Hasil Aktual | Status |
| :---: | :--- | :---: | :--- | :--- | :---: |
| **U01** | Buka `/buku?cari=Laravel` | `pembaca` | Hanya `BK002` tampil, tanpa tautan Tambah maupun kolom Aksi. | Hanya baris `BK002` (*Belajar Laravel*) tampil; tidak ada tautan `Tambah Buku` maupun kolom `Aksi`. | **LULUS** |
| **U02** | Tambah `BK003` (*Pengantar SQL*, `Basis Data`) | `admin` | Baris baru muncul beserta pesan status. | Redirect ke `/buku`, tampil pesan `Buku ditambahkan.`, dan baris `BK003` muncul di katalog. | **LULUS** |
| **U03** | Ubah judul `BK003` lalu hapus `BK003` | `admin` | Perubahan tersimpan lalu baris hilang dari daftar. | Judul `BK003` berubah (`Buku diperbarui.`), kemudian setelah dihapus muncul `Buku dihapus.` dan data kembali ke `BK001` & `BK002`. | **LULUS** |
| **U04** | Akses langsung `GET /buku/create` dan `POST /buku` | `pembaca` | Ditolak `403` dan data buku tetap. | Middleware `can:kelola-buku` menolak permintaan dengan HTTP `403 Forbidden`; jumlah buku tetap 2 baris. | **LULUS** |
| **U05** | Input kode `BK001` duplikat pada form tambah | `admin` | Validasi menolak penyimpanan; data lama tetap. | Validasi menolak input kode duplikat, menampilkan pesan error pada form, dan data `BK001` (*Dasar PHP*) tidak berubah. | **LULUS** |
| **U06** | Klik `Keluar` (logout) lalu buka `/buku` | `admin` / `pembaca` | Sesi berakhir dan dialihkan ke `/login`. | Sesi dibatalkan (`invalidate` + `regenerateToken`) dan akses ke `/buku` langsung dialihkan ke `/login`. | **LULUS** |
| **U07** | Kirim form `POST` tanpa token CSRF (uji manual) | `admin` / `tamu` | Permintaan ditolak perlindungan CSRF. | Ketika input `_token` dihapus melalui DevTools lalu form dikirim, aplikasi menolak permintaan (`419 Page Expired`). | **LULUS** |

---

## 2. Catatan Siklus Perbaikan dan Uji Ulang (Retest)

- **Temuan / Issue**: Pada pengujian terintegrasi menggunakan akun baru yang dibuat langsung dengan `User::create([...])` tanpa mengisi kolom `role` dalam mass-assignment awal (seperti pada helper `akun()` di `AksesBukuTest`) atau melalui `ExampleTest` bawaan yang memanggil `/`, perlu dipastikan `User::$fillable` dan skema default `role` (`'pembaca'`) berjalan konsisten serta seluruh endpoint uji mengarah ke route aktif (`/login` dan `/buku`). Selain itu, pada pencarian dengan spasi berlebih (mis. `" Laravel "`), query `LIKE` berpotensi gagal mencocokkan judul bila input tidak dibersihkan.
- **Penyebab**: Parameter query `GET` dari pengguna sering memuat spasi awal/akhir, dan route bawaan `/` sudah digantikan oleh sistem autentikasi `/login` dan katalog `/buku`.
- **Perubahan / Perbaikan**: Menerapkan `trim((string) ($filter['cari'] ?? ''))` setelah validasi pada `BukuController@index`, memastikan `ExampleTest` memverifikasi halaman `/login` (`200 OK`), serta menambahkan `tests/Feature/AksesBukuTest.php` untuk menguji akses `tamu`, `pembaca`, dan `admin` pada `/buku` dan `/buku/create`.
- **Hasil Uji Ulang (Retest)**: Seluruh 29 pengujian otomatis (`AksesBukuTest`, `FilterKatalogTest`, `MultiRoleAuthzTest`, `AuthSessionTest`, `BukuCrudTest`, `ExampleTest`, dan `Unit\ExampleTest`) lulus **100%** tanpa error.

---

## 3. Checklist Deployment Aman & Kejujuran Status Lingkungan

| Tahap | Pemeriksaan | Status pada Proyek Ini |
| :--- | :--- | :--- |
| **Sebelum Unggah** | Seluruh kode ter-commit di Git, backup DB siap, versi PHP (`8.2.12`) & Laravel (`^12.0`) tercatat, `.env` masuk `.gitignore`. | **Terpenuhi** |
| **Konfigurasi Produksi** | Pada server staging/produksi wajib `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain, dan tidak membuat `APP_KEY` ulang pada produksi aktif. | **Terdokumentasi** *(di lokal saat ini tetap `APP_ENV=local` untuk pengembangan)* |
| **Server & Document Root** | Web server produksi (Nginx/Apache) diarahkan ke folder `public/`, izin tulis pada `storage/` & `bootstrap/cache/`. | **Terdokumentasi** |
| **Rilis** | `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` (setelah backup), `php artisan optimize`. | **Terdokumentasi** |
| **Status Aktual Demo** | Aplikasi dijalankan secara lokal (`php artisan serve` + MySQL XAMPP) karena tidak menggunakan hosting eksternal; **belum dideploy ke produksi**. | **Dilaporkan Jujur** |

---

## 4. Urutan Demonstrasi Dua Peran

1. Buka `/buku` tanpa login -> tunjukkan pengalihan otomatis ke `/login`.
2. Login sebagai **`pembaca`** -> ketik `Laravel` pada `Cari judul` dan klik `Terapkan` -> tunjukkan hanya `BK002` tampil tanpa tombol `Tambah Buku` maupun kolom `Aksi`.
3. Masih sebagai **`pembaca`**, ketik URL `http://127.0.0.1:8000/buku/create` -> tunjukkan penolakan **`403`** dari *middleware* `can:kelola-buku`.
4. Klik **`Keluar`** -> coba akses `/buku` kembali untuk membuktikan sesi telah berakhir.
5. Login sebagai **`admin`** -> tambah buku `BK003` (*Pengantar SQL*, kategori `Basis Data`), ubah judulnya, lalu hapus kembali `BK003` serta uji penolakan kode duplikat `BK001`.
6. Tampilkan hasil pengujian otomatis (`AksesBukuTest` & suite penuh), riwayat commit Git, dan status konfigurasi aplikasi tanpa rahasia (`php artisan about`).
