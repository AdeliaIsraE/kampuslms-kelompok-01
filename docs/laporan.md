# Laporan Proyek KampusLMS — Kelompok 01

Ade Putri Amanda (10241002)     
Adelia Cyntia Renata (10241003)     
Adelia Isra Ekaputri (10241004)     
Alya Auralia (10241008)     
Andika Putra Pratama (10241010)

Aplikasi live: https://kampuslms-kelompok-01-production-aa7edd62.up.railway.app     
Repositori: https://github.com/AdeliaIsraE/kampuslms-kelompok-01

## 1. Pendahuluan

### 1.1 Latar belakang

Pembelajaran di kampus melibatkan banyak alur yang saling bergantung: dosen membagikan materi, memberi tugas dengan tenggat, mahasiswa mengumpulkan berkas, lalu dosen menilai dan mahasiswa melihat hasilnya. Bila alur ini tersebar di aplikasi pesan, surel, dan folder bersama, sulit memastikan siapa yang sudah mengumpulkan, siapa yang terlambat, dan nilai mana yang sudah resmi. KampusLMS dibuat sebagai satu aplikasi web yang menyatukan alur tersebut dengan pembatasan akses yang jelas untuk setiap peran.

### 1.2 Tujuan

1. Membangun LMS kampus berbasis Laravel 12 dan MySQL yang mendukung tiga peran: admin, dosen, dan mahasiswa.
2. Memastikan setiap pengguna hanya dapat mengakses data yang menjadi haknya (pembatasan berdasarkan peran dan kepemilikan data).
3. Menyediakan REST API versi 1 untuk mata kuliah, tugas, pengumpulan, penilaian, dan notifikasi.
4. Men-deploy aplikasi ke server publik dan mendokumentasikan pengujian, keamanan, serta kendalanya.

### 1.3 Ruang lingkup

Cakupan: autentikasi dan reset kata sandi, manajemen pengguna dan mata kuliah, pendaftaran peserta, materi, tugas, pengumpulan, penilaian, rekap nilai, notifikasi, dashboard per peran, REST API v1, serta fitur diferensiasi berupa riwayat dan perbandingan versi revisi pengumpulan.

Di luar cakupan: kuis daring, forum diskusi, pemeriksaan plagiarisme, dan integrasi dengan sistem akademik kampus.

## 2. Analisis kebutuhan

### 2.1 Peran

| Peran | Hak utama |
|---|---|
| Admin | Mengelola pengguna dan mata kuliah, mendaftarkan atau mengeluarkan mahasiswa, mengelola materi dan tugas, melihat nilai (tidak dapat menilai), menerima notifikasi aktivitas materi dan tugas |
| Dosen | Melihat mata kuliah yang diampu, mengelola peserta, materi, dan tugas pada mata kuliahnya sendiri, menilai pengumpulan, menerima notifikasi pengumpulan |
| Mahasiswa | Melihat mata kuliah yang diikuti, mengunduh materi dan lampiran tugas, mengumpulkan dan merevisi tugas, melihat rekap nilai yang sudah terbit, menerima notifikasi tugas baru, materi baru, dan nilai |

### 2.2 Kebutuhan fungsional

| No | Fitur | Keterangan |
|---|---|---|
| 1 | Autentikasi | Login dengan email atau NIM/NIP, logout, reset kata sandi lewat tautan |
| 2 | Manajemen pengguna | CRUD pengguna oleh admin, dengan penghapusan lunak (soft delete) |
| 3 | Mata kuliah | CRUD oleh admin, status draft, active, atau archived |
| 4 | Pendaftaran peserta | Admin atau dosen pengampu menambah dan mengeluarkan mahasiswa, dengan pencarian dan pagination |
| 5 | Materi | Berkas atau tautan, unggah dan unduh berkas melalui disk privat |
| 6 | Tugas | Judul, instruksi, tenggat, nilai maksimum, izin terlambat, status draft atau published, serta lampiran soal |
| 7 | Pengumpulan | Mahasiswa mengumpulkan berkas, sistem menandai keterlambatan, pengumpulan ulang disimpan sebagai versi baru |
| 8 | Penilaian | Skor dan umpan balik oleh dosen pengampu, nilai dapat disimpan sebagai draf lalu diterbitkan |
| 9 | Rekap nilai | Mahasiswa melihat nilai per mata kuliah, hanya yang sudah terbit |
| 10 | Notifikasi | Lonceng di navbar dan pusat notifikasi per peran, dapat ditandai sudah dibaca |
| 11 | REST API v1 | Login berbasis token, mata kuliah, tugas, materi, pengumpulan, penilaian, notifikasi |
| 12 | Diferensiasi | Riwayat versi pengumpulan, unduh versi lama, dan perbandingan dua versi berdampingan |

