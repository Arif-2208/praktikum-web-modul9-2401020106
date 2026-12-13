# Dokumen Rancangan Aplikasi Terintegrasi — Modul 13
**Praktikum Pemrograman Web (INF11197) — Katalog Buku Laboratorium**

- **Nama / NIM**: Arif Himawan Aulady / 2401020106
- **Baseline Proyek**: Hasil Modul 12 (commit `3bbfc91`, branch `main` tetap dipertahankan tanpa perubahan kode fitur)
- **Repository**: https://github.com/Arif-2208/praktikum-web-modul9-2401020106.git
- **Branch Rencana Modul 14**: `praktik/filter-buku`

---

## 1. Lembar Kebutuhan dan Pengguna

| Pengguna (Aktor) | Masalah Saat Ini (Baseline Modul 12) | Kebutuhan Terukur (Target Modul 14) |
| :--- | :--- | :--- |
| **Admin** (Petugas Laboratorium) | Daftar buku pada `/buku` sulit ditelusuri satu per satu saat jumlah buku bertambah ketika hendak memeriksa, mengubah, atau menghapus data. | Dapat mencari judul (`cari`) dan memfilter kategori (`kategori_id`) melalui `GET /buku`, sekaligus tetap dapat menambah, mengubah, dan menghapus buku. |
| **Pembaca** (Mahasiswa) | Tidak cepat menemukan buku referensi praktikum yang dicari karena belum ada fitur pencarian judul maupun penyaringan kategori. | Dapat mencari judul (`cari`) dan memfilter kategori (`kategori_id`) pada `GET /buku` secara cepat tanpa melihat maupun mengakses fungsi tulis (`403` pada URL tulis). |

**Batasan Ruang Lingkup:**
- Menggunakan HTML standar dan kontrol browser biasa tanpa CSS.
- Melanjutkan satu aplikasi dan satu repository individu dari Modul 12.
- Tidak menambah tabel baru dan tidak menambah fitur peminjaman di luar kebutuhan katalog buku.

---

## 2. Matriks Kebutuhan, Peran, dan Hak Akses

| Fitur / Route | Admin | Pembaca | Guest (Belum Login) | Kriteria Penerimaan Ringkas |
| :--- | :---: | :---: | :---: | :--- |
| Login & Logout (`/login`, `POST /logout`) | Ya | Ya | Login saja | Akun ber-hash (`Hash::make`); logout `POST` + `@csrf` mengakhiri sesi. |
| Daftar & Cari Judul (`GET /buku?cari=...`) | Ya | Ya | Redirect `/login` | `cari=Laravel` menghasilkan hanya `BK002`; input `cari` divalidasi `<= 100` karakter. |
| Filter Kategori (`GET /buku?kategori_id=...`) | Ya | Ya | Redirect `/login` | Memilih `Pemrograman` menampilkan `BK001` dan `BK002`; opsi `Semua` menampilkan seluruh kategori. |
| Tambah / Ubah / Hapus Buku (`/buku/create`, `POST`, `edit`, `PUT`, `DELETE`) | Ya | **Tidak (`403`)** | Redirect `/login` | Pembaca tidak melihat tombol aksi dan mendapat `403 Forbidden` walau mengetik URL langsung. |

---

## 3. Skema Tiga Tabel dan Integritas Data

| Entitas (Tabel) | Atribut Pokok & Tipe | Kunci, Foreign Key, dan Aturan Integritas |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `email`, `password`, `role`, `timestamps` | `id` PK; `email` UNIQUE; `password` bcrypt hash; `role` VARCHAR(20) default `'pembaca'` (`'admin'` / `'pembaca'`). |
| `kategoris` | `id`, `nama`, `timestamps` | `id` PK; `nama` UNIQUE; relasi `hasMany(Buku::class)` (satu kategori memiliki banyak buku). |
| `bukus` | `id`, `kode`, `judul`, `kategori_id`, `timestamps` | `id` PK; `kode` VARCHAR(10) UNIQUE; `kategori_id` FK `constrained('kategoris')`; relasi `belongsTo(Kategori::class)`. |

---

## 4. Rancangan Alur MVC pada Pencarian & Filter

