# Dokumentasi Performa KampusLMS

## 1. Kondisi dan Hasil Pengukuran

Pengukuran performa terdokumentasi dilakukan pada lingkungan lokal menggunakan seeder penuh (30 mahasiswa dan 140 submission) serta Laravel Debugbar. Pengukuran sebelum optimasi tercatat pada 3 November 2026, sedangkan pengukuran sesudah optimasi tercatat pada 4 November 2026.

| Halaman | Query sebelum | Query sesudah | Waktu sebelum (ms) | Waktu sesudah (ms) | Memori sebelum | Memori sesudah |
|---|---:|---:|---:|---:|---:|---:|
| Daftar mata kuliah | 7 | 7 | 1.100 | 1.780 | 25 MB | 25 MB |
| Detail mata kuliah | 10 | 9 | 1.140 | 2.200 | 25 MB | 26 MB |
| Daftar tugas | 8 | 8 | 1.150 | 1.450 | 25 MB | 25 MB |
| Daftar pengumpulan (dosen) | 10 | 10 | 1.130 | 2.070 | 25 MB | 25 MB |
| Rekap nilai | 7 | 7 | 515 | 1.590 | 26 MB | 26 MB |
| Dashboard mahasiswa | 5 | 5 | 465 | 1.760 | 25 MB | 25 MB |
| Dashboard dosen | 11 | 12 | 522 | 1.050 | 26 MB | 25 MB |

Hasil pengukuran tersebut menunjukkan bahwa jumlah query relatif stabil pada sebagian besar halaman, dengan penurunan satu query pada detail mata kuliah dan peningkatan satu query pada dashboard dosen. Waktu respons setelah optimasi yang tercatat lebih tinggi pada seluruh halaman dalam tabel. Dengan demikian, data pengukuran ini belum menunjukkan peningkatan waktu respons secara konsisten. Perbandingan waktu dapat dipengaruhi kondisi lingkungan dan proses pengukuran; hasil tersebut dipertahankan sebagai data pengukuran, bukan ditafsirkan sebagai bukti peningkatan kecepatan.

## 2. Analisis Halaman Detail Mata Kuliah

Halaman detail mata kuliah yang diakses sebagai dosen ditetapkan sebagai fokus analisis karena tercatat menggunakan 10 query dan memuat dua daftar mahasiswa, yaitu mahasiswa terdaftar dan belum terdaftar.

### Pengelompokan query yang tercatat

| Kelompok | Jumlah | Keterangan |
|---|---:|---|
| Framework (session, auth, route binding) | 4 | Query terkait kebutuhan framework dan request. |
| Daftar mahasiswa (terdaftar dan belum terdaftar) | 2 | Dua daftar mahasiswa yang ditampilkan pada halaman. |
| Lazy load dosen | 1 | Akses relasi dosen pada `show.blade.php` baris 65, sebagaimana dicatat pada pengukuran awal. |
| Count pada view (materials dan assignments) | 2 | Hitungan relasi materi dan tugas. |
| Badge notifikasi (`JumlahNotifikasi`) | 1 | Hitungan notifikasi yang digunakan pada halaman dosen. |
| **Total** | **10** | |

Pengelompokan ini merupakan rincian dari pengukuran yang tercatat. Kebutuhan query framework tidak diasumsikan seluruhnya dapat dihilangkan. Penggunaan eager loading atau `withCount()` dapat dipertimbangkan untuk akses relasi dan hitungan yang sesuai, dengan tetap mempertimbangkan kebutuhan tampilan dan konsistensi data.

## 3. Pemeriksaan Query dengan EXPLAIN

Pemeriksaan EXPLAIN yang tercatat dilakukan terhadap query badge notifikasi (`JumlahNotifikasi`), yang melibatkan `submissions`, `assignments`, dan `courses`, serta pemeriksaan grade melalui kondisi `NOT EXISTS`.

| Query | Type | Rows | Kesimpulan yang tercatat |
|---|---|---|---|
| Badge notifikasi (`JumlahNotifikasi`): submissions JOIN assignments JOIN courses, NOT EXISTS grades | `ref` / `ref` / `ref` / `eq_ref` | 1 / 3 / 14 / 1 | Tabel menggunakan akses index (`Using index`), tanpa full scan pada hasil pemeriksaan tersebut. Subquery `NOT EXISTS` dioptimasi MySQL menjadi anti-join. Pada ukuran data pengujian saat itu, tidak tercatat kebutuhan index tambahan untuk query tersebut. |

Kesimpulan EXPLAIN ini terbatas pada query dan kondisi data yang diperiksa, bukan penilaian menyeluruh terhadap semua query atau ukuran data produksi.

