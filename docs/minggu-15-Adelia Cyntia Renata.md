# READ — Membaca Kode Anggota Lain
Nama: Adelia Cyntia Renata

NIM: 10241003

## 1. Fitur yang Dipelajari

**Nama fitur:** Penilaian Pengumpulan dan Notifikasi Nilai Lewat Queue, yang dikerjakan oleh Alya Auralia NIM 10241008.

Fitur ini memungkinkan dosen pengampu memberi atau memperbarui nilai pada pengumpulan tugas mahasiswa. Saat nilai menjadi terlihat oleh mahasiswa, sistem mengirim notifikasi secara asinkron melalui antrean (queue) berbasis database, sehingga proses penyimpanan nilai tidak menunggu notifikasi selesai dibuat.

## 2. Alur Kerja Fitur

1. Dosen mengirim nilai melalui form web (`PUT /dosen/pengumpulan/{submission}/nilai`) atau melalui API (`PUT /api/v1/submissions/{submission}/grade`).
2. Request memeriksa otorisasi lewat `SubmissionPolicy::grade`, lalu memvalidasi nilai (angka, minimal 0, maksimal sesuai `max_score` tugas) dan feedback (maksimal 2000 karakter).
3. Controller web maupun API memanggil Action `GradeSubmission::handle()` yang sama, sehingga perilakunya selalu seragam.
4. Action menyimpan nilai dengan pola upsert: satu pengumpulan hanya memiliki satu nilai. Jika nilai baru dibuat, API mengembalikan status 201; jika nilai diperbarui, status 200.
5. Jika `is_published` tidak dikirim, nilai baru langsung terbit, sedangkan nilai lama dipertahankan statusnya. Menyimpan sebagai draft harus dilakukan dengan mengirim `is_published = false`.
6. Event `NilaiDiberikan` dikirim hanya ketika nilai menjadi terbit, yaitu nilai baru yang langsung terbit atau `is_published` berubah menjadi true. Mengubah skor atau feedback pada nilai yang sudah terbit tidak memicu event lagi.
7. Listener `KirimNotifikasiNilai` masuk ke antrean (tabel `jobs`). Saat worker menjalankannya, listener membaca ulang status nilai dan hanya melanjutkan jika nilai masih terbit.
8. Listener memanggil `notify()` ke mahasiswa pemilik pengumpulan dengan `NilaiDiberikanNotification`, yang juga masuk antrean sebagai job terpisah.
9. Setelah worker menjalankan job tersebut, notifikasi disimpan di tabel `notifications` (channel database).
10. Mahasiswa membuka Pusat Notifikasi, dan `MahasiswaNotifikasiService` menampilkan notifikasi berjenis `nilai`.

## 3. Bagian Kode yang Dipelajari

| File | Fungsi |
|---|---|
| `app/Actions/GradeSubmission.php` | Logika penilaian tunggal: upsert nilai, penentuan status terbit, dan pengiriman event `NilaiDiberikan`. |
| `app/Http/Controllers/GradeController.php` | Pintu masuk penilaian dari web; memanggil Action dan memberi pesan sukses. |
| `app/Http/Controllers/Api/V1/SubmissionGradeController.php` | Pintu masuk penilaian dari API; memanggil Action yang sama dan mengatur status 201/200. |
| `app/Http/Requests/StoreGradeRequest.php` | Otorisasi dan validasi nilai pada form web. |
| `app/Policies/SubmissionPolicy.php` dan `GradePolicy.php` | Hak akses penilaian: hanya dosen pengampu yang boleh menilai, admin tidak. |
| `app/Events/NilaiDiberikan.php` | Event yang menandai nilai baru terlihat oleh mahasiswa. |
| `app/Listeners/KirimNotifikasiNilai.php` | Listener berantrean yang memeriksa ulang status nilai lalu mengirim notifikasi. |
| `app/Notifications/NilaiDiberikanNotification.php` | Notifikasi database berantrean yang berisi jenis, ID tugas, dan judul tugas. |
| `app/Services/MahasiswaNotifikasiService.php` | Membaca dan menampilkan notifikasi untuk halaman Pusat Notifikasi mahasiswa. |
| `config/queue.php` dan migrasi `jobs`, `failed_jobs`, `notifications` | Konfigurasi driver `database` dan struktur tabel antrean serta notifikasi. |
| `tests/Feature/GradeApiPublishTest.php` dan `NotifikasiTest.php` | Menguji kapan notifikasi dikirim dan kapan tidak. |

