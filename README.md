# KampusLMS — Kelompok 01

Sistem manajemen pembelajaran (LMS) kampus berbasis web dengan tiga peran: admin, dosen, dan mahasiswa.

**Tautan aplikasi live:** https://kampuslms-kelompok-01-production-aa7edd62.up.railway.app

Repositori: https://github.com/AdeliaIsraE/kampuslms-kelompok-01

## Anggota

| Nama | NIM | Bagian yang dikerjakan |
|---|---|---|
| Adelia Isra Ekaputri | 10241004 | Project Manager, Backend, dan Frontend. Deployment ke Railway (Dockerfile, queue worker lewat Supervisor, perbaikan seeder dan migrasi), notifikasi (lonceng navbar, tandai dibaca, optimasi query), login dengan email atau NIM/NIP, pendaftaran mahasiswa ke mata kuliah oleh admin, daftar tugas, perbandingan versi revisi (fitur diferensiasi), `DemoAccountSeeder`, test fitur, dan `performa.md` |
| Andika Putra Pratama | 10241010 | Backend. Pengumpulan tugas mahasiswa dan unduh berkas lewat Policy, skrip deployment, `deployment.md`, optimasi pagination dan query mata kuliah, zona waktu, refactor JavaScript pendaftaran mahasiswa, bukti pengujian keamanan, dokumentasi integrasi, dan perapian kode dengan Pint |
| Adelia Cyntia Renata | 10241003 | Frontend. Tampilan dashboard tiga peran, halaman notifikasi admin dan dosen, halaman rekap nilai mahasiswa, mode terang/gelap, tampilan mobile dosen dan mahasiswa, konfigurasi Tailwind/Vite, perbaikan CI, serta penyeragaman bahasa Indonesia (`lang`) |
| Ade Putri Amanda | 10241002 | Frontend. Tampilan kelola pengguna dan mata kuliah, form tambah tugas dan materi, daftar pengumpulan, tampilan mobile admin, empty state dan pagination, halaman error 419 dan 500, serta dokumentasi debugging |
| Alya Auralia | 10241008 | Backend dan keamanan. Tabel titik rawan IDOR, skrip uji otorisasi dan API, validasi serta pencarian pada pendaftaran mahasiswa, optimasi cache dashboard dan rekap nilai, template pull request, dan audit dokumentasi API, keamanan, performa, deployment, debugging, dan integrasi |

## Fitur

### Wajib

- **Autentikasi**: login dengan email atau NIM/NIP, logout, dan reset kata sandi lewat tautan email. Login dibatasi `throttle` 5 percobaan per menit.
- **Tiga peran dengan hak akses terpisah** (middleware `role:*` dan Policy): admin, dosen, mahasiswa.
- **Manajemen pengguna** (admin): CRUD pengguna.
- **Mata kuliah**: CRUD oleh admin. Dosen dan mahasiswa melihat mata kuliah masing-masing.
- **Pendaftaran peserta**: admin atau dosen pengampu menambah dan mengeluarkan mahasiswa dari mata kuliah.
- **Materi**: unggah, ubah, hapus, dan unduh berkas materi (disk privat, hak akses diperiksa di controller).
- **Tugas**: CRUD tugas beserta lampiran soal oleh admin atau dosen pengampu.
- **Pengumpulan tugas** oleh mahasiswa, dengan unduh berkas yang dilindungi `SubmissionPolicy`.
- **Penilaian**: hanya dosen pengampu yang dapat menilai (admin hanya melihat). Nilai dapat dipublikasikan atau disimpan dulu, dan mahasiswa memiliki halaman rekap nilai.
- **Notifikasi**: lonceng di navbar (diperbarui tiap 30 detik) dan pusat notifikasi per peran untuk materi baru, tugas baru, nilai, dan pengumpulan. Pengirimannya lewat event, listener, dan queue database.
- **Dashboard** per peran (admin memakai cache).
- **REST API v1** dengan Laravel Sanctum: login, `me`, mata kuliah, tugas, materi, pengumpulan, penilaian, dan notifikasi. Rinciannya ada di [`docs/api.md`](docs/api.md).
- **Empty state, pagination, dan halaman error kustom** (403, 404, 419, 500).
- **Seeder** data demo dan seeder akun demo untuk produksi.