### 2.3 Kebutuhan nonfungsional dan batasan

- Berkas materi, lampiran tugas, dan pengumpulan tidak boleh dapat diakses lewat URL publik; unduhan harus melewati pemeriksaan hak akses.
- Batas unggah PHP di server: `upload_max_filesize` 20 MB dan `post_max_size` 25 MB.
- Satu mahasiswa hanya memiliki satu baris pengumpulan per tugas; pengumpulan ulang menambah versi, bukan baris baru.
- Notifikasi dikirim lewat queue, sehingga proses `queue:work` harus selalu berjalan di server.
- Hanya admin yang dapat mengubah data mata kuliah; dosen hanya melihat mata kuliah yang diampunya.
- Admin hanya dapat melihat nilai, bukan memberi atau mengubahnya.
- Zona waktu aplikasi Asia/Makassar.

## 3. Perancangan

### 3.1 ERD

Basis data memiliki sembilan tabel domain. Relasi antartabel:

| Tabel | Kolom penting | Relasi |
|---|---|---|
| `users` | `name`, `email` (unik), `nim_nip` (unik, nullable), `role` (admin, dosen, mahasiswa), `deleted_at` | Satu dosen mengampu banyak `courses`. Banyak mahasiswa terdaftar di banyak `courses` lewat `course_user` |
| `courses` | `code` (unik), `name`, `sks`, `status`, `lecturer_id` | Milik satu dosen (`users`), memiliki banyak `materials` dan `assignments` |
| `course_user` | `course_id`, `user_id`, `enrolled_at`, unik (`course_id`, `user_id`) | Tabel pivot pendaftaran peserta |
| `materials` | `course_id`, `uploaded_by`, `type` (file atau link), metadata berkas | Milik satu `course`, diunggah oleh satu `user` |
| `assignments` | `course_id`, `created_by`, `due_at`, `max_score`, `allow_late`, `status`, lampiran | Milik satu `course`, memiliki banyak `submissions` |
| `submissions` | `assignment_id`, `user_id`, `file_path`, `submitted_at`, `is_late`, unik (`assignment_id`, `user_id`) | Satu per mahasiswa per tugas, menunjuk versi terbaru, memiliki satu `grade` dan banyak `submission_revisions` |
| `submission_revisions` | `submission_id`, `version_number`, berkas, `note`, `is_late`, unik (`submission_id`, `version_number`) | Riwayat setiap versi pengumpulan |
| `grades` | `submission_id` (unik), `graded_by`, `score`, `feedback`, `is_published` | Satu nilai per pengumpulan |
| `notifications` | `type`, `notifiable` (polimorfik), `data`, `read_at` | Notifikasi database bawaan Laravel |

Tabel pendukung: `personal_access_tokens` (Sanctum), `jobs` dan `failed_jobs` (queue), `sessions`, `cache`, `password_reset_tokens`, dan `notifikasi_admin_dibaca` (penanda notifikasi admin yang sudah dibaca, unik per `user_id`, `jenis`, `item_id`).

Indeks tambahan ditambahkan lewat migrasi `add_performance_indexes_to_tables` pada `assignments`, `materials`, `courses`, `course_user`, dan `users`.

<img src="image/ERD.png">

