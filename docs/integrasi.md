
# Dokumentasi Pengujian Integrasi – Build No. 1 Minggu 15

## 1. Pembuatan Mata Kuliah oleh Admin

**Tujuan Pengujian:**

Memastikan admin dapat membuat mata kuliah baru dan menentukan dosen pengampu pada mata kuliah tersebut.

**Langkah Pengujian:**
1. Login menggunakan akun admin.
2. Membuka halaman pengelolaan mata kuliah.
3. Menambahkan mata kuliah baru.
4. Mengisi informasi mata kuliah.
5. Menentukan dosen pengampu.
6. Menyimpan data mata kuliah.

**Data Pengujian:**
- Nama Mata Kuliah: Pengujian Minggu 15
- Kode Mata Kuliah: 12310
- SKS: 3
- Dosen Pengampu: Edi Adriansyah
- Status: Aktif

**Hasil Pengujian:**

Mata kuliah berhasil dibuat dan dosen pengampu berhasil ditentukan. Data mata kuliah juga berhasil tersimpan di dalam sistem.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/buatmatkul.png">

---

## 2. Pendaftaran Mahasiswa ke Mata Kuliah

**Tujuan Pengujian:**

Memastikan admin dapat mendaftarkan mahasiswa ke dalam mata kuliah yang telah dibuat.

**Langkah Pengujian:**
1. Login menggunakan akun admin.
2. Membuka halaman pengelolaan peserta mata kuliah.
3. Memilih mata kuliah Pengujian Minggu 15.
4. Menambahkan mahasiswa ke dalam mata kuliah.
5. Memastikan mahasiswa berhasil terdaftar.

**Data Pengujian:**
- Mata Kuliah: Pengujian Minggu 15
- Jumlah Mahasiswa: 20 mahasiswa

**Hasil Pengujian:**

Sebanyak 20 mahasiswa berhasil didaftarkan ke dalam mata kuliah Pengujian Minggu 15. Data mahasiswa yang terdaftar berhasil ditampilkan oleh sistem.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/maha20.png">

---

## 3. Pengunggahan Materi oleh Dosen

**Tujuan Pengujian:**

Memastikan dosen dapat mengunggah materi pembelajaran ke dalam mata kuliah yang diampu.

**Langkah Pengujian:**
1. Login menggunakan akun dosen Edi Adriansyah.
2. Membuka mata kuliah Pengujian Minggu 15.
3. Membuka fitur pengelolaan materi.
4. Mengunggah materi pembelajaran.
5. Memastikan materi berhasil ditambahkan.

**Hasil Pengujian:**

Dosen berhasil mengunggah materi pembelajaran ke dalam mata kuliah Pengujian Minggu 15. Materi berhasil tersimpan dan ditampilkan pada halaman mata kuliah.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/uploadmtr.png">

---

## 4. Pembuatan Tugas oleh Dosen

**Tujuan Pengujian:**

Memastikan dosen dapat membuat tugas dan menentukan batas waktu pengumpulan tugas.

**Langkah Pengujian:**
1. Login menggunakan akun dosen.
2. Membuka mata kuliah Pengujian Minggu 15.
3. Membuka fitur pengelolaan tugas.
4. Membuat tugas baru.
5. Mengisi judul dan informasi tugas.
6. Menentukan batas waktu pengumpulan.
7. Menyimpan tugas.

**Data Pengujian:**
- Mata Kuliah: Pengujian Minggu 15
- Judul Tugas: Tugas Pengujian Integrasi Minggu 14
- Batas Pengumpulan: 2 Desember 2026

**Hasil Pengujian:**

Dosen berhasil membuat tugas dengan judul Tugas Pengujian Integrasi Minggu 15 dan menentukan batas waktu pengumpulan pada 2 Desember 2026. Tugas berhasil tersimpan dan dapat diakses oleh mahasiswa.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/uploadtgs.png">

---

## 5. Pengiriman Notifikasi kepada Mahasiswa

**Tujuan Pengujian:**

Memastikan sistem dapat mengirimkan notifikasi kepada mahasiswa ketika terdapat aktivitas atau informasi baru pada mata kuliah.

**Langkah Pengujian:**
1. Dosen membuat tugas pada mata kuliah Pengujian Minggu 15.
2. Login menggunakan akun mahasiswa yang telah terdaftar.
3. Memeriksa bagian notifikasi mahasiswa.
4. Memastikan notifikasi terkait tugas berhasil ditampilkan.
5. Memeriksa notifikasi setelah dosen memberikan nilai.

**Hasil Pengujian:**

Fungsi notifikasi berhasil berjalan. Mahasiswa dapat menerima dan melihat notifikasi terkait aktivitas tugas pada mata kuliah. Notifikasi juga berhasil digunakan ketika terdapat informasi nilai dari dosen.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/notif.png">

---

## 6. Pengumpulan Tugas oleh Mahasiswa

**Tujuan Pengujian:**

Memastikan mahasiswa dapat mengumpulkan tugas sesuai dengan batas waktu yang telah ditentukan serta sistem dapat membedakan pengumpulan tepat waktu dan terlambat.

