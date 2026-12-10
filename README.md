# Sistem Informasi Pengaduan Masyarakat — PHP Native / XAMPP

**Paket ini adalah versi PHP/MySQL terpisah, bukan kode React/Lovable Cloud.** Gunakan hanya SQL dari ZIP ini. Tidak membutuhkan Node.js, npm, Composer, atau framework. PHP 8.0+ dengan ekstensi PDO MySQL, mbstring, fileinfo dan session; MySQL 5.7+ atau MariaDB 10.4+.

## Instalasi dari awal

1. Ekstrak ZIP. Pastikan folder `SistemPengaduanMasyarakat` berisi `index.php` (jangan membuat folder bersarang dua kali).
2. Letakkan folder itu di `C:\xampp\htdocs\SistemPengaduanMasyarakat`.
3. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
4. Buka `http://localhost/phpmyadmin/`.
5. Klik **Import**, pilih `database/db_pengaduan_masyarakat.sql` dari ZIP ini, lalu klik **Go/Kirim**. SQL membuat dan memilih database `db_pengaduan_masyarakat` otomatis.
6. Jika sebelumnya hanya impor SQL PostgreSQL yang gagal dan belum ada tabel, cukup impor SQL baru. Jika tabel lama sudah ada, gunakan database kosong: backup data lama terlebih dahulu, jangan menimpa atau menghapus data penting. SQL ini sengaja tidak memakai `DROP TABLE`.
7. Konfigurasi default XAMPP berada di `config/environments/development.php`: host `127.0.0.1`, port `3306`, database `db_pengaduan_masyarakat`, user `root`, password kosong. Sesuaikan bila XAMPP memakai port atau password lain.
8. Buka `http://localhost/SistemPengaduanMasyarakat/`.
9. Coba **Buat Pengaduan** dan simpan nomor tiket. Lacak tiket di **Lacak Pengaduan** atau cari pada **Daftar Pengaduan**.
10. Klik **Admin** dan masuk menggunakan akun demo di bawah. Saat login pertama, aplikasi **mewajibkan penggantian kata sandi** sebelum dashboard bisa digunakan.

## Akun admin demo lokal

- Username: `admin`
- Alternatif email login: `admin@example.local`
- Kata sandi demo: `DemoPengaduan!2026`

Ini kredensial contoh yang sengaja dibagikan untuk latihan lokal, bukan kredensial produksi. SQL hanya menyimpan hasil `password_hash(..., PASSWORD_BCRYPT)`, tidak kata sandi plaintext. Ganti kata sandi saat masuk pertama. Kata sandi baru minimal 12 dan maksimal 72 karakter; konfirmasi harus sama. Jangan memakai kembali kata sandi demo.

## Halaman dan fitur

Navbar horizontal tanpa sidebar. Beranda memuat statistik database, kategori, pengaduan terbaru, FAQ, dan foto lokal. Form pengaduan memiliki identitas, kronologi, lokasi, tanggal, dan foto opsional. Daftar dapat dicari berdasarkan tiket/judul, disaring kategori/status, dan dipaginasi 9 laporan per halaman.

URL memakai front controller `index.php?page=...` agar mudah dijalankan XAMPP tanpa rewrite URL:

- `home`, `pengaduan`, `daftar`, `lacak`, `detail`, `login`, `sukses`.
- Admin: `dashboard`, `manajemen`, `admin-detail`, `password`.

Admin dapat membaca identitas privat, membuka foto, menambah catatan publik/internal, mengubah status, dan melihat semua riwayat. Alur normal: **Menunggu → Diproses → Selesai**. Laporan selesai dapat dikoreksi hanya dengan alasan dan konfirmasi membuka kembali. Setiap perubahan status dicatat; perubahan dan tindak lanjut berada dalam satu transaksi. Penghapusan laporan **tidak diizinkan** supaya riwayat tidak hilang.

## Database

`database/db_pengaduan_masyarakat.sql` adalah SQL **MySQL/MariaDB**, dapat diimpor langsung melalui phpMyAdmin. Tidak ada `CREATE TYPE`, schema `public`, UUID PostgreSQL, atau ketergantungan Cloud.

Tabel: `users`, `kategori_pengaduan`, `pengaduan`, `tindak_lanjut`, `riwayat_status`, `login_attempts`. Kategori dan admin awal serta tiga laporan dummy disertakan. Semua foreign key memakai InnoDB dengan penghapusan RESTRICT agar jejak tindak lanjut aman. Username, email admin, dan nomor tiket memiliki UNIQUE constraint. Riwayat ditulis oleh layanan PHP secara atomik; perubahan langsung manual dalam phpMyAdmin berada di luar alur aplikasi, jangan mengubah status manual.