### 3.2 Struktur route

Route web dibagi menjadi grup publik (login, reset kata sandi, halaman tentang) dan grup `auth`. Di dalam grup `auth`, route dikelompokkan per peran dengan middleware `role:admin`, `role:dosen`, dan `role:mahasiswa`, masing-masing berprefix dan bernama sesuai perannya (misalnya `admin.mata-kuliah.index`).

| Kelompok | Contoh route | Catatan |
|---|---|---|
| Publik | `GET /`, `POST /login`, `/lupa-password`, `/reset-password/{token}` | Login dan reset dibatasi `throttle:5,1` |
| Bersama (login) | `/pengumpulan/{submission}/unduh`, `/materi/{material}/unduh`, `/tugas/{assignment}/lampiran`, `/notifikasi/belum-dibaca` | Hak akses sebenarnya diperiksa Policy di controller |
| Admin | `admin/users`, `admin/mata-kuliah`, materi dan tugas bertingkat, notifikasi | CRUD penuh |
| Dosen | `dosen/mata-kuliah` (hanya index dan show), `dosen/pengumpulan/{submission}/nilai` | Penilaian hanya dosen pengampu |
| Mahasiswa | `mahasiswa/nilai`, `mahasiswa/tugas/{assignment}/kumpul` | Materi dan tugas hanya index dan show |

Route materi dan tugas memakai resource bertingkat (`mata-kuliah.materi`, `mata-kuliah.tugas`) dengan `scopeBindings()` dan `shallow()`.

### 3.3 Kontrak API

Base path `/api/v1`. Dokumentasi lengkap (format respons, kode galat, contoh permintaan) ada di `docs/api.md`.

| Metode | Endpoint | Fungsi |
|---|---|---|
| POST | `/auth/login` | Login, mengembalikan token Sanctum (publik, `throttle:api-login`) |
| POST | `/auth/logout` | Mencabut token |
| GET | `/me` | Profil pengguna |
| GET | `/courses`, `/courses/{course}` | Daftar dan detail mata kuliah |
| GET | `/courses/{course}/assignments`, `/courses/{course}/materials` | Tugas dan materi per mata kuliah |
| POST, PUT/PATCH, DELETE | `/assignments`, `/assignments/{assignment}` | Kelola tugas |
| GET, POST | `/assignments/{assignment}/submissions` | Daftar dan kirim pengumpulan |
| PUT | `/submissions/{submission}/grade` | Menilai pengumpulan |
| GET, POST | `/notifications`, `/notifications/{id}/read` | Daftar dan tandai notifikasi |

Semua endpoint selain login dilindungi `auth:sanctum` dan `throttle:api-umum` (60 permintaan per menit per pengguna). Galat memakai kode HTTP standar: 401, 403, 404, 422 (validasi), dan 429 (batas laju).

## 4. Implementasi

### 4.1 Teknologi

Laravel 12 (PHP 8.2 ke atas, produksi memakai PHP 8.4), MySQL, Blade dengan Tailwind CSS 4 dan Vite untuk antarmuka, Laravel Sanctum untuk API, queue dan cache dan sesi berbasis database, Docker (Apache dan Supervisor), GitHub Actions untuk CI, dan Railway untuk hosting.

### 4.2 Arsitektur

Aplikasi mengikuti pola MVC Laravel dengan beberapa lapisan tambahan: Form Request untuk validasi, Policy untuk otorisasi per objek, kelas Action (`SubmitAssignment`, `GradeSubmission`) untuk logika bisnis, Event dan Listener dengan Notification untuk notifikasi, Service untuk pembentukan feed notifikasi per peran, dan kelas Support untuk pemformatan serta cache.

### 4.3 Keputusan penting dan alasannya

