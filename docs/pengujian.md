# Hasil Pengujian Paket PHP/MySQL

Tanggal: 10 Desember 2026. **22 pemeriksaan otomatis PHP berhasil** pada database testing terpisah. SQL diimpor langsung menggunakan MariaDB 11.4, PHP 8.4 dengan PDO MySQL. Browser Chromium menjalankan aplikasi PHP nyata; tidak menggunakan mock atau Lovable Cloud.

| Pengujian | Langkah | Diharapkan | Aktual | Status |
|---|---|---|---|---|
| SQL MariaDB | Impor SQL dari paket baru pada database kosong | Seluruh tabel dan data awal terbentuk | Enam tabel terbentuk, data kategori/admin/dummy tersedia | Berhasil |
| Sintaks PHP | Jalankan php -l seluruh PHP | Tidak ada syntax error | Seluruh file lolos | Berhasil |
| Database testing | Jalankan tests/run.php | Hanya menulis DB testing | Nama DB diverifikasi dan data uji dibersihkan | Berhasil |
| Form invalid | Judul/isi kosong, telepon/email/NIK invalid, tanggal masa depan | Ditolak server | Seluruh kasus ditolak | Berhasil |
| Laporan dan foto | Isi formulir dengan foto PNG lalu kirim | Tiket unik, data/foto tersimpan | Tiket tampil dan detail dapat dibaca kembali | Berhasil |
| Daftar/pencarian | Cari tiket baru dari daftar | Satu hasil cocok | Satu hasil dari database tampil | Berhasil |
| Detail publik | Buka laporan tanpa login | Identitas tidak tampil | Nama, telepon, email tidak ada pada halaman | Berhasil |
| Admin tanpa login | Buka dashboard | Dialihkan ke login | Login tampil | Berhasil |
| Login demo | Gunakan admin/demo password | Session dan kewajiban ganti password | Form ganti kata sandi muncul sebelum dashboard | Berhasil |
| Password change | Isi password lama dan baru | Hash diperbarui dan dashboard terbuka | Dashboard tampil setelah perubahan | Berhasil |
| Foto privat | Admin buka laporan | Foto dan identitas tampil | Foto asli dan identitas dibaca melalui PHP | Berhasil |
| Menunggu ke Diproses | Admin isi catatan dan status | Status/riwayat tersimpan | Status baru terbaca setelah redirect | Berhasil |
| Diproses ke Selesai | Admin isi penyelesaian | Status/riwayat tersimpan | Status Selesai terbaca | Berhasil |
| Koreksi tanpa alasan | Fungsi server menerima catatan kosong | Ditolak, status tetap | Ditolak dan transaksi rollback | Berhasil |
| Koreksi dengan alasan | Pilih Menunggu setelah selesai, isi alasan, konfirmasi | Koreksi tercatat | Empat riwayat tetap ada | Berhasil |
| Catatan internal | Simpan catatan internal lalu logout dan lacak | Tidak ada isi privat di publik | Hanya admin melihat catatan; publik tidak melihatnya | Berhasil |
| Riwayat | Beberapa perubahan status | Riwayat lama tidak hilang | Lima baris timeline setelah perubahan tambahan | Berhasil |
| Logout | Keluar lalu akses foto | Sesi berakhir, foto membutuhkan login | Dialihkan ke login | Berhasil |
| CSRF | POST tanpa token | HTTP 403 | HTTP 403 | Berhasil |
| Folder sensitif | GET uploads dan SQL | Tidak dapat dibaca | HTTP 403 pada router pengujian | Berhasil |
| Desktop | Buka beranda 1440×1000 | Foto lokal tampil, tidak overflow | Sesuai | Berhasil |
| Mobile | Beranda dan pelacakan 390×844, buka menu | Tidak overflow, menu aktif | Sesuai | Berhasil |
| Error JavaScript | Catat pageerror saat seluruh alur | Tidak ada error | Tidak ada pageerror | Berhasil |

## Batas verifikasi

Pengujian dilakukan memakai **PHP built-in server dan MariaDB pada Linux**, bukan instalasi XAMPP Windows atau Apache. `.htaccess` untuk Apache telah disertakan; server uji menggunakan router yang menerapkan blok akses setara. Pengguna perlu memastikan URL `/uploads/` dan `/database/` mendapat 403 pada Apache XAMPP sendiri sebelum menggunakan data nyata. Kompatibilitas Windows filesystem dan konfigurasi Apache belum diuji langsung. Tidak dilakukan pengujian beban, keamanan menyeluruh, pengiriman email, atau deployment produksi. Pagination tersedia; alur lintas banyak halaman belum diuji browser.

Tidak ada laporan atau foto pengujian dalam ZIP. SQL ZIP hanya berisi tiga laporan dummy awal dan hash akun admin demo dengan kewajiban ganti kata sandi.