### Diferensiasi: Riwayat dan perbandingan versi revisi pengumpulan

Setiap kali mahasiswa mengumpulkan ulang tugas, versi lama disimpan di tabel `submission_revisions`. Pengguna yang berhak (pemilik pengumpulan, dosen pengampu, admin) dapat:

- melihat riwayat seluruh versi pengumpulan,
- mengunduh berkas versi lama,
- membandingkan dua versi berdampingan lewat `/pengumpulan/{submission}/revisi/bandingkan?a=<versi>&b=<versi>`.

Otorisasinya sama dengan unduh pengumpulan (`SubmissionPolicy::view`). Pengujiannya ada di `tests/Feature/SubmissionRevisionTest.php`.

## Teknologi

Laravel 12 (PHP 8.2+), MySQL, Blade + Tailwind CSS 4 (dibangun dengan Vite), Laravel Sanctum, queue database, Docker (Apache + Supervisor), GitHub Actions untuk CI, dan Railway untuk hosting.

## Instalasi lokal

**Prasyarat:** PHP 8.2+ (ekstensi `pdo_mysql`, `mbstring`, `bcmath`, `zip`), Composer, Node.js 20+, dan MySQL.

```bash
git clone https://github.com/AdeliaIsraE/kampuslms-kelompok-01.git
cd kampuslms-kelompok-01

composer install
npm install

cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Buat database kosong (misalnya `kampuslms`), lalu atur koneksi di `.env`. Bawaan `.env.example` memakai SQLite, jadi ubah bagian ini bila ingin memakai MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kampuslms
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
```

Lanjutkan:

```bash
php artisan migrate --seed
php artisan storage:link
composer dev
```

`composer dev` menjalankan server (`http://127.0.0.1:8000`), queue worker, log, dan Vite sekaligus. Bila memakai terminal terpisah, jalankan `php artisan serve`, `php artisan queue:work`, dan `npm run dev`.

## Akun demo

Dibuat oleh `php artisan migrate --seed` (lokal). Kata sandi lokal bawaan: `password`.

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@kampuslms.test` | `password` |
| Dosen | `dosen@kampuslms.test` | `password` |
| Mahasiswa | `mahasiswa@kampuslms.test` | `password` |

## Menjalankan test

```bash
php artisan test
```

Test memakai SQLite in-memory (lihat `phpunit.xml`), jadi tidak mengganggu database lokal. Test yang sama dijalankan otomatis oleh GitHub Actions (`.github/workflows/ci.yml`) pada setiap push dan pull request.

Skrip uji manual untuk API dan otorisasi ada di `scripts/test-api.sh` dan `scripts/test-authz.sh`.

## Deployment

Aplikasi berjalan di Railway dengan deploy berbasis `Dockerfile` (`php:8.4-apache`), database MySQL bawaan Railway, serta Supervisor yang menjalankan Apache dan 2 proses `queue:work`. Setiap push ke `main` memicu deployment baru, dan `docker/start.sh` menjalankan migrasi serta cache produksi. Langkah lengkap dari nol dan kendalanya ada di [`docs/deployment.md`](docs/deployment.md).

## Struktur dokumentasi

- [`docs/api.md`](docs/api.md) — kontrak API
- [`docs/keamanan.md`](docs/keamanan.md) — titik rawan dan penanganannya
- [`docs/performa.md`](docs/performa.md) — pengukuran sebelum/sesudah
- [`docs/deployment.md`](docs/deployment.md) — langkah dan kendala
- [`docs/debugging.md`](docs/debugging.md) — bug yang ditemui
- [`docs/integrasi.md`](docs/integrasi.md) — hasil uji alur penuh