| Keputusan | Alasan |
|---|---|
| Otorisasi memakai Policy dan `Gate::authorize()`, bukan hanya middleware peran | Middleware `role:dosen` meloloskan semua dosen, sehingga dosen A bisa mengubah mata kuliah dosen B dengan mengganti ID di URL. Policy memeriksa kepemilikan per objek |
| Route bertingkat memakai `scopeBindings()` | Memastikan `{material}` atau `{assignment}` hanya di-resolve dari mata kuliah induknya, sehingga ID dari mata kuliah lain tidak dapat dipakai |
| Berkas disimpan di disk privat (`storage/app/private`) dan diunduh lewat controller | Berkas tidak punya URL publik; setiap unduhan melewati pemeriksaan Policy |
| Logika pengumpulan dan penilaian ditaruh di kelas Action yang dipakai bersama oleh controller web dan controller API | Aturan seperti pembuatan versi revisi dan penandaan terlambat hanya ditulis satu kali, sehingga web dan API tidak bisa berbeda perilaku |
| `submissions` unik per (tugas, mahasiswa) dan versi lama disimpan di `submission_revisions` | Daftar pengumpulan dan penilaian tetap sederhana (satu baris per mahasiswa), sementara riwayat tidak hilang. Ini dasar fitur diferensiasi |
| Nilai memiliki flag `is_published` | Dosen dapat menyimpan nilai sebagai draf. Nilai draf tidak ditampilkan ke mahasiswa baik di web maupun API |
| Queue berbasis database dengan Supervisor di server | Tidak perlu layanan tambahan seperti Redis, dan notifikasi tidak memperlambat respons pengguna. Konsekuensinya, worker harus dijaga tetap hidup |
| API berversi (`/v1`) dengan token Sanctum dan pembatas laju terpisah untuk login | Perubahan kontrak di masa depan tidak merusak klien lama, dan login dilindungi dari tebakan kata sandi |
| `Model::preventLazyLoading()` di lingkungan non-produksi | Akses relasi yang memicu query N+1 langsung menjadi galat saat pengembangan, bukan baru terasa di produksi |
| Statistik dashboard admin disimpan di cache 10 menit dan dihitung dengan satu query | Dashboard admin menghitung banyak total sekaligus, dan angka tersebut tidak perlu real-time |
| MySQL di produksi, SQLite in-memory untuk test | Test berjalan cepat dan tidak menyentuh data lokal. Risikonya, perbedaan perilaku antara kedua basis data tidak ikut teruji |
| Deployment memakai Docker multi-stage di Railway | Build aset Vite dan lingkungan PHP produksi terdefinisi dalam repositori, sehingga hasil deploy dapat diulang |

### 4.4 Fitur diferensiasi: riwayat dan perbandingan revisi

Setiap pengumpulan, termasuk yang pertama, dicatat sebagai versi (v1, v2, dan seterusnya) di `submission_revisions`. Baris `submissions` selalu menunjuk versi terbaru, sedangkan berkas versi lama tidak dihapus. Pemilik pengumpulan, dosen pengampu, dan admin dapat melihat riwayat, mengunduh versi lama, dan membandingkan dua versi berdampingan (waktu kumpul, status terlambat, ukuran dan nama berkas, serta catatan revisi) lewat `/pengumpulan/{submission}/revisi/bandingkan?a=<versi>&b=<versi>`. Hak aksesnya sama dengan unduh pengumpulan (`SubmissionPolicy::view`).

## 5. Pengujian

### 5.1 Pengujian otomatis

Test ditulis dengan PHPUnit 11 sebagai Feature Test dan dijalankan dengan `php artisan test` memakai SQLite in-memory. CI di GitHub Actions menjalankan test yang sama pada setiap push dan pull request.