## 4. Pemahaman terhadap Implementasi

Penilaian dipusatkan di satu Action, `GradeSubmission`, yang dipakai oleh controller web dan controller API. Dengan begitu aturan bisnis hanya ditulis sekali dan hasilnya sama di kedua jalur. Otorisasi dan validasi dilakukan lebih dulu di Form Request, sehingga pengguna tanpa hak akses langsung mendapat 403 sebelum validasi dijalankan.

Nilai disimpan dengan pola upsert karena kolom `grades.submission_id` bersifat unik. Kolom `submission_id` tidak ada di `$fillable`, sehingga diisi melalui relasi (`$submission->grade()->make()`), bukan lewat mass assignment.

Pengiriman notifikasi sengaja dibatasi. Event `NilaiDiberikan` hanya dikirim saat nilai benar-benar menjadi terbit, sehingga mengedit skor atau feedback pada nilai yang sudah terbit tidak membuat mahasiswa menerima notifikasi berulang. Event ini memakai `ShouldDispatchAfterCommit`, sehingga bila dikirim di dalam transaksi, event baru diteruskan setelah commit.

Pemrosesan dibagi menjadi dua job antrean. Job pertama adalah listener `KirimNotifikasiNilai`, yang membaca ulang status nilai saat worker berjalan, karena nilai bisa saja disembunyikan lagi sebelum diproses. Job kedua adalah `NilaiDiberikanNotification`, yang menyimpan notifikasi ke database. Keduanya memiliki `tries = 3` dan `backoff = [10, 60]` detik, serta `deleteWhenMissingModels = true` agar job dibuang (bukan dianggap gagal) jika data sudah dihapus. Kegagalan dicatat lewat method `failed()` ke log.

Notifikasi hanya menerima `Assignment`, bukan `Grade`, sehingga nilai dan feedback tidak ikut tersimpan di payload. Isi notifikasi hanya jenis, ID tugas, dan judul. Mahasiswa melihat nilainya dengan membuka tugas, dan akses itu dijaga policy (`GradePolicy::view`: nilai hanya terlihat jika sudah terbit dan milik mahasiswa itu sendiri).

Antrean memakai driver `database` (`QUEUE_CONNECTION=database`), sehingga worker (`php artisan queue:work`) harus berjalan. Jika tidak, job hanya menumpuk di tabel `jobs` dan notifikasi tidak terkirim tanpa pesan error. Pada pengujian, `phpunit.xml` memakai `QUEUE_CONNECTION=sync`, sehingga job langsung dijalankan di dalam test tanpa worker.

## 5. Pertanyaan yang Belum Terjawab

1. Jika nilai diterbitkan, disembunyikan, lalu diterbitkan lagi, kondisi `wasChanged('is_published')` bernilai true kembali dan event dikirim lagi. Apakah mahasiswa memang sengaja menerima notifikasi kedua dalam kasus ini?
2. Kenapa pengiriman notifikasi dipecah menjadi dua job (listener dan notification) padahal salah satunya tampaknya cukup? Apa alasan memisahkannya?
3. `NilaiDiberikan` memakai `ShouldDispatchAfterCommit`, tetapi `GradeSubmission` tidak membuka transaksi sendiri. Pada kondisi apa pengaturan ini benar-benar berpengaruh?
4. Method `messages()` di `StoreGradeRequest` memuat beberapa kunci pesan dua kali (misalnya `score.required` dan `feedback.max`, dengan teks "Feedback" dan "Masukan"). Apakah ini sisa penggabungan kode yang seharusnya dibersihkan?

## 6. Kesimpulan

Melalui kegiatan READ, saya mempelajari fitur Penilaian dan Notifikasi Nilai Lewat Queue yang bukan merupakan fitur yang saya kembangkan sendiri. Saya memahami alur dari pemberian nilai oleh dosen, penyimpanan nilai dengan pola upsert, kapan event notifikasi dikirim, pemrosesan dua tahap lewat antrean database, hingga notifikasi tampil di halaman mahasiswa. Saya juga memahami pentingnya worker yang berjalan, pembatasan hak akses lewat policy, dan alasan payload notifikasi tidak memuat nilai.