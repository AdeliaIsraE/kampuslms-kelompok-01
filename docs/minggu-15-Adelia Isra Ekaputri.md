Nama : Adelia Isra Ekaputri

NIM : 10241004

# Catatan Minggu 15 — READ: Membaca Kode Anggota Lain

## Fitur yang dipelajari

**Konsistensi tampilan dan alur halaman**, dikerjakan oleh Adelia Cyntia Renata (10241003).

## 1. Berkas yang dibaca

| Berkas | Fungsi |
|---|---|
| `resources/views/components/layout.blade.php` | Kerangka halaman: `<head>`, navbar, area konten, flash message, footer, dan skrip tema |
| `resources/views/components/notification-bell.blade.php` | Lonceng notifikasi di navbar beserta polling jumlah belum dibaca |
| `resources/css/components/layout.css` | Variabel warna tema terang dan gelap, gaya navbar dan footer, serta aturan responsif |
| `app/Support/FormatTanggal.php` dan `FormatAngka.php` | Format tanggal dan angka dalam bahasa Indonesia |
| `lang/id.json`, `lang/id/*.php`, `config/app.php` | Terjemahan dan pengaturan locale `id` serta zona waktu Asia/Makassar |
| `app/Models/Course.php` (`LABEL_STATUS`) | Label tampilan status mata kuliah (Draf, Aktif, Diarsipkan) |

## 2. Cara kerja fitur

### a. Satu layout untuk semua halaman

Hampir semua halaman dibungkus komponen `<x-layout>` (30 view memakainya). Layout menerima `title`, `role`, dan `fullFooter`. Jika `role` tidak dikirim, layout mengambilnya dari `auth()->user()->role`. Karena itu navbar, footer, dan flash message `success` dan `error` tidak perlu ditulis ulang di tiap halaman.

### b. Menu per peran

Di dalam layout ada array `$menus` yang memetakan peran ke daftar menu, masing-masing berisi label, nama route, dan pola route. Admin mendapat Dasbor, Kelola Pengguna, dan Mata Kuliah. Dosen mendapat Dasbor dan Mata Kuliah. Mahasiswa mendapat Dasbor, Mata Kuliah, dan Nilai. Pengunjung yang belum login hanya melihat menu Tentang. Menu aktif ditandai lewat `request()->routeIs($pattern)`, dan tautan memakai `Route::has($routeName) ? route(...) : '#'` supaya halaman tidak error bila nama route belum ada.

### c. Alur halaman setelah login

Rute `/` menampilkan halaman login untuk tamu, dan mengalihkan pengguna yang sudah login ke `{peran}.dashboard`. Rute `/dashboard` juga mengalihkan ke dasbor sesuai peran. Setiap kelompok route dijaga middleware `role:admin`, `role:dosen`, atau `role:mahasiswa`, jadi menu yang tampil sejalan dengan halaman yang boleh dibuka.

### d. Tema terang dan gelap

Skrip kecil di `<head>` membaca `localStorage['tema']`. Bila belum ada pilihan, skrip memakai `prefers-color-scheme` dari sistem, lalu menaruh hasilnya di atribut `data-theme` pada `<html>`. Skrip ini dijalankan sebelum halaman tampil supaya tidak berkedip. Warna tidak ditulis langsung di tiap komponen, melainkan lewat variabel CSS di `layout.css` (misalnya `--color-bg`, `--color-surface`, `--color-primary`). Blok `:root[data-theme="dark"]` hanya menimpa nilai variabelnya. Tombol ganti tema menyimpan pilihan ke `localStorage` dan memperbarui `aria-label`.

### e. Tampilan mobile

Ada aturan `@media` pada beberapa breakpoint, antara lain 760 px dan 400 px di `layout.css`, serta 640 px, 560 px, dan 700 px pada berkas CSS halaman. Navbar diatur agar dapat membungkus (`flex-wrap`) pada layar sempit.

### f. Lonceng notifikasi di navbar

Komponen ini menentukan route tujuan dari peran (`{peran}.notifikasi`) dan hanya tampil bila route itu ada (`Route::has`). Angka awal dihitung server lewat `JumlahNotifikasi::untuk($user)`, lalu diperbarui lewat polling setiap 30 detik ke `notifikasi.belum-dibaca`, yang dibatasi `throttle:60,1`. Angka di atas 99 ditampilkan sebagai "99+".

### g. Bahasa dan format yang seragam

`APP_LOCALE` dan `fallback_locale` diatur ke `id`. Pesan validasi, autentikasi, paginasi, dan reset kata sandi tersedia di `lang/id/`. Tanggal diformat lewat `FormatTanggal` (misalnya `j M Y, H:i`), angka lewat `FormatAngka` (pemisah desimal koma dan ribuan titik), dan status mata kuliah memakai label tampilan sementara nilai di database tetap bahasa Inggris (`draft`, `active`, `archived`).

## 3. Yang saya pahami dari fitur ini

- Nilai utama fitur ini adalah **satu sumber kebenaran**: perubahan menu, warna, atau footer cukup dilakukan di satu tempat dan langsung berlaku di semua halaman.
- Menu per peran dan middleware `role:*` saling melengkapi, tetapi **menu bukan pengaman**. Yang mencegah akses tetap middleware dan Policy di backend.
- Memisahkan warna ke variabel CSS membuat mode gelap cukup berupa satu blok penimpa, bukan menulis ulang CSS setiap halaman.
- Menyimpan nilai database dalam bahasa Inggris dan menerjemahkannya hanya saat tampil menjaga kode dan data tetap stabil, sementara pengguna melihat bahasa Indonesia.

## 4. Pertanyaan yang belum terjawab

Pertanyaan berikut muncul saat saya membaca kode. Saya belum menjalankan semuanya di browser, jadi sebagian masih dugaan dari bacaan kode.

1. **Halaman error (401, 403, 404, 419, 500) tidak memakai `<x-layout>`.** Berkasnya berdiri sendiri dan hanya memuat `errors.css`. `errors.css` punya blok `:root[data-theme="dark"]`, tetapi halaman error tidak menjalankan skrip yang mengisi `data-theme`. Apakah mode gelap benar-benar berlaku di halaman error, atau selalu tampil terang?
2. **Nama aplikasi tertulis dua versi.** Layout memakai "LMS Kampus" (sembilan kemunculan di view), sedangkan judul halaman error dan beberapa tempat lain memakai "KampusLMS" (enam belas kemunculan). Mana nama resminya?
3. **`@vite` di layout memuat 17 berkas CSS pada setiap halaman**, termasuk yang hanya dipakai satu halaman (misalnya `users.css` dan `tentang.css`). Apakah ini memengaruhi waktu muat, dan perlu dipecah per halaman?
4. **Fallback `'#'` pada `Route::has(...) ? route(...) : '#'`.** Bila nama route salah ketik, tautan diam-diam menjadi `#` tanpa error. Apakah ada test yang memastikan setiap menu mengarah ke route yang benar?