**Langkah Pengujian:**
1. Login menggunakan akun mahasiswa.
2. Membuka mata kuliah Pengujian Minggu 15.
3. Membuka tugas yang telah dibuat oleh dosen.
4. Mengumpulkan tugas sebelum batas waktu.
5. Mengumpulkan tugas setelah batas waktu.
6. Memastikan terdapat mahasiswa yang tidak mengumpulkan tugas.

**Data Pengujian:**

| Keterangan | Jumlah Mahasiswa |
|---|---:|
| Mengumpulkan tepat waktu | 15 |
| Mengumpulkan terlambat | 3 |
| Tidak mengumpulkan | 2 |
| **Total** | **20** |

**Hasil Pengujian:**

Sebanyak 15 mahasiswa berhasil mengumpulkan tugas tepat waktu, 3 mahasiswa mengumpulkan tugas setelah batas waktu, dan 2 mahasiswa tidak mengumpulkan tugas. Sistem berhasil mencatat pengumpulan tugas berdasarkan kondisi masing-masing mahasiswa.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/nilai90.png">

<img src="image/nilai50.png">



---

## 7. Pemeriksaan dan Penilaian Tugas oleh Dosen

**Tujuan Pengujian:**

Memastikan dosen dapat melihat hasil pengumpulan tugas mahasiswa dan memberikan nilai terhadap tugas yang telah dikumpulkan.

**Langkah Pengujian:**
1. Login menggunakan akun dosen.
2. Membuka mata kuliah Pengujian Minggu 15.
3. Membuka halaman pengumpulan tugas.
4. Memeriksa tugas yang telah dikumpulkan mahasiswa.
5. Memberikan nilai kepada mahasiswa yang mengumpulkan tugas.
6. Menyimpan hasil penilaian.

**Hasil Pengujian:**

Dosen berhasil melihat daftar pengumpulan tugas mahasiswa dan memberikan nilai kepada seluruh mahasiswa yang telah mengumpulkan tugas. Hasil penilaian berhasil disimpan oleh sistem.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/penilainmhs.png">
<img src="image/penilainmhs1.png">

---

## 8. Pemeriksaan Rekap Nilai oleh Mahasiswa

**Tujuan Pengujian:**

Memastikan mahasiswa dapat melihat nilai tugas yang telah diberikan oleh dosen.

**Langkah Pengujian:**
1. Login menggunakan akun mahasiswa.
2. Membuka mata kuliah Pengujian Minggu 15.
3. Membuka halaman nilai atau rekap nilai.
4. Memastikan nilai tugas yang telah diberikan dosen berhasil ditampilkan.

**Hasil Pengujian:**

Mahasiswa berhasil melihat nilai tugas yang telah diberikan oleh dosen melalui halaman rekap nilai. Data nilai berhasil ditampilkan sesuai dengan hasil penilaian yang telah disimpan.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/nilaii.png">

---

## 9. Pemeriksaan Ringkasan Detail Mata Kuliah oleh Admin

**Tujuan Pengujian:**

Memastikan admin dapat mengakses halaman ringkasan detail mata kuliah dan melihat informasi mata kuliah serta ringkasan aktivitas pembelajaran yang tersedia.

**Langkah Pengujian:**
1. Login menggunakan akun admin.
2. Membuka daftar mata kuliah.
3. Memilih mata kuliah Pengujian Minggu 15 untuk membuka halaman detail mata kuliah.
4. Memeriksa informasi mata kuliah, jumlah materi, jumlah tugas, serta jumlah mahasiswa yang terdaftar.

**Hasil Pengujian:**

Admin berhasil membuka halaman detail mata kuliah Pengujian Minggu 15. Sistem menampilkan informasi mata kuliah, meliputi kode mata kuliah, nama mata kuliah, jumlah SKS, dosen pengampu, status mata kuliah, jumlah materi, jumlah tugas, serta jumlah mahasiswa yang terdaftar.

**Status:** BERHASIL

**Kendala yang Ditemukan:** Tidak ditemukan kendala pada tahap ini.

<img src="image/statistikp.png">

---

## 10. Kesimpulan Pengujian Integrasi

Berdasarkan pengujian integrasi yang telah dilakukan, seluruh tahapan pengujian berhasil dijalankan. Pengujian dimulai dari proses pembuatan mata kuliah oleh admin, pendaftaran mahasiswa, pengunggahan materi, pembuatan tugas oleh dosen, pengiriman notifikasi, pengumpulan tugas oleh mahasiswa, pemeriksaan dan pemberian nilai oleh dosen, pemeriksaan rekap nilai oleh mahasiswa, hingga pemeriksaan statistik mata kuliah oleh admin.

Pengujian dilakukan menggunakan 20 mahasiswa dengan hasil 15 mahasiswa mengumpulkan tugas tepat waktu, 3 mahasiswa mengumpulkan tugas terlambat, dan 2 mahasiswa tidak mengumpulkan tugas.

Hasil pengujian manual ini menunjukkan bahwa fitur-fitur yang terlibat dalam alur pembelajaran dapat saling terintegrasi dan berjalan sesuai dengan proses yang diuji.

**Kesimpulan: Seluruh tahapan pengujian integrasi berhasil dilakukan.**
