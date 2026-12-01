# Catatan Minggu 15
## Nama: Alya Auralia
## NIM: 10241008
## Mata Kuliah: Pemrograman Web B

# Read
# Pembelajaran Fitur Empty State dan Custom Halaman Error 

## Fitur yang Dipelajari

Saya mempelajari fitur yang dikembangkan oleh Ade Putri di build no 2 dan 3 di minggu 15 ini, yaitu Empty State pada halaman daftar dan custom halaman error 403, 404, 419, serta 500 pada proyek KampusLMS. Pembelajaran ini dilakukan dengan memahami alur kode, fungsi masing-masing komponen, serta bagaimana fitur tersebut bekerja hingga tampil pada layar pengguna.

### 1. Empty State pada Halaman Daftar

Empty State merupakan tampilan yang digunakan ketika halaman berhasil dibuka, tetapi data yang ingin ditampilkan tidak tersedia pada kondisi yang diperiksa. Pada KampusLMS, Empty State diterapkan langsung pada halaman Blade masing-masing daftar, seperti daftar mata kuliah, materi, tugas, pengguna, dan pengumpulan tugas dosen.

Secara umum, alur Empty State dimulai ketika pengguna membuka halaman daftar. Controller mengambil data yang diperlukan, kemudian mengirimkannya ke view Blade. Blade selanjutnya memeriksa kondisi data menggunakan metode seperti `isEmpty()` atau `count()`, serta kondisi tambahan apabila diperlukan, seperti pencarian, filter, atau pemilihan tugas. Jika data tidak tersedia, Blade menampilkan pesan Empty State yang sesuai dengan kondisi halaman. Sebaliknya, apabila data tersedia, halaman menampilkan daftar data.

Pada halaman materi, misalnya, `MaterialController@index` memeriksa izin pengguna melalui `Gate::authorize('view', $course)`, mengambil data materi dari relasi mata kuliah, melakukan eager loading, mengurutkan data terbaru, menerapkan pagination, serta mengirimkan data ke view `materials.index`. Blade kemudian memeriksa `$materials->isEmpty()`. Jika hasilnya kosong, pesan "Belum ada materi untuk mata kuliah ini." ditampilkan, sedangkan jika data tersedia, daftar materi ditampilkan melalui proses iterasi.

Selain halaman materi, Empty State pada halaman mata kuliah dan pengguna juga mempertimbangkan kondisi pencarian atau filter, sehingga pesan yang ditampilkan dapat menyesuaikan kondisi pengguna. Sementara itu, halaman pengumpulan tugas dosen memiliki beberapa kondisi Empty State, seperti belum adanya tugas yang dipublikasikan, belum memilih tugas, atau data pengumpulan tidak ditemukan.

Dari pembelajaran ini, saya memahami bahwa Empty State bukan merupakan error, melainkan penanganan kondisi data pada antarmuka agar pengguna memperoleh informasi ketika data belum tersedia atau tidak ditemukan pada kondisi yang diperiksa.

### 2. Custom Halaman Error 403, 404, 419, dan 500

Custom halaman error merupakan halaman yang dirancang untuk memberikan informasi yang lebih mudah dipahami pengguna ketika aplikasi menghasilkan kondisi error tertentu. Pada KampusLMS, halaman error kustom dibuat menggunakan Blade dan ditempatkan pada direktori `resources/views/errors/`, dengan file `403.blade.php`, `404.blade.php`, `419.blade.php`, dan `500.blade.php`.

Laravel memiliki mekanisme penanganan exception dan rendering error yang dapat menggunakan template error tersebut ketika kondisi yang sesuai terjadi. Dengan demikian, halaman error kustom tidak harus dipanggil secara langsung melalui controller khusus, melainkan dapat digunakan oleh mekanisme rendering error Laravel.

Adapun fungsi masing-masing halaman error yang dipelajari adalah sebagai berikut:

- **Error 403 (Forbidden):** Menunjukkan bahwa pengguna tidak memiliki izin untuk mengakses halaman atau melakukan tindakan tertentu. Salah satu contoh penyebabnya adalah pemeriksaan otorisasi melalui `Gate::authorize()` yang menolak akses pengguna.
- **Error 404 (Not Found):** Menunjukkan bahwa halaman atau sumber daya yang diminta tidak ditemukan, misalnya ketika pengguna membuka URL yang tidak tersedia.
- **Error 419 (Page Expired):** Pada Laravel, umumnya berkaitan dengan kondisi sesi atau token CSRF yang tidak valid atau kedaluwarsa, sehingga permintaan tidak dapat diproses sebagaimana mestinya.
- **Error 500 (Internal Server Error):** Menunjukkan bahwa server mengalami kesalahan internal ketika memproses permintaan.

Halaman error kustom pada proyek ini memiliki struktur HTML dan Blade sendiri, yang terdiri dari kode error, judul, penjelasan kondisi error, serta link untuk kembali ke halaman utama menggunakan helper `url('/')`. Halaman tersebut juga memuat CSS tersendiri melalui Vite menggunakan directive `@vite()`, sehingga tampilan error dapat diatur secara terpisah dari layout halaman utama aplikasi.

File `resources/css/errors/errors.css` digunakan untuk mengatur tampilan halaman error, seperti container, warna, kode error, tombol, serta pengaturan CSS variables yang mendukung perubahan tampilan berdasarkan mode tema.

Dari pembelajaran ini, saya memahami bahwa custom halaman error bertujuan memberikan informasi yang lebih jelas dan ramah kepada pengguna ketika terjadi kondisi error, sekaligus memisahkan penanganan error dari tampilan halaman normal aplikasi.

## Pertanyaan yang Belum Terjawab

1. Bagaimana mekanisme internal Laravel dalam menentukan dan merender file Blade error yang sesuai, seperti `403.blade.php`, `404.blade.php`, `419.blade.php`, dan `500.blade.php`, ketika suatu exception atau kondisi error terjadi?
2. Bagaimana perbedaan proses dan penyebab error 403, 404, 419, dan 500 dalam Laravel, serta bagaimana cara memastikan masing-masing error menghasilkan status HTTP yang sesuai?
3. Bagaimana pengaruh penggunaan `isEmpty()`, `count()`, dan kondisi pencarian atau filter terhadap penentuan Empty State, terutama pada data yang menggunakan pagination?
4. Bagaimana cara melakukan pengujian terhadap Empty State dan custom halaman error secara tepat, agar dapat memastikan kondisi yang ditangani, pesan yang ditampilkan, dan status HTTP yang dihasilkan sudah sesuai dengan implementasi?