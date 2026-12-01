Nama    : Ade Putri Amanda

NIM     : 10241002

# Read → Break → Fix → Build #

## READ - Baca kode anggota lain (45 menit)

Berpasangan, bergantian:

1. A membuka satu fitur yang ia tulis, menjelaskan alurnya ke B.

2. B bertanya sampai bisa menjelaskan ulang fitur itu tanpa bantuan A.
Bertukar peran.

3. Catat di docs/minggu-15-<nama>.md: fitur apa yang Anda pelajari, dan pertanyaan apa yang belum terjawab.

Setiap anggota harus bisa menjelaskan minimal satu fitur yang bukan tulisannya di UAS.

Jawab: 

Catatan: Pada kegiatan READ ini, dilakukan pertukaran peran untuk mempelajari fitur yang dikembangkan oleh anggota lain. Pada bagian ini, saya mempelajari fitur milik Andika, yaitu *Unduh Berkas Aman dan Pencegahan IDOR*.

## READ - Unduh Berkas Aman dan Pencegahan IDOR

## 1. Deskripsi Fitur

Fitur ini dibuat agar lampiran tugas hanya bisa diunduh oleh pengguna yang memiliki izin. Selain itu, fitur ini juga mencegah IDOR (_Insecure Direct Object Reference_), yaitu celah keamanan yang memungkinkan pengguna mengakses data atau berkas milik orang lain dengan cara menebak atau mengganti ID pada URL.

## 2. Implementasi Fitur

Berdasarkan kode yang saya pelajari, fitur ini diterapkan pada dua file utama:

- `app/Http/Controllers/AssignmentController.php`
- `app/Policies/AssignmentPolicy.php`

Beberapa bagian penting dari implementasinya:

1. **Penyimpanan berkas:** Lampiran tugas disimpan di penyimpanan privat menggunakan disk `local`, tepatnya di `storage/app/private`. Dengan begitu, berkas tidak bisa diakses langsung melalui URL publik.
   
2. **Pemeriksaan akses:** Sebelum mengunduh berkas, method `download()` menjalankan `Gate::authorize('view', $assignment)` untuk memastikan pengguna memiliki izin melihat tugas tersebut.
   
3. **Aturan akses mahasiswa:** Mahasiswa hanya boleh mengakses lampiran jika sudah terdaftar pada mata kuliah, mata kuliah berstatus aktif, dan tugas sudah dipublikasikan.
   
4. **Aturan akses admin dan dosen:** Admin dan dosen hanya bisa mengakses tugas dari mata kuliah yang mereka kelola.
   
5. **Pemeriksaan berkas:** Sistem memastikan lampiran memiliki lokasi penyimpanan dan berkasnya benar-benar tersedia sebelum proses unduh dilakukan.

6. **Keamanan unduhan:** Respons unduhan menggunakan header `X-Content-Type-Options: nosniff` agar browser tidak menebak tipe konten berkas.

## 3. Alur Kerja Fitur

1. Pengguna membuka lampiran tugas yang ingin diunduh.
   
2. Sistem memeriksa izin pengguna melalui `AssignmentPolicy`.

3. Jika pengguna tidak memiliki izin, sistem menolak akses.

4. Jika pengguna memiliki izin, sistem memeriksa lokasi dan keberadaan berkas.

5. Jika berkas tersedia, sistem mengirimkan berkas untuk diunduh menggunakan nama berkas aslinya.

## 4. Kesimpulan

Dari fitur yang saya pelajari, saya mendapat pemahaman bahwa keamanan berkas bukan hanya tentang menyimpan file di tempat privat, tetapi juga memastikan setiap pengguna memiliki izin sebelum mengaksesnya. Pemeriksaan hak akses ini penting agar pengguna tidak dapat mengunduh lampiran tugas hanya dengan menebak atau mengganti ID tugas pada URL. Mereka tetap tidak bisa mengunduh lampiran jika tidak memenuhi aturan akses. Jadi, pemeriksaan otorisasi harus tetap dilakukan setiap kali pengguna meminta akses ke suatu berkas.

## 5. Pertanyaan yang belum Terjawab
Bagaimana pengujian dilakukan untuk memastikan fitur pencegahan IDOR berjalan dengan benar, terutama ketika pengguna mencoba mengganti ID tugas pada URL untuk mengakses lampiran yang bukan haknya?