| Tahap | Komponen MVC | Rancangan Proses & Hasil |
| :---: | :--- | :--- |
| 1 | Route (`routes/web.php`) | Permintaan `GET /buku?cari=Laravel&kategori_id=` melewati middleware `auth` menuju `BukuController@index` (route tulis tetap dilindungi `can:kelola-buku`). |
| 2 | Validasi (`BukuController@index`) | Memvalidasi query `cari` (`nullable`, `string`, `max:100`) dan `kategori_id` (`nullable`, `integer`, `exists:kategoris,id`). |
| 3 | Query Model (`Buku` & `Kategori`) | `Buku::with('kategori')` memfilter `judul` (`LIKE %cari%`) bila `cari` diisi dan `kategori_id` bila dipilih, serta mengambil `Kategori::orderBy('nama')->get()`. |
| 4 | View (`resources/views/buku/index.blade.php`) | Menampilkan form filter `GET`, mempertahankan nilai `cari` & pilihan `kategori_id`, menyembunyikan kolom `Aksi` bagi `pembaca` dengan `@can('kelola-buku')`, dan meng-escape output dengan `{{ }}`. |

---

## 5. Wireframe Rancangan Antarmuka (Acuan Modul 14 — Belum Dikodekan pada Modul 13)

Lihat juga pratinjau wireframe statis pada `docs/wireframe-modul-13.html`.

### A. Wireframe Rencana Tampilan Pembaca (`GET /buku?cari=Laravel`)
```text
+-------------------------------------------------------------------+
| http://127.0.0.1:8000/buku?cari=Laravel                           |
+-------------------------------------------------------------------+
| Rancangan Daftar Buku  [WIREFRAME RENCANA MODUL 14]               |
|                                                                   |
| Masuk sebagai Pembaca Uji (pembaca)                               |
| [ Keluar ]                                                        |
|                                                                   |
| Cari judul   [ Laravel                  ]                         |
| Kategori     [ Semua                  v ]                         |
| [ Terapkan ]                                                      |
|                                                                   |
| +--------+-----------------+--------------+                       |
| | Kode   | Judul           | Kategori     |                       |
| +--------+-----------------+--------------+                       |
| | BK002  | Belajar Laravel | Pemrograman  |                       |
| +--------+-----------------+--------------+                       |
+-------------------------------------------------------------------+
```

### B. Wireframe Rencana Tampilan Admin (`GET /buku?cari=Laravel`)
```text
+-------------------------------------------------------------------+
| http://127.0.0.1:8000/buku?cari=Laravel                           |
+-------------------------------------------------------------------+
| Rancangan Daftar Buku  [WIREFRAME RENCANA MODUL 14]               |
|                                                                   |
| Masuk sebagai Mahasiswa Praktikum (admin)                         |
| [ Keluar ]                                                        |
|                                                                   |
| Tambah Buku                                                       |
|                                                                   |
| Cari judul   [ Laravel                  ]                         |
| Kategori     [ Semua                  v ]                         |
| [ Terapkan ]                                                      |
|                                                                   |
| +--------+-----------------+--------------+--------------------+  |
| | Kode   | Judul           | Kategori     | Aksi               |  |
| +--------+-----------------+--------------+--------------------+  |
| | BK002  | Belajar Laravel | Pemrograman  | Ubah | [ Hapus ]   |  |
| +--------+-----------------+--------------+--------------------+  |
+-------------------------------------------------------------------+
```

---

## 6. Backlog Praktik Individu (Acuan Implementasi Modul 14)

| Urutan | Langkah Praktik Modul 14 | Komponen Terkait | Bukti Selesai (Definition of Done) |
| :---: | :--- | :--- | :--- |
| 1 | Membuat branch `praktik/filter-buku` dan menambahkan validasi query `GET` (`cari` `<= 100` karakter dan `kategori_id` terdaftar di `kategoris`). | Git branch, `BukuController@index` | Input tidak valid (`cari` > 100 karakter / `kategori_id` fiktif) ditolak; input valid diterima. |
| 2 | Mengimplementasikan query filter Eloquent (`with('kategori')`, filter kondisional `cari` & `kategori_id`) serta mengirim daftar `kategoris` ke view. | `BukuController@index`, `Buku`, `Kategori` | `GET /buku?cari=Laravel` hanya mengembalikan `BK002`; filter `Pemrograman` mengembalikan `BK001` & `BK002`. |
| 3 | Menambahkan form filter `GET` (`Cari judul`, dropdown `Kategori` beropsi `Semua`, tombol `Terapkan`, dan pesan data kosong) pada Blade daftar buku dengan tetap membedakan peran `@can('kelola-buku')`. | `resources/views/buku/index.blade.php` | Nilai filter tetap terpilih setelah submit; Admin melihat `Tambah Buku` & kolom `Aksi`, Pembaca tidak. |
| 4 | Menjalankan pengujian menyeluruh: CRUD Admin, filter judul & kategori pada kedua peran, validasi input salah, serta penolakan `403` Pembaca pada seluruh URL tulis. | `tests/Feature/*` & Browser | Seluruh skenario feature test lulus dan matriks uji terisi tanpa regresi keamanan Modul 11–12. |
| 5 | Menyimpan commit perubahan pada repository Git dan menyusun laporan hasil implementasi Modul 14. | Git repository & Laporan | Riwayat `git log` bersih dan bukti tangkapan layar aplikasi nyata terdokumentasi. |