| Berkas test | Jumlah test | Cakupan |
|---|---:|---|
| `AuthTest` | 7 | Login, logout, pembatasan akses berdasarkan peran |
| `CourseTest` | 7 | CRUD mata kuliah dan visibilitas per peran |
| `EnrollmentTest` | 6 | Pendaftaran dan pengeluaran peserta |
| `MaterialTest` | 7 | Unggah, unduh, dan otorisasi materi |
| `MateriNotifikasiTest` | 5 | Notifikasi materi baru |
| `AssignmentTest` | 5 | CRUD tugas dan lampiran |
| `SubmissionTest` | 5 | Pengumpulan dan penandaan terlambat |
| `SubmissionRevisionTest` | 12 | Versi revisi, unduh versi lama, perbandingan |
| `GradeTest` | 8 | Penilaian, nilai draf dan terbit, rekap mahasiswa |
| `GradeApiPublishTest` | 5 | Publikasi nilai lewat API |
| `NotifikasiTest` | 5 | Notifikasi dan tanda sudah dibaca |
| `DatabaseSeederTest` | 3 | Seeder data demo |
| `DemoAccountSeederTest` | 9 | Seeder akun demo dan pengaman produksi |
| **Total** | **84** | |

Hasil yang tercatat pada `docs/keamanan.md`: 80 test lulus, 245 assertion, 0 gagal. Sejak pencatatan itu test bertambah menjadi 84 (dihitung dari berkas test). **Catatan untuk kelompok: jalankan `php artisan test` sekali lagi sebelum pengumpulan dan ganti angka ini dengan hasil terbaru, lalu lampirkan keluarannya di bagian 10.**

### 5.2 Pengujian manual alur penuh

Alur penuh diuji pada Minggu 15 (`docs/integrasi.md`) dengan 20 mahasiswa: admin membuat mata kuliah dan mendaftarkan mahasiswa, dosen mengunggah materi dan membuat tugas, mahasiswa menerima notifikasi, mengumpulkan tugas, dosen menilai, mahasiswa melihat rekap nilai, dan admin memeriksa ringkasan mata kuliah. Hasilnya: 15 mahasiswa tepat waktu, 3 terlambat, 2 tidak mengumpulkan, dan seluruh sembilan tahap berstatus berhasil.

### 5.3 Cakupan dan batasan

- Pengujian otomatis hanya berupa Feature Test. Unit test hanya berisi contoh bawaan Laravel, jadi kelas seperti `FormatTanggal` dan `FormatAngka` belum diuji tersendiri.
- Belum ada ukuran cakupan kode (code coverage) yang terekam, sehingga kami tidak dapat menyebut persentase cakupan.
- Pengujian manual hanya mencatat alur yang berhasil. Dokumen integrasi tidak mencatat skenario gagal seperti mahasiswa membuka tugas milik kelas lain.
- Pengujian beban tidak dilakukan.

## 6. Keamanan

### 6.1 Titik rawan dan penanganannya

Pada Minggu 5 kami mendata route yang menerima ID dan menilai risiko IDOR (Insecure Direct Object Reference). Awalnya seluruh route berstatus "belum ada" pengaman. Daftar kemudian diperbarui menjadi 34 baris setelah materi, tugas, pengumpulan, penilaian, dan API ditambahkan. Ringkasan pola penanganannya (rincian per route ada di `docs/keamanan.md`):

| Titik rawan | Risiko | Penanganan |
|---|---|---|
| Mata kuliah dan pengguna dengan ID di URL | Mengubah atau menghapus data orang lain dengan mengganti ID | Middleware `auth` dan `role:*` pada grup route, `CoursePolicy` dengan `Gate::authorize()` |
| Route duplikat tanpa prefix peran (`mata-kuliah/{id}`, `users/{id}`) | Menjadi jalan pintas yang melewati penjagaan grup | Route duplikat dihapus |
| Halaman daftar menampilkan semua data | Kebocoran tingkat daftar | Scope `visibleTo($user)` menyaring di level query |
| Materi dan tugas bertingkat | Memakai ID materi atau tugas dari mata kuliah lain | `scopeBindings()` ditambah Policy |
| Unduh materi, lampiran tugas, dan berkas pengumpulan | Menebak ID untuk mengunduh berkas orang lain | Disk privat, `Gate::authorize('view', ...)`, dan pemeriksaan keberadaan berkas |
| Penilaian | Dosen lain atau admin mengubah nilai | `StoreGradeRequest` memeriksa `SubmissionPolicy::grade`, diteruskan ke `GradePolicy` |
| Pendaftaran peserta | Dosen non-pengampu mengelola peserta mata kuliah lain | `Gate::authorize('manageEnrollment')` dan `whereNumber()` pada parameter |
| Nilai draf | Mahasiswa melihat nilai yang belum diterbitkan | Rekap dan API hanya memuat nilai dengan `is_published` benar |
| Percobaan login berulang | Tebakan kata sandi | `throttle:5,1` pada login web, pembatas laju `api-login` pada API |
| Penanganan masukan | Masukan tak terduga, termasuk array pada kolom surel | Form Request, dan pembatas laju memeriksa tipe masukan sebelum memakainya |

