-- MySQL 5.7+ / MariaDB 10.4+ / phpMyAdmin. BUKAN PostgreSQL.
-- Import sekali pada database baru. Tidak menghapus database atau tabel yang sudah ada.
CREATE DATABASE IF NOT EXISTS db_pengaduan_masyarakat_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_pengaduan_masyarakat_test;
CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, username VARCHAR(60) NOT NULL UNIQUE,
 email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('admin') NOT NULL DEFAULT 'admin',
 must_change_password TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE kategori_pengaduan (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nama_kategori VARCHAR(100) NOT NULL UNIQUE, deskripsi VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE pengaduan (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nomor_tiket VARCHAR(40) NOT NULL UNIQUE, nama_pelapor VARCHAR(100) NOT NULL,
 nik CHAR(16) NULL, nomor_telepon VARCHAR(16) NOT NULL, email VARCHAR(150) NULL, kategori_id BIGINT UNSIGNED NOT NULL,
 judul VARCHAR(160) NOT NULL, isi_pengaduan TEXT NOT NULL, lokasi_kejadian VARCHAR(300) NOT NULL, tanggal_kejadian DATE NOT NULL,
 lampiran VARCHAR(100) NULL, status ENUM('Menunggu','Diproses','Selesai') NOT NULL DEFAULT 'Menunggu', is_dummy TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_pengaduan_kategori FOREIGN KEY(kategori_id) REFERENCES kategori_pengaduan(id) ON DELETE RESTRICT,
 INDEX idx_kategori_tanggal(kategori_id,created_at), INDEX idx_status_tanggal(status,created_at), INDEX idx_created(created_at)
) ENGINE=InnoDB;
CREATE TABLE tindak_lanjut (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, pengaduan_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 catatan TEXT NOT NULL, status ENUM('Menunggu','Diproses','Selesai') NOT NULL, tampil_ke_pelapor TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_tindak_pengaduan FOREIGN KEY(pengaduan_id) REFERENCES pengaduan(id) ON DELETE RESTRICT,
 CONSTRAINT fk_tindak_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_tindak_tanggal(pengaduan_id,created_at), INDEX idx_tindak_user(user_id)
) ENGINE=InnoDB;
CREATE TABLE riwayat_status (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, pengaduan_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NULL,
 status_sebelumnya ENUM('Menunggu','Diproses','Selesai') NULL, status_baru ENUM('Menunggu','Diproses','Selesai') NOT NULL,
 alasan_perubahan TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_history_pengaduan FOREIGN KEY(pengaduan_id) REFERENCES pengaduan(id) ON DELETE RESTRICT,
 CONSTRAINT fk_history_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_history_tanggal(pengaduan_id,created_at), INDEX idx_history_user(user_id)
) ENGINE=InnoDB;
CREATE TABLE login_attempts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,attempt_key CHAR(64) NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX idx_attempt_time(attempt_key,created_at)) ENGINE=InnoDB;
INSERT INTO kategori_pengaduan(nama_kategori,deskripsi) VALUES
('Infrastruktur','Jalan, jembatan, dan fasilitas umum'),('Pelayanan Publik','Administrasi dan pelayanan pemerintah'),('Lingkungan','Kebersihan dan kelestarian lingkungan'),('Keamanan dan Ketertiban','Keamanan lingkungan masyarakat'),('Pendidikan','Fasilitas dan layanan pendidikan'),('Kesehatan','Fasilitas dan layanan kesehatan'),('Lainnya','Pengaduan di luar kategori utama');
-- Akun demo diisi dengan password_hash PHP saat paket dibuat.
INSERT INTO users(nama,username,email,password) VALUES('Administrator Demo','admin','admin@example.local','$2y$12$HVgVgYz3vOjouzZD3T38qONZov5kX14ijkVJ93qUI/pG84UIZVvDa');
INSERT INTO pengaduan(nomor_tiket,nama_pelapor,nomor_telepon,kategori_id,judul,isi_pengaduan,lokasi_kejadian,tanggal_kejadian,status,is_dummy) VALUES
('PGD-DEMO-001','Pelapor Dummy','081234567890',1,'Jalan berlubang di kawasan permukiman','Data dummy: Jalan berlubang membahayakan pengendara. Mohon pemeriksaan dan perbaikan oleh petugas terkait.','Jl. Melati, Kecamatan Sukamaju','2026-12-08','Diproses',1),
('PGD-DEMO-002','Pelapor Dummy','081234567891',3,'Penumpukan sampah di dekat pasar','Data dummy: Sampah menumpuk di sekitar pasar dan menimbulkan bau tidak sedap. Mohon tindak lanjut petugas kebersihan.','Pasar Sukamaju','2026-12-07','Selesai',1),
('PGD-DEMO-003','Pelapor Dummy','081234567892',2,'Antrean pelayanan administrasi panjang','Data dummy: Antrean pengurusan dokumen sangat panjang. Mohon evaluasi waktu pelayanan dan jumlah loket.','Kantor Kecamatan Sukamaju','2026-12-09','Menunggu',1);
INSERT INTO riwayat_status(pengaduan_id,status_baru,alasan_perubahan) SELECT id,'Menunggu','Data dummy: Pengaduan diterima.' FROM pengaduan;
INSERT INTO riwayat_status(pengaduan_id,user_id,status_sebelumnya,status_baru,alasan_perubahan) VALUES(1,1,'Menunggu','Diproses','Data dummy: Tim memeriksa lokasi.'),(2,1,'Menunggu','Diproses','Data dummy: Tim kebersihan menuju lokasi.'),(2,1,'Diproses','Selesai','Data dummy: Sampah telah diangkut.');
INSERT INTO tindak_lanjut(pengaduan_id,user_id,catatan,status) VALUES(1,1,'Data dummy: Petugas memeriksa lokasi dan menjadwalkan perbaikan.','Diproses'),(2,1,'Data dummy: Sampah telah diangkut dan area pasar dibersihkan.','Selesai');