## Keamanan dan konfigurasi

- Query PDO prepared statements, output di-escape, validasi server, CSRF setiap POST.
- Login `password_verify`, regenerasi sesi, cookie HttpOnly/SameSite, timeout 30 menit.
- Pembatasan login: 5 percobaan gagal per identitas/IP dalam 15 menit.
- Nama/NIK/telepon/email/foto tidak ditampilkan pada halaman publik. Hindari menulis informasi pribadi dalam judul/kronologi/lokasi publik.
- Foto JPG/PNG/WebP maksimum 2 MB, MIME/ekstensi/struktur gambar divalidasi. Nama file acak.
- Foto disimpan di `uploads/pengaduan`, URL langsung diblokir Apache. Hanya `attachment.php` setelah sesi admin valid dapat mengirim foto.
- `.htaccess` memblokir folder internal, SQL, konfigurasi, dan uploads. Aktifkan `mod_rewrite` serta `AllowOverride All` di Apache XAMPP (umumnya sudah aktif). Pastikan URL `/uploads/` dan `/database/` mendapat 403; jika tidak, jangan gunakan aplikasi untuk data nyata sampai aturan Apache diperbaiki.
- Error database detail hanya ditulis ke log PHP, tidak ditampilkan ke pengunjung.
- Foto halaman utama tersimpan lokal; Google Fonts membutuhkan internet, tersedia font fallback bila offline.
- Development: `config/environments/development.php`. Testing: `testing.php`. Production: salin `production.example.php` menjadi `production.local.php`, isi akun DB khusus dengan kata sandi kuat, aktifkan HTTPS, lalu set `APP_ENV=production` pada lingkungan server. File `.local.php` diabaikan Git.
- PHP membaca `getenv`; `.env.example` hanya dokumentasi, bukan otomatis dimuat. Override `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` lewat lingkungan server bila diperlukan.
- Atur PHP `upload_max_filesize` minimal 2M dan `post_max_size` minimal 4M. Pastikan folder uploads writable oleh Apache.

## Pengujian

Dokumentasi aktual berada di `docs/pengujian.md`. Pengujian otomatis:

1. Buat database terpisah `db_pengaduan_masyarakat_test`.
2. Salin SQL ke file sementara dan ganti nama `db_pengaduan_masyarakat` menjadi `db_pengaduan_masyarakat_test`, lalu impor file sementara tersebut. Jangan ubah SQL produksi dan jangan pakai DB berisi data nyata.
3. Sesuaikan `config/environments/testing.php`.
4. Jalankan dari terminal folder proyek:

```sh
php tests/run.php
```

Script hanya berjalan CLI, memaksa lingkungan testing, dan memverifikasi nama database testing sebelum menulis. Menambahkan laporan dummy dan membersihkannya setelah seluruh tes berhasil.

Untuk Windows, bila `php` belum tersedia di PATH: `C:\xampp\php\php.exe tests\run.php`.

## Git / tugas version control

Folder ZIP tidak menyertakan `.git`, konfigurasi produksi, kredensial nyata, atau foto unggahan pengguna. Mulai riwayat nyata di komputer sendiri:

```sh
git init
git add .
git commit -m "Initial PHP MySQL complaint system"
git branch feature-pengaduan
git branch feature-status
git branch feature-tindaklanjut
```

Commit berikutnya mengikuti pekerjaan yang benar-benar dilakukan. Jangan membuat commit palsu atau memasukkan file konfigurasi privat/foto pengguna.

## Penanganan masalah

- Galat `CREATE TYPE public...`: Anda masih mengimpor SQL dari ZIP Lovable lama. Gunakan SQL dalam **ZIP PHP XAMPP baru ini**.
- `Table already exists`: database tidak kosong. Backup dahulu dan impor ke database kosong, atau pilih nama DB baru dan sesuaikan konfigurasi.
- Layanan belum dapat dibuka: periksa MySQL aktif, port, password, database, ekstensi `pdo_mysql`, dan log PHP Apache.
- Login gagal: pastikan SQL baru sudah diimpor, gunakan akun demo lokal, dan tunggu 15 menit bila terkena batas percobaan.
- Upload gagal: periksa ukuran/format serta izin folder dan batas upload PHP.
