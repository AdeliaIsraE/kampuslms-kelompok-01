# READ — Membaca Kode Anggota Lain

## 1. Fitur yang Dipelajari

**Nama fitur:** Diferensiasi (Riwayat dan Perbandingan Revisi)

Fitur ini memungkinkan mahasiswa mengumpulkan ulang tugas tanpa menghilangkan file pengumpulan sebelumnya. Setiap pengumpulan akan disimpan sebagai versi baru sehingga riwayat pengumpulan dapat dilihat dan dibandingkan.

## 2. Alur Kerja Fitur

1. Mahasiswa mengumpulkan tugas melalui halaman pengumpulan.
2. Sistem menyimpan file dan informasi pengumpulan.
3. Jika mahasiswa mengumpulkan ulang, sistem membuat nomor versi baru.
4. File versi sebelumnya tetap disimpan sebagai riwayat revisi.
5. Pengguna yang memiliki hak akses dapat memilih dua versi untuk dibandingkan.
6. Sistem menampilkan perbedaan informasi kedua versi, seperti waktu pengumpulan, status keterlambatan, ukuran file, nama file, dan catatan revisi.
7. Pengguna juga dapat mengunduh file dari versi sebelumnya.

## 3. Bagian Kode yang Dipelajari

| File | Fungsi |
|---|---|
| `SubmitAssignment.php` | Mengatur proses penyimpanan pengumpulan dan pembuatan versi revisi baru. |
| `Submission.php` | Mengelola data pengumpulan terbaru serta hubungan dengan riwayat revisi. |
| `SubmissionRevision.php` | Merepresentasikan data setiap versi pengumpulan. |
| `SubmissionController.php` | Mengatur pengunduhan file dan proses perbandingan revisi. |
| `SubmissionPolicy.php` | Mengatur hak akses pengguna terhadap pengumpulan. |
| `revisions-compare.blade.php` | Menampilkan hasil perbandingan dua versi pengumpulan. |

## 4. Pemahaman terhadap Implementasi

Berdasarkan kode yang dipelajari, sistem menggunakan dua model utama, yaitu `Submission` dan `SubmissionRevision`.

Model `Submission` menyimpan informasi pengumpulan terbaru, sedangkan `SubmissionRevision` menyimpan seluruh riwayat versi pengumpulan. Hubungan keduanya menggunakan relasi one-to-many karena satu pengumpulan dapat memiliki banyak revisi.

Proses pembuatan revisi dilakukan melalui `SubmitAssignment.php`. Sistem mencari nomor versi terakhir, kemudian menambahkan satu untuk pengumpulan berikutnya. File versi lama tetap dipertahankan.

Proses perbandingan dilakukan melalui fungsi `compareRevisions()` pada `SubmissionController.php`. Sistem mengambil dua versi yang dipilih, kemudian membandingkan informasi pengumpulan sebelum menampilkannya melalui halaman Blade.

Fitur ini juga menerapkan pembatasan akses menggunakan `SubmissionPolicy`, sehingga mahasiswa hanya dapat melihat pengumpulannya sendiri, sedangkan dosen pengampu dan admin dapat mengakses sesuai kewenangannya.

## 5. Pertanyaan yang Belum Terjawab

1. Apakah terdapat alasan kenapa batas maksimal pengumpulan revisi ada di 255?


## 6. Kesimpulan

Melalui kegiatan READ, saya mempelajari fitur Diferensiasi (Riwayat dan Perbandingan Revisi) yang bukan merupakan fitur yang saya kembangkan sendiri. Saya memahami tujuan fitur, alur pengumpulan ulang, penyimpanan riwayat revisi, proses perbandingan versi, serta pembatasan hak akses berdasarkan peran pengguna.