### 6.2 Keamanan produksi

Daftar periksa di `docs/deployment.md` mencakup `APP_DEBUG=false`, `/.env`, log, dan `composer.json` yang tidak dapat diakses, HTTPS aktif dengan pengalihan dari HTTP, cookie sesi aman, kata sandi akun demo yang diambil dari `DEMO_PASSWORD`, dan berkas pengumpulan yang membutuhkan login. `DemoAccountSeeder` menolak berjalan di produksi bila kata sandi masih `password` atau kurang dari 12 karakter.

### 6.3 Yang belum tertangani

- `UserPolicy` tidak dibuat. Pengelolaan pengguna hanya dijaga middleware `role:admin`, dengan asumsi seluruh admin berhak yang sama. Bila kelak ada admin dengan tingkat berbeda, pemeriksaan per objek perlu ditambahkan.
- Pengujian keamanan masih berupa test fungsional dan skrip (`scripts/test-authz.sh`). Belum ada pengujian penetrasi atau pemindaian kerentanan otomatis.

## 7. Deployment

### 7.1 Arsitektur server

| Komponen | Nilai |
|---|---|
| Platform | Railway, deploy berbasis Dockerfile, region US East (Virginia) |
| Image | `php:8.4-apache` (PHP 8.4.27, Laravel 12.71.0) |
| Web server | Apache 2 `mpm_prefork` dengan `mod_rewrite`, document root `public/` |
| Database | MySQL bawaan Railway lewat jaringan privat |
| Aset | Vite dan Tailwind dibangun pada stage pertama (`node:20-alpine`) |
| Proses latar | Supervisor menjalankan Apache dan 2 proses `queue:work` |
| Session, queue, cache | Database |
| Batas unggah | 20 MB per berkas |

Alur deploy: push ke `main` memicu Railway membangun image, lalu `docker/start.sh` menjalankan migrasi, membuat cache produksi, `storage:link`, dan memulai Supervisor.

### 7.2 Kendala selama deployment

| Kendala | Penyebab | Solusi |
|---|---|---|
| Build gagal | `Dockerfile` berukuran 0 byte | Menulis Dockerfile multi-stage |
| Semua halaman 500 "Vite manifest not found" | `public/build` tidak ada di repositori dan Dockerfile tidak menjalankan `npm run build` | Menambah stage Node untuk build aset |
| CSS dan JS tidak termuat (mixed content) | Laravel tidak mengenali HTTPS dari proxy Railway | `trustProxies(at: '*')` di `bootstrap/app.php` |
| Aplikasi crash saat start | `.env` lokal dan cache paket dev ikut tersalin ke image | `.dockerignore` yang mengecualikan berkas tersebut |
| Notifikasi tidak muncul | Tidak ada proses `queue:work` | Menjalankan worker lewat Supervisor |
| Data demo bertambah tiap redeploy | `db:seed` ikut berjalan pada setiap start | Seeder dikeluarkan dari perintah start, akun demo dibuat lewat `DemoAccountSeeder` |
| Migrasi gagal tetapi deploy tampak sukses | `\|\| true` pada perintah migrasi menelan galat | `\|\| true` dihapus |
| Berkas unggahan hilang setelah redeploy | Filesystem container bersifat sementara | Volume Railway pada `storage/app/private` |
| Unggah berkas gagal di server | Konfigurasi Dockerfile belum mendukung unggahan | Penyesuaian konfigurasi PHP pada Dockerfile |

