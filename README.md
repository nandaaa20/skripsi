# Sistem Informasi Kepegawaian – Laravel

Aplikasi ini merupakan **Sistem Informasi Kepegawaian** berbasis web yang dibangun menggunakan **Laravel** sebagai bagian dari tugas akhir / skripsi.  
Fitur utama meliputi:

- Manajemen data pegawai  
- Pengajuan dan persetujuan cuti  
- Pencatatan kehadiran pegawai  
- Laporan pegawai, cuti, dan kehadiran (export PDF)  
- Role-based access control (Admin & Pegawai)

---

## 🧰 Teknologi yang Digunakan

- **Framework** : Laravel 13
- **Frontend**  : Blade + Tailwind CSS (Laravel Breeze)  
- **Database**  : MySQL  
- **Auth**      : Laravel Breeze (dimodifikasi menjadi login NIP)  
- **PDF**       : barryvdh/laravel-dompdf  

---

## 🧑‍💻 Fitur Utama

### 1. Autentikasi & Role

- Login menggunakan **NIP** & password  
- Role:
  - **Admin** : mengelola data pegawai, cuti, kehadiran, dan laporan  
  - **Pegawai** : mengajukan cuti, melihat riwayat cuti & kehadiran, melihat profil  
- Middleware **role-based access control**  
- Dashboard terpisah untuk Admin & Pegawai  

### 2. Manajemen Data Pegawai

- CRUD data pegawai (oleh admin)
- Relasi otomatis dengan tabel `users`
- Auto-generate akun login pegawai saat data pegawai dibuat
- Sinkronisasi nama & NIP antara `pegawai` dan `users`
- Input jabatan & departemen menggunakan dropdown
- Halaman detail pegawai yang menampilkan:
  - Data kepegawaian
  - Informasi kontak
  - Informasi akun login
- Fitur **Reset Password** oleh admin untuk setiap pegawai
- Admin membuat semua akun pegawai dan memberikan password sementara secara pribadi. Pegawai aktif dan kontrak menggantinya sebelum masuk ke dashboard.
- Pegawai nonaktif masih bisa masuk untuk membaca dashboard, profil, dan riwayat. Pengajuan cuti dan perubahan profil atau password diblokir di server. Admin dapat mengaktifkan kembali lewat perubahan status.

### 3. Modul Cuti

- Pegawai mengajukan cuti melalui form pengajuan  
- Admin dapat melihat seluruh pengajuan cuti  
- Admin memutuskan pengajuan (disetujui / ditolak) menggunakan satu dropdown  
- Keputusan cuti **final** (tidak dapat diedit ulang)  
- Riwayat cuti dapat dilihat oleh pegawai dan admin  

### 4. Modul Kehadiran

- Admin mencatat kehadiran pegawai per tanggal
- Status kehadiran: **hadir, izin, sakit, alpha**
- Rekap kehadiran per tanggal
- Data kehadiran muncul di dashboard dan laporan

### 5. Laporan & Export PDF

- **Laporan Pegawai**
  - Filter berdasarkan status kepegawaian, jabatan, dan departemen
  - Tabel laporan + **Export PDF**

- **Laporan Cuti**
  - Filter berdasarkan periode tanggal, status pengajuan, jenis cuti, dan departemen
  - Tabel laporan + **Export PDF**

- **Laporan Kehadiran**
  - Filter berdasarkan bulan, tahun, dan departemen
  - Rekap hadir/izin/sakit/alpha
  - Tabel laporan + **Export PDF**

### 6. Dashboard Admin

Dashboard admin menampilkan ringkasan:

- Total pegawai, pegawai aktif, kontrak, dan nonaktif  
- Ringkasan cuti (pending, disetujui, ditolak, dan jumlah cuti bulan ini)  
- Ringkasan kehadiran hari ini (hadir, izin, sakit, alpha)  
- Pegawai per departemen (Top 5)  
- Quick link ke:
  - Laporan Pegawai  
  - Laporan Cuti  
  - Laporan Kehadiran  

---

## 🚀 Instalasi & Setup

> Pastikan sudah menginstall PHP, Composer, Node.js, dan MySQL.

1. **Clone Repository**

```bash
git clone <url-repo-github-anda>.git
cd pegawai
```

### Menjalankan aplikasi

Siapkan PHP 8.3 dengan `pdo_mysql`, Composer, Node.js 22.12 atau lebih baru, dan MySQL 8.4. Buat database kosong lalu salin `.env.example` ke `.env`. Isi pengaturan `DB_*` untuk database tersebut. Atur `APP_OFFICE_TIMEZONE` sesuai kantor. Nilai awalnya `Asia/Jakarta`.

```bash
composer install
npm ci
php artisan key:generate
php artisan migrate
npm run build
php artisan db:seed --class=AdminSeeder
php artisan serve
```

Seeder admin meminta NIP, nama, dan password minimal 12 karakter secara interaktif. NIP yang sudah terdaftar ditolak. Buka alamat yang ditampilkan oleh `artisan serve`, masuk sebagai admin, lalu tambahkan pegawai dari menu Pegawai.

Laravel 13 mendukung PHP 8.3 sampai 8.5. Jika Laragon menjalankan SIMPEG dengan PHP 8.6, pilih PHP 8.3 melalui **Menu → PHP → Version**, lalu restart layanan web. Untuk `php artisan serve`, buka ulang terminal setelah mengganti versi dan pastikan `php -v` menampilkan PHP 8.3.

### Pengujian

Buat database MySQL kosong bernama `simpeg_test` dan gunakan akun MySQL yang hanya memiliki hak akses pada database tersebut. Suite memakai `RefreshDatabase` yang membangun ulang tabel. Migrasi proyek memakai sintaks MySQL.

Salin `.env.example` ke `.env.testing`. Isi `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai akun database uji. Tetapkan `DB_CONNECTION=mysql` dan `DB_DATABASE=simpeg_test`. Biarkan `DATABASE_URL` kosong atau tidak terdefinisi. Jalankan dari direktori proyek dengan dependensi Composer terpasang dan ekstensi PHP `pdo_mysql` aktif.

```bash
php artisan key:generate --env=testing
php artisan config:clear
php artisan test
```

### Deployment dan pembaruan database yang sudah dipakai

- Sajikan direktori `public/` melalui HTTPS. Gunakan `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, URL aplikasi yang sesuai, akun database terbatas, serta konfigurasi SMTP instansi. Simpan `APP_KEY` yang sudah digunakan.
- Ambil backup MySQL dan coba pulihkan ke database kosong terpisah sebelum migrasi. Bandingkan jumlah baris tabel users, pegawai, cuti, dan kehadiran. Jalankan migrasi dan uji laporan terhadap salinan pemulihan sebelum memperbarui database kerja.
- Sebelum membuka kembali akses, ganti kredensial admin yang berasal dari seeder lama melalui `php artisan simpeg:admin NIP_ADMIN --rotate`. Terbitkan password sementara baru dari halaman detail tiap pegawai yang masih memakai kredensial bawaan. Sampaikan password secara pribadi.
- Pada host, gunakan `composer install --no-dev --prefer-dist --optimize-autoloader`, build aset, jalankan `php artisan config:clear` dan `php artisan migrate --force`, kemudian simpan konfigurasi dengan `php artisan config:cache`. Periksa login, input kehadiran, dan ketiga PDF sebelum mengakhiri pemeliharaan.