## 4. Index Database

Migration `2026_11_03_174955_add_performance_indexes_to_tables.php` menambahkan index berikut untuk mendukung pola filter dan pengurutan yang digunakan aplikasi. Migration memeriksa keberadaan index sebelum menambahkannya.

| Tabel | Kolom | Nama index | Tujuan |
|---|---|---|---|
| `assignments` | `course_id`, `status`, `due_at` | `assignments_course_status_due_idx` | Mendukung filter berdasarkan course dan status serta pengurutan berdasarkan due date. |
| `materials` | `course_id`, `created_at` | `materials_course_created_idx` | Mendukung filter materi berdasarkan course dan pengurutan berdasarkan waktu pembuatan. |
| `courses` | `lecturer_id`, `status` | `courses_lecturer_status_idx` | Mendukung pencarian course berdasarkan dosen dan status. |
| `course_user` | `user_id`, `course_id` | `course_user_user_course_idx` | Mendukung pencarian enrollment dari sisi user. |
| `users` | `role`, `name` | `users_role_name_idx` | Mendukung pencarian pengguna berdasarkan role dan pengurutan nama. |

## 5. Cache Statistik Dashboard Admin

Statistik utama dashboard admin menggunakan `Cache::remember()` dengan masa penyimpanan cache 10 menit. Cache menyimpan total dosen, total mahasiswa, total mata kuliah, total tugas, dan aktivitas hari ini.

Penghitungan statistik disusun melalui subquery scalar dalam satu query utama, termasuk dua subquery aktivitas hari ini untuk materi dan tugas terbit. Hasilnya disimpan sebagai array statistik dan digunakan kembali selama cache tersedia.

Cache statistik menggunakan key berdasarkan tanggal (`admin_dashboard_statistics_YYYY-MM-DD`) melalui `AdminDashboardCache::key()`. Penghapusan cache dilakukan melalui `AdminDashboardCache::forget()`. Apabila proses berada dalam transaksi database, penghapusan cache dijadwalkan setelah transaksi berhasil commit melalui `DB::afterCommit()`.

Ringkasan mata kuliah pada dashboard admin tetap menggunakan pagination, `with('lecturer')`, dan `withCount('students')`, serta tidak disatukan ke cache statistik.

## 6. Pencegahan Lazy Loading

Pencegahan lazy loading diaktifkan melalui `AppServiceProvider::boot()` dengan konfigurasi:

```php
Model::preventLazyLoading(! $this->app->isProduction());
```

Konfigurasi ini mencegah lazy loading pada lingkungan non-produksi untuk membantu mendeteksi akses relasi yang berpotensi menimbulkan query tambahan, termasuk pola N+1, selama pengembangan dan pengujian. Pada produksi, pencegahan tersebut tidak diaktifkan melalui konfigurasi ini.

Dokumentasi pengukuran sebelumnya mencatat penjelajahan halaman sebagai admin, dosen, dan mahasiswa dengan seeder penuh, serta tidak menemukan pelanggaran lazy loading pada sesi tersebut. Catatan ini merupakan hasil pemeriksaan yang tercatat pada dokumen pengukuran.

## 7. Bagian yang Sengaja Tidak Di-cache

Selain cache statistik dashboard admin, beberapa halaman dan komponen tidak menggunakan cache statistik tersebut karena memerlukan data yang sesuai dengan pengguna, pagination, atau perubahan aktivitas.

| Bagian | Alasan |
|---|---|
| Ringkasan mata kuliah pada dashboard admin | Menggunakan pagination sehingga data menyesuaikan halaman yang dibuka. |
| Dashboard mahasiswa | Menampilkan mata kuliah dan aktivitas berdasarkan akun mahasiswa yang sedang login. |
| Dashboard dosen | Menampilkan informasi mata kuliah dan tugas yang dikelola dosen tersebut. |
| Daftar dan detail mata kuliah | Data dapat berubah ketika mata kuliah diperbarui atau enrollment berubah. |
| Daftar tugas dan pengumpulan | Informasi tugas dan status pengumpulan dapat berubah. |
| Rekap nilai | Nilai dan umpan balik dapat berubah setelah penilaian atau pembaruan. |
| Notifikasi | Jumlah notifikasi belum dibaca dan status keterbacaan dapat berubah. |

Keputusan tersebut bertujuan menjaga agar informasi yang ditampilkan tetap sesuai dengan konteks pengguna dan perubahan data. Cache difokuskan pada statistik dashboard admin yang dihitung ulang melalui subquery dan disimpan selama 10 menit.