## 8. Refleksi

> Bagian ini disusun dari bukti di repositori (riwayat Git, `docs/performa.md`, `docs/debugging.md`, `docs/deployment.md`). Kelompok sebaiknya membacanya bersama dan menambahkan pengalaman yang tidak tercatat di repositori.

### 8.1 Apa yang berhasil

- **Otorisasi berlapis.** Kombinasi middleware peran, Policy, `scopeBindings()`, dan penyaringan di level query membuat setiap route yang menerima ID memiliki pengaman yang dapat ditunjuk satu per satu di tabel IDOR.
- **Fitur diferensiasi berjalan dan teruji.** Riwayat dan perbandingan revisi memiliki 12 test dan memakai otorisasi yang sama dengan unduh pengumpulan.
- **Logika bersama untuk web dan API.** Kelas Action dipakai oleh controller web dan API, sehingga aturan pengumpulan dan penilaian tidak ditulis dua kali.
- **Test menangkap bug nyata.** Kebocoran nilai draf di rekap mahasiswa ditemukan oleh test (dari 51 test, satu gagal), bukan oleh pengguna.
- **Aplikasi berhasil berjalan di server publik** dan alur penuh dengan 20 mahasiswa lolos pengujian manual.

### 8.2 Apa yang tidak berhasil

- **Optimasi performa tidak menghasilkan peningkatan yang dapat dibuktikan.** Pada `docs/performa.md`, waktu respons setelah optimasi justru lebih tinggi pada ketujuh halaman yang diukur (misalnya dashboard mahasiswa 465 ms menjadi 1.760 ms dan rekap nilai 515 ms menjadi 1.590 ms), sedangkan jumlah query nyaris tidak berubah. Pengukuran dilakukan di laptop dengan Debugbar aktif pada dua hari berbeda, sehingga kondisi tidak setara. Kesimpulan jujurnya: kami tidak tahu apakah optimasi membantu. Yang terbukti hanya satu query lebih sedikit pada detail mata kuliah.
- **Keamanan dibangun setelah fitur, bukan bersama fitur.** Tabel IDOR awal menunjukkan semua route belum terlindungi, dan Policy baru ditambahkan di Minggu 7. Bug nilai draf yang tampil ke mahasiswa menunjukkan penyaringan status terbit awalnya terlewat.
- **Deployment dilakukan terlambat dan banyak kendala sederhana.** Dockerfile kosong, build aset terlewat, worker tidak jalan, berkas hilang tiap redeploy. Kendala-kendala ini baru muncul setelah aplikasi dijalankan di server, padahal sebagian dapat ditemukan lebih awal bila deploy dicoba sejak fitur pertama. Selain itu, `deploy.sh` masih menetapkan branch bawaan `andika`, sedangkan dokumentasi menyebut `main`; ketidakkonsistenan ini belum kami rapikan.
- **Pengujian terbatas.** Tidak ada unit test, tidak ada ukuran cakupan, dan pengujian manual hanya mencatat alur yang berhasil.
- **Kontribusi tidak merata dan Project Manager menjadi penulis kode terbanyak.** Dari 186 commit non-merge, Adelia Isra menulis 62 (sekitar 33%), Andika 41, Renata 38, Ade Putri 25, dan Alya 19. Sebagian besar pekerjaan menumpuk pada satu orang yang juga bertugas mengoordinasi, dan satu commit berasal dari akun di luar kelompok.
- **Dokumentasi tidak selalu sinkron dengan kode.** Panduan deployment awal memakai email demo yang tidak ada di seeder, dan beberapa dokumen mingguan memuat kekeliruan penulisan (misalnya judul tugas "Minggu 14" pada dokumen pengujian Minggu 15).

### 8.3 Yang akan dilakukan berbeda