---

## 7. Kriteria Penerimaan (Acceptance Criteria)

1. **Pencarian Judul oleh Pembaca**: *Diberikan* akun `pembaca` yang sudah login serta data buku `BK001` (*Dasar PHP*) dan `BK002` (*Belajar Laravel*); *ketika* mengakses `GET /buku?cari=Laravel`; *maka* hanya `BK002` yang tampil, input `Cari judul` tetap berisi `Laravel`, dan tautan `Tambah Buku` maupun kolom `Aksi` tidak ditampilkan.
2. **Filter Berdasarkan Kategori**: *Diberikan* pengguna login (`admin` atau `pembaca`) serta kategori `Pemrograman` dan `Basis Data`; *ketika* memilih kategori `Pemrograman` pada dropdown dan menekan `Terapkan`; *maka* tabel menampilkan `BK001` dan `BK002` yang berelasi dengan kategori `Pemrograman`.
3. **Filter Kosong / Pilihan Semua**: *Diberikan* pengguna login; *ketika* membuka `GET /buku` tanpa parameter atau memilih `Semua` (`kategori_id` kosong) dengan `Cari judul` kosong; *maka* seluruh baris buku pada katalog ditampilkan lengkap.
4. **Penolakan Parameter Filter Tidak Valid**: *Diberikan* pengguna login; *ketika* mengirimkan parameter `cari` melebihi 100 karakter atau `kategori_id=999` yang tidak ada pada tabel `kategoris`; *maka* validasi menolak permintaan tersebut dan mencegah eksekusi query yang tidak valid.
5. **Hak Akses Tulis Admin Saat Memfilter**: *Diberikan* akun `admin` yang login; *ketika* melakukan pencarian `GET /buku?cari=Laravel`; *maka* baris `BK002` tampil lengkap dengan tautan `Tambah Buku` serta kolom `Aksi` (`Ubah` dan `Hapus`), dan fitur tambah/ubah/hapus tetap berfungsi dengan validasi & CSRF.
6. **Pembatasan Ketat URL Tulis bagi Pembaca**: *Diberikan* akun `pembaca` yang login; *ketika* mencoba membuka `GET /buku/create` atau mengirim `POST /buku` secara langsung; *maka* middleware `can:kelola-buku` mengembalikan respons `403 Forbidden` dan data buku tidak berubah.

---

## 8. Catatan Evaluasi / Konsultasi dan Revisi Rancangan

- **Rancangan Awal (Versi 1.0)**: Form filter hanya merancang kotak teks `cari` dan dropdown `kategori_id` yang langsung memuat daftar kategori dari tabel `kategoris` tanpa pilihan kosong (`Semua`), serta belum mencantumkan aturan batas panjang string `cari` maupun penanganan tampilan saat hasil pencarian kosong.
- **Temuan Evaluasi / Konsultasi**:
  1. Tanpa opsi `<option value="">Semua</option>`, pengguna akan langsung terkunci pada kategori pertama saat menekan tombol `Terapkan`.
  2. Karena filter memakai metode `GET`, parameter URL sangat mudah dimanipulasi secara manual sehingga `cari` (`max:100`) dan `kategori_id` (`exists:kategoris,id`) wajib divalidasi di `BukuController@index`.
- **Revisi Rancangan yang Diterapkan (Versi 1.1)**:
  1. Menambahkan opsi default `Semua` (`value=""`) pada wireframe dropdown `Kategori` dan kriteria penerimaan nomor 3.
  2. Menetapkan aturan validasi eksplisit `cari` (`nullable|string|max:100`) dan `kategori_id` (`nullable|integer|exists:kategoris,id`) pada backlog nomor 1 serta kriteria penerimaan nomor 4.
  3. Menambahkan rencana informasi teks `"Data buku tidak ditemukan."` ketika kombinasi pencarian dan kategori menghasilkan 0 baris.