1. **Deploy pada minggu pertama**, lalu deploy ulang setiap fitur selesai, agar masalah lingkungan muncul saat masih kecil.
2. **Menulis Policy dan test otorisasi bersamaan dengan fitur**, tidak menunggu tabel IDOR berisi "belum ada".
3. **Mengukur performa dengan cara yang dapat dibandingkan**: data dan mesin yang sama, beberapa kali pengukuran dengan nilai tengah, dan tanpa Debugbar saat mengukur waktu.
4. **Membagi pekerjaan per fitur dari antarmuka sampai basis data**, bukan per lapisan, agar tidak ada anggota yang hanya menggarap tampilan sementara logika menumpuk pada satu orang.
5. **Menetapkan review pull request silang** dan aturan commit kecil sejak awal, serta menyeragamkan identitas Git setiap anggota sehingga riwayat mencerminkan kontribusi sebenarnya.
6. **Menambahkan unit test dan mencatat cakupan** supaya klaim "seluruh test lulus" disertai ukuran seberapa banyak kode yang diuji.

## 9. Pembagian kerja

| Nama | NIM | Bagian yang dikerjakan |
|---|---|---|
| Adelia Isra Ekaputri | 10241004 | Project Manager dan penyumbang kode terbanyak. Deployment ke Railway (Dockerfile, Supervisor, perbaikan seeder dan migrasi), notifikasi, login dengan email atau NIM/NIP, pendaftaran mahasiswa oleh admin, daftar tugas, perbandingan versi revisi, `DemoAccountSeeder`, test fitur, dan `performa.md` |
| Andika Putra Pratama | 10241010 | Backend. Pengumpulan tugas dan unduh berkas lewat Policy, skrip deployment dan `deployment.md`, optimasi pagination dan query, zona waktu, refactor JavaScript pendaftaran, bukti pengujian keamanan, dokumentasi integrasi, dan Pint |
| Adelia Cyntia Renata | 10241003 | Frontend. Dashboard tiga peran, halaman notifikasi admin dan dosen, rekap nilai mahasiswa, mode terang dan gelap, tampilan mobile, konfigurasi Tailwind dan Vite, perbaikan CI, dan penyeragaman bahasa Indonesia |
| Ade Putri Amanda | 10241002 | Frontend. Tampilan kelola pengguna dan mata kuliah, form tugas dan materi, daftar pengumpulan, tampilan mobile admin, empty state dan pagination, halaman error 419 dan 500, dan dokumentasi debugging |
| Alya Auralia | 10241008 | Backend dan keamanan. Tabel titik rawan IDOR, skrip uji otorisasi dan API, validasi dan pencarian pendaftaran mahasiswa, optimasi cache dashboard dan rekap nilai, template pull request, dan audit dokumentasi |

Jumlah commit non-merge (`git shortlog`, identitas Git digabung per orang): Adelia Isra 62, Andika 41, Renata 38, Ade Putri 25, Alya 19.

## 10. Lampiran

Berkas pendukung berada di folder `docs/` repositori:

| Lampiran | Berkas |
|---|---|
| A. Kontrak API | `docs/api.md` |
| B. Daftar titik rawan IDOR dan pengujian keamanan | `docs/keamanan.md` |
| C. Pengukuran performa sebelum dan sesudah | `docs/performa.md` |
| D. Langkah deployment dan kendala | `docs/deployment.md` |
| E. Bug yang ditemui dan perbaikannya | `docs/debugging.md` |
| F. Hasil uji alur penuh beserta tangkapan layar | `docs/integrasi.md`, folder `docs/image` |
| G. Riwayat commit (`git shortlog`) | `docs/shortlog-nama.png`, `docs/shortlog-email.png` |

**Yang masih perlu dilampirkan oleh kelompok sebelum pengumpulan:**

- Keluaran terbaru `php artisan test` (tangkapan layar atau teks).
- Tangkapan layar tiap peran (admin, dosen, mahasiswa), halaman perbandingan revisi, dan halaman error kustom.
- Diagram ERD visual yang digambar dari tabel pada bagian 3.1 (misalnya dengan dbdiagram.io atau MySQL Workbench).