-- =========================================================
-- SIPRODI - Sistem Informasi Terintegrasi Pengelolaan Prodi
-- Import melalui phpMyAdmin (Laragon)
-- Dibuat berdasarkan 38 entitas + 7 relasi M:N pada proposal.
-- =========================================================

CREATE DATABASE IF NOT EXISTS siprodi
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siprodi;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS relasi_pengguna_peran, relasi_periode_kriteria,
 relasi_peminjaman_inventaris, relasi_tim_dosen, relasi_mahasiswa_tim,
 relasi_pengajuan_dosen, relasi_skripsi_dosen,
 pengumuman, kegiatan_prodi, data_kelulusan, publikasi, penelitian_dosen,
 bukti_akreditasi, kriteria_akreditasi, periode_akreditasi,
 perbaikan, laporan_kerusakan, pengembalian, detail_peminjaman,
 peminjaman, inventaris, kategori_barang, hasil_kompetisi,
 dosen_pendamping, anggota_tim, tim_kompetisi, kompetisi,
 kategori_kompetisi, hasil_validasi, penugasan_validator,
 dokumen_validasi, pengajuan_validasi, jenis_validasi,
 booking_bimbingan, revisi_skripsi, bimbingan, dosen_pembimbing,
 skripsi, topik_skripsi, pengguna_peran, peran, pengguna,
 dosen, mahasiswa, prodi;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE prodi (
 id_prodi INT AUTO_INCREMENT PRIMARY KEY,
 nama_prodi VARCHAR(100) NOT NULL,
 jenjang VARCHAR(10) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE mahasiswa (
 nim VARCHAR(20) PRIMARY KEY,
 id_prodi INT NOT NULL,
 nama VARCHAR(100) NOT NULL,
 email VARCHAR(120) UNIQUE,
 angkatan YEAR NOT NULL,
 FOREIGN KEY (id_prodi) REFERENCES prodi(id_prodi)
) ENGINE=InnoDB;

CREATE TABLE dosen (
 nidn VARCHAR(20) PRIMARY KEY,
 id_prodi INT NOT NULL,
 nama VARCHAR(100) NOT NULL,
 email VARCHAR(120) UNIQUE,
 FOREIGN KEY (id_prodi) REFERENCES prodi(id_prodi)
) ENGINE=InnoDB;

CREATE TABLE pengguna (
 id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 nim VARCHAR(20) NULL UNIQUE,
 nidn VARCHAR(20) NULL UNIQUE,
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE peran (
 id_peran INT AUTO_INCREMENT PRIMARY KEY,
 nama_peran VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE pengguna_peran (
 id_pengguna_peran INT AUTO_INCREMENT PRIMARY KEY,
 id_pengguna INT NOT NULL,
 id_peran INT NOT NULL,
 UNIQUE KEY uq_pengguna_peran (id_pengguna,id_peran),
 FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna),
 FOREIGN KEY (id_peran) REFERENCES peran(id_peran)
) ENGINE=InnoDB;

CREATE TABLE topik_skripsi (
 id_topik INT AUTO_INCREMENT PRIMARY KEY,
 nama_topik VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE skripsi (
 id_skripsi INT AUTO_INCREMENT PRIMARY KEY,
 nim VARCHAR(20) NOT NULL,
 id_topik INT NOT NULL,
 judul VARCHAR(255) NOT NULL,
 status ENUM('Diajukan','Berjalan','Revisi','Selesai') DEFAULT 'Diajukan',
 target_selesai DATE,
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
 FOREIGN KEY (id_topik) REFERENCES topik_skripsi(id_topik)
) ENGINE=InnoDB;

CREATE TABLE dosen_pembimbing (
 id_pembimbing INT AUTO_INCREMENT PRIMARY KEY,
 id_skripsi INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 jenis_pembimbing ENUM('Pembimbing 1','Pembimbing 2') NOT NULL,
 UNIQUE KEY uq_pembimbing (id_skripsi,nidn),
 FOREIGN KEY (id_skripsi) REFERENCES skripsi(id_skripsi),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE bimbingan (
 id_bimbingan INT AUTO_INCREMENT PRIMARY KEY,
 id_skripsi INT NOT NULL,
 tanggal DATE NOT NULL,
 progres VARCHAR(150),
 catatan TEXT,
 FOREIGN KEY (id_skripsi) REFERENCES skripsi(id_skripsi)
) ENGINE=InnoDB;

CREATE TABLE revisi_skripsi (
 id_revisi INT AUTO_INCREMENT PRIMARY KEY,
 id_bimbingan INT NOT NULL,
 deskripsi_revisi TEXT NOT NULL,
 status_revisi ENUM('Belum','Proses','Selesai') DEFAULT 'Belum',
 FOREIGN KEY (id_bimbingan) REFERENCES bimbingan(id_bimbingan)
) ENGINE=InnoDB;

CREATE TABLE booking_bimbingan (
 id_booking INT AUTO_INCREMENT PRIMARY KEY,
 id_skripsi INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 waktu_booking DATETIME NOT NULL,
 status_booking ENUM('Menunggu','Disetujui','Ditolak','Selesai') DEFAULT 'Menunggu',
 FOREIGN KEY (id_skripsi) REFERENCES skripsi(id_skripsi),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE jenis_validasi (
 id_jenis INT AUTO_INCREMENT PRIMARY KEY,
 nama_validasi VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE pengajuan_validasi (
 id_pengajuan INT AUTO_INCREMENT PRIMARY KEY,
 nim VARCHAR(20) NOT NULL,
 id_jenis_validasi INT NOT NULL,
 tanggal_pengajuan DATE NOT NULL,
 status ENUM('Diajukan','Diproses','Disetujui','Ditolak') DEFAULT 'Diajukan',
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
 FOREIGN KEY (id_jenis_validasi) REFERENCES jenis_validasi(id_jenis)
) ENGINE=InnoDB;

CREATE TABLE dokumen_validasi (
 id_dokumen INT AUTO_INCREMENT PRIMARY KEY,
 id_pengajuan INT NOT NULL,
 nama_file VARCHAR(255) NOT NULL,
 FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_validasi(id_pengajuan)
) ENGINE=InnoDB;

CREATE TABLE penugasan_validator (
 id_penugasan INT AUTO_INCREMENT PRIMARY KEY,
 id_pengajuan INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 tanggal_penugasan DATE,
 FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_validasi(id_pengajuan),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE hasil_validasi (
 id_hasil INT AUTO_INCREMENT PRIMARY KEY,
 id_penugasan INT NOT NULL,
 hasil ENUM('Layak','Revisi','Tidak Layak') NOT NULL,
 catatan TEXT,
 FOREIGN KEY (id_penugasan) REFERENCES penugasan_validator(id_penugasan)
) ENGINE=InnoDB;

CREATE TABLE kategori_kompetisi (
 id_kategori INT AUTO_INCREMENT PRIMARY KEY,
 nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE kompetisi (
 id_kompetisi INT AUTO_INCREMENT PRIMARY KEY,
 id_kategori INT NOT NULL,
 nama_lomba VARCHAR(150) NOT NULL,
 penyelenggara VARCHAR(150),
 tanggal_mulai DATE,
 FOREIGN KEY (id_kategori) REFERENCES kategori_kompetisi(id_kategori)
) ENGINE=InnoDB;

CREATE TABLE tim_kompetisi (
 id_tim INT AUTO_INCREMENT PRIMARY KEY,
 id_kompetisi INT NOT NULL,
 nama_tim VARCHAR(100) NOT NULL,
 FOREIGN KEY (id_kompetisi) REFERENCES kompetisi(id_kompetisi)
) ENGINE=InnoDB;

CREATE TABLE anggota_tim (
 id_anggota INT AUTO_INCREMENT PRIMARY KEY,
 id_tim INT NOT NULL,
 nim VARCHAR(20) NOT NULL,
 posisi VARCHAR(50),
 UNIQUE KEY uq_anggota_tim (id_tim,nim),
 FOREIGN KEY (id_tim) REFERENCES tim_kompetisi(id_tim),
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim)
) ENGINE=InnoDB;

CREATE TABLE dosen_pendamping (
 id_pendamping INT AUTO_INCREMENT PRIMARY KEY,
 id_tim INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 UNIQUE KEY uq_tim_dosen (id_tim,nidn),
 FOREIGN KEY (id_tim) REFERENCES tim_kompetisi(id_tim),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE hasil_kompetisi (
 id_hasil INT AUTO_INCREMENT PRIMARY KEY,
 id_tim INT NOT NULL,
 peringkat VARCHAR(50),
 status_menang BOOLEAN DEFAULT FALSE,
 FOREIGN KEY (id_tim) REFERENCES tim_kompetisi(id_tim)
) ENGINE=InnoDB;

CREATE TABLE kategori_barang (
 id_kategori INT AUTO_INCREMENT PRIMARY KEY,
 nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE inventaris (
 id_barang INT AUTO_INCREMENT PRIMARY KEY,
 id_kategori INT NOT NULL,
 nama_barang VARCHAR(120) NOT NULL,
 kode_barang VARCHAR(50) NOT NULL UNIQUE,
 kondisi ENUM('Baik','Perlu Perbaikan','Rusak') DEFAULT 'Baik',
 FOREIGN KEY (id_kategori) REFERENCES kategori_barang(id_kategori)
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
 id_peminjaman INT AUTO_INCREMENT PRIMARY KEY,
 nim VARCHAR(20) NOT NULL,
 tanggal_pinjam DATE NOT NULL,
 status_peminjaman ENUM('Diajukan','Disetujui','Ditolak','Dikembalikan') DEFAULT 'Diajukan',
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim)
) ENGINE=InnoDB;

CREATE TABLE detail_peminjaman (
 id_detail INT AUTO_INCREMENT PRIMARY KEY,
 id_peminjaman INT NOT NULL,
 id_barang INT NOT NULL,
 jumlah_pinjam INT NOT NULL DEFAULT 1,
 UNIQUE KEY uq_detail_pinjam (id_peminjaman,id_barang),
 FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman),
 FOREIGN KEY (id_barang) REFERENCES inventaris(id_barang)
) ENGINE=InnoDB;

CREATE TABLE pengembalian (
 id_pengembalian INT AUTO_INCREMENT PRIMARY KEY,
 id_peminjaman INT NOT NULL UNIQUE,
 tanggal_kembali DATE NOT NULL,
 FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman)
) ENGINE=InnoDB;

CREATE TABLE laporan_kerusakan (
 id_laporan INT AUTO_INCREMENT PRIMARY KEY,
 id_barang INT NOT NULL,
 nim VARCHAR(20) NOT NULL,
 deskripsi TEXT NOT NULL,
 tanggal_laporan DATE NOT NULL,
 FOREIGN KEY (id_barang) REFERENCES inventaris(id_barang),
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim)
) ENGINE=InnoDB;

CREATE TABLE perbaikan (
 id_perbaikan INT AUTO_INCREMENT PRIMARY KEY,
 id_laporan INT NOT NULL,
 tindakan TEXT NOT NULL,
 tanggal_perbaikan DATE,
 FOREIGN KEY (id_laporan) REFERENCES laporan_kerusakan(id_laporan)
) ENGINE=InnoDB;

CREATE TABLE periode_akreditasi (
 id_periode INT AUTO_INCREMENT PRIMARY KEY,
 id_prodi INT NOT NULL,
 nama_periode VARCHAR(100) NOT NULL,
 tanggal_mulai DATE,
 tanggal_selesai DATE,
 FOREIGN KEY (id_prodi) REFERENCES prodi(id_prodi)
) ENGINE=InnoDB;

CREATE TABLE kriteria_akreditasi (
 id_kriteria INT AUTO_INCREMENT PRIMARY KEY,
 nama_kriteria VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE bukti_akreditasi (
 id_bukti INT AUTO_INCREMENT PRIMARY KEY,
 id_periode INT NOT NULL,
 id_kriteria INT NOT NULL,
 nama_bukti VARCHAR(200) NOT NULL,
 FOREIGN KEY (id_periode) REFERENCES periode_akreditasi(id_periode),
 FOREIGN KEY (id_kriteria) REFERENCES kriteria_akreditasi(id_kriteria)
) ENGINE=InnoDB;

CREATE TABLE penelitian_dosen (
 id_penelitian INT AUTO_INCREMENT PRIMARY KEY,
 nidn VARCHAR(20) NOT NULL,
 judul_penelitian VARCHAR(255) NOT NULL,
 tahun YEAR,
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE publikasi (
 id_publikasi INT AUTO_INCREMENT PRIMARY KEY,
 id_penelitian INT NOT NULL,
 nama_jurnal VARCHAR(150) NOT NULL,
 tahun YEAR,
 FOREIGN KEY (id_penelitian) REFERENCES penelitian_dosen(id_penelitian)
) ENGINE=InnoDB;

CREATE TABLE data_kelulusan (
 id_kelulusan INT AUTO_INCREMENT PRIMARY KEY,
 nim VARCHAR(20) NOT NULL,
 id_periode INT NOT NULL,
 tanggal_lulus DATE NOT NULL,
 lama_studi DECIMAL(3,1) NOT NULL,
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
 FOREIGN KEY (id_periode) REFERENCES periode_akreditasi(id_periode)
) ENGINE=InnoDB;

CREATE TABLE kegiatan_prodi (
 id_kegiatan INT AUTO_INCREMENT PRIMARY KEY,
 id_prodi INT NOT NULL,
 nama_kegiatan VARCHAR(150) NOT NULL,
 tanggal_kegiatan DATE,
 deskripsi TEXT,
 FOREIGN KEY (id_prodi) REFERENCES prodi(id_prodi)
) ENGINE=InnoDB;

CREATE TABLE pengumuman (
 id_pengumuman INT AUTO_INCREMENT PRIMARY KEY,
 id_prodi INT NOT NULL,
 judul VARCHAR(180) NOT NULL,
 isi TEXT,
 tanggal_publikasi DATE,
 FOREIGN KEY (id_prodi) REFERENCES prodi(id_prodi)
) ENGINE=InnoDB;

-- 7 tabel tambahan untuk mengimplementasikan relasi Many-to-Many
CREATE TABLE relasi_skripsi_dosen (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 id_skripsi INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 peran_pembimbing VARCHAR(30),
 UNIQUE KEY uq_relasi_skripsi_dosen (id_skripsi,nidn),
 FOREIGN KEY (id_skripsi) REFERENCES skripsi(id_skripsi),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE relasi_pengajuan_dosen (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 id_pengajuan INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 UNIQUE KEY uq_relasi_pengajuan_dosen (id_pengajuan,nidn),
 FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_validasi(id_pengajuan),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE relasi_mahasiswa_tim (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 nim VARCHAR(20) NOT NULL,
 id_tim INT NOT NULL,
 posisi VARCHAR(50),
 UNIQUE KEY uq_relasi_mahasiswa_tim (nim,id_tim),
 FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
 FOREIGN KEY (id_tim) REFERENCES tim_kompetisi(id_tim)
) ENGINE=InnoDB;

CREATE TABLE relasi_tim_dosen (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 id_tim INT NOT NULL,
 nidn VARCHAR(20) NOT NULL,
 UNIQUE KEY uq_relasi_tim_dosen (id_tim,nidn),
 FOREIGN KEY (id_tim) REFERENCES tim_kompetisi(id_tim),
 FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE relasi_peminjaman_inventaris (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 id_peminjaman INT NOT NULL,
 id_barang INT NOT NULL,
 jumlah INT NOT NULL DEFAULT 1,
 UNIQUE KEY uq_relasi_pinjam_barang (id_peminjaman,id_barang),
 FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman),
 FOREIGN KEY (id_barang) REFERENCES inventaris(id_barang)
) ENGINE=InnoDB;

CREATE TABLE relasi_periode_kriteria (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 id_periode INT NOT NULL,
 id_kriteria INT NOT NULL,
 UNIQUE KEY uq_relasi_periode_kriteria (id_periode,id_kriteria),
 FOREIGN KEY (id_periode) REFERENCES periode_akreditasi(id_periode),
 FOREIGN KEY (id_kriteria) REFERENCES kriteria_akreditasi(id_kriteria)
) ENGINE=InnoDB;

CREATE TABLE relasi_pengguna_peran (
 id_relasi INT AUTO_INCREMENT PRIMARY KEY,
 id_pengguna INT NOT NULL,
 id_peran INT NOT NULL,
 UNIQUE KEY uq_relasi_pengguna_peran (id_pengguna,id_peran),
 FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna),
 FOREIGN KEY (id_peran) REFERENCES peran(id_peran)
) ENGINE=InnoDB;

-- =========================================================
-- DATA CONTOH
-- Password akun demo: password (gunakan hash di aplikasi nyata)
-- =========================================================

INSERT INTO prodi (id_prodi,nama_prodi,jenjang) VALUES
(1,'Pendidikan Ilmu Komputer','S1'),
(2,'Ilmu Komputer','S1'),
(3,'Pendidikan Multimedia','S1'),
(4,'Pendidikan Teknologi Informasi','S1'),
(5,'Teknik Informatika','S1');

INSERT INTO mahasiswa (nim,id_prodi,nama,email,angkatan) VALUES
('2502231',1,'Yahfasyat Asabir Abuya','yahfasyat@example.com',2025),
('2502232',1,'Nadia Putri','nadia@example.com',2025),
('2502233',2,'Rizky Ramadhan','rizky@example.com',2025),
('2402201',1,'Alya Safitri','alya@example.com',2024),
('2402202',2,'Fajar Maulana','fajar@example.com',2024),
('2402203',3,'Dinda Maharani','dinda@example.com',2024),
('2302101',1,'Rafi Hidayat','rafi@example.com',2023),
('2302102',2,'Salsa Nabila','salsa@example.com',2023),
('2302103',3,'Dimas Pratama','dimas@example.com',2023),
('2302104',4,'Naufal Akbar','naufal@example.com',2023),
('2302105',5,'Intan Permata','intan@example.com',2023),
('2402204',4,'Bagas Saputra','bagas@example.com',2024),
('2402205',5,'Citra Lestari','citra@example.com',2024),
('2502234',3,'Raka Firmansyah','raka@example.com',2025),
('2502235',4,'Putri Amelia','putri@example.com',2025),
('2502236',5,'Ilham Fauzi','ilham@example.com',2025),
('2302106',1,'Kevin Wijaya','kevin@example.com',2023),
('2302107',2,'Mira Anggraini','mira@example.com',2023),
('2402206',3,'Tegar Nugraha','tegar@example.com',2024),
('2402207',4,'Nisa Aulia','nisa@example.com',2024);

INSERT INTO dosen (nidn,id_prodi,nama,email) VALUES
('001001',1,'Dr. Ahmad Yudi','ahmadyudi@example.com'),
('001002',1,'Dr. Siti Rahma','sitirahma@example.com'),
('001003',2,'R. Budi Santoso','budisantoso@example.com'),
('001004',3,'Dra. Lina Marlina','linamarlina@example.com'),
('001005',4,'D. Arif Setiawan','arifsetiawan@example.com'),
('001006',5,'Maya Puspita','mayapuspita@example.com'),
('001007',2,'Dedi Kurniawan','dedik@example.com'),
('001008',3,'Nina Kartika','ninak@example.com');

INSERT INTO pengguna (id_pengguna,username,password,nim,nidn) VALUES
(1,'admin_siprodi','password',NULL,NULL),
(2,'yahfasyat','password','2502231',NULL),
(3,'nadia','password','2502232',NULL),
(4,'rizky','password','2502233',NULL),
(5,'dosen_yudi','password',NULL,'001001'),
(6,'dosen_siti','password',NULL,'001002'),
(7,'dosen_budi','password',NULL,'001003'),
(8,'operator','password',NULL,NULL);

INSERT INTO peran (id_peran,nama_peran) VALUES
(1,'Administrator'),(2,'Mahasiswa'),(3,'Dosen'),(4,'Pengelola Prodi'),(5,'Validator');

INSERT INTO pengguna_peran (id_pengguna_peran,id_pengguna,id_peran) VALUES
(1,1,1),(2,2,2),(3,3,2),(4,4,2),(5,5,3),(6,6,3),(7,7,3),(8,8,4);

INSERT INTO topik_skripsi (id_topik,nama_topik) VALUES
(1,'Sistem Informasi'),(2,'Kecerdasan Buatan'),(3,'Pendidikan Teknologi'),(4,'Data Mining'),(5,'Pengembangan Media');

INSERT INTO skripsi (id_skripsi,nim,id_topik,judul,status,target_selesai) VALUES
(1,'2502231',1,'Sistem Informasi Monitoring Bimbingan Skripsi','Berjalan','2027-06-30'),
(2,'2502232',2,'Implementasi Machine Learning untuk Prediksi Akademik','Diajukan','2027-06-30'),
(3,'2502233',3,'Pengembangan Media Pembelajaran Interaktif','Revisi','2027-06-30'),
(4,'2402201',4,'Analisis Data Akademik Menggunakan Data Mining','Berjalan','2027-03-30'),
(5,'2402202',5,'Pengembangan Media Digital Berbasis Web','Selesai','2026-12-30'),
(6,'2402203',1,'Rancang Bangun Sistem Informasi Laboratorium','Berjalan','2027-05-30'),
(7,'2302101',2,'Sistem Rekomendasi Materi Pembelajaran','Revisi','2027-01-30'),
(8,'2302102',3,'Evaluasi Pembelajaran Berbasis Digital','Diajukan','2027-02-28'),
(9,'2302103',4,'Prediksi Kelulusan Mahasiswa','Berjalan','2027-04-30'),
(10,'2302104',5,'Media Interaktif untuk Pembelajaran Informatika','Berjalan','2027-05-30'),
(11,'2302105',1,'Sistem Informasi Manajemen Kegiatan Prodi','Selesai','2026-11-30'),
(12,'2402204',2,'Klasifikasi Sentimen Ulasan Pembelajaran','Berjalan','2027-06-30'),
(13,'2402205',3,'Pengembangan Modul Digital','Diajukan','2027-06-30'),
(14,'2502234',4,'Klasterisasi Data Prestasi Mahasiswa','Berjalan','2027-07-30'),
(15,'2502235',5,'Pengembangan Aplikasi Edukasi','Diajukan','2027-07-30'),
(16,'2502236',1,'Sistem Informasi Peminjaman Sarana','Berjalan','2027-07-30'),
(17,'2302106',2,'Deteksi Miskonsepsi Berbasis Sistem Cerdas','Revisi','2027-02-28'),
(18,'2302107',3,'Pengembangan Video Pembelajaran','Selesai','2026-12-15'),
(19,'2402206',4,'Analisis Kinerja Akademik','Berjalan','2027-03-30'),
(20,'2402207',5,'Rancang Bangun Portal Informasi Prodi','Diajukan','2027-06-30');

INSERT INTO dosen_pembimbing (id_pembimbing,id_skripsi,nidn,jenis_pembimbing) VALUES
(1,1,'001001','Pembimbing 1'),(2,2,'001002','Pembimbing 1'),
(3,3,'001003','Pembimbing 1'),(4,4,'001004','Pembimbing 1'),
(5,5,'001005','Pembimbing 1'),(6,6,'001006','Pembimbing 1'),
(7,7,'001007','Pembimbing 1'),(8,8,'001008','Pembimbing 1');

INSERT INTO bimbingan (id_bimbingan,id_skripsi,tanggal,progres,catatan) VALUES
(1,1,'2026-12-01','Bab I','Perbaiki latar belakang'),
(2,2,'2026-12-02','Proposal','Perjelas rumusan masalah'),
(3,3,'2026-12-03','Bab II','Tambahkan penelitian relevan'),
(4,4,'2026-12-04','Analisis','Periksa metode penelitian'),
(5,5,'2026-12-05','Finalisasi','Siapkan berkas sidang'),
(6,6,'2026-12-06','Bab I','Lengkapi tujuan penelitian'),
(7,7,'2026-12-07','Bab III','Perjelas alur sistem'),
(8,8,'2026-12-08','Proposal','Perbaiki instrumen'),
(9,9,'2026-12-09','Pengujian','Tambah skenario uji'),
(10,10,'2026-12-10','Bab II','Perbarui referensi'),
(11,11,'2026-12-11','Finalisasi','Cek format'),
(12,12,'2026-12-12','Bab I','Perjelas batasan'),
(13,13,'2026-12-13','Proposal','Tambahkan sumber'),
(14,14,'2026-12-14','Analisis','Validasi dataset'),
(15,15,'2026-12-15','Desain','Perbaiki antarmuka'),
(16,16,'2026-12-16','Bab III','Lengkapi rancangan basis data'),
(17,17,'2026-12-17','Pengujian','Evaluasi hasil'),
(18,18,'2026-12-18','Finalisasi','Siapkan dokumentasi'),
(19,19,'2026-12-19','Analisis','Periksa hasil olah data'),
(20,20,'2026-12-20','Proposal','Perbaiki sistematika');

INSERT INTO revisi_skripsi (id_revisi,id_bimbingan,deskripsi_revisi,status_revisi) VALUES
(1,1,'Menambahkan data pendukung','Proses'),(2,2,'Memperjelas variabel penelitian','Belum'),
(3,3,'Menambahkan jurnal terbaru','Selesai'),(4,4,'Memperbaiki teknik analisis','Proses'),
(5,5,'Menyesuaikan format penulisan','Selesai'),(6,6,'Melengkapi tujuan penelitian','Belum'),
(7,7,'Memperjelas diagram alur','Proses'),(8,8,'Merevisi instrumen penelitian','Belum'),
(9,9,'Menambah pengujian sistem','Proses'),(10,10,'Memperbarui referensi','Selesai'),
(11,11,'Memeriksa konsistensi istilah','Selesai'),(12,12,'Memperjelas batasan masalah','Belum'),
(13,13,'Menambah landasan teori','Proses'),(14,14,'Membersihkan dataset','Selesai'),
(15,15,'Memperbaiki tata letak','Proses'),(16,16,'Menambahkan constraint','Belum'),
(17,17,'Merevisi pembahasan','Proses'),(18,18,'Melengkapi lampiran','Selesai'),
(19,19,'Menambahkan interpretasi hasil','Belum'),(20,20,'Memperbaiki daftar pustaka','Proses');

INSERT INTO booking_bimbingan (id_booking,id_skripsi,nidn,waktu_booking,status_booking) VALUES
(1,1,'001001','2026-12-17 09:00:00','Disetujui'),
(2,2,'001002','2026-12-17 10:00:00','Menunggu'),
(3,3,'001003','2026-12-17 11:00:00','Disetujui'),
(4,4,'001004','2026-12-18 09:00:00','Menunggu'),
(5,5,'001005','2026-12-18 10:00:00','Selesai'),
(6,6,'001006','2026-12-18 11:00:00','Disetujui'),
(7,7,'001007','2026-12-19 09:00:00','Menunggu'),
(8,8,'001008','2026-12-19 10:00:00','Ditolak'),
(9,9,'001001','2026-12-19 11:00:00','Disetujui'),
(10,10,'001002','2026-12-20 09:00:00','Menunggu'),
(11,11,'001003','2026-12-20 10:00:00','Selesai'),
(12,12,'001004','2026-12-20 11:00:00','Disetujui'),
(13,13,'001005','2026-12-21 09:00:00','Menunggu'),
(14,14,'001006','2026-12-21 10:00:00','Disetujui'),
(15,15,'001007','2026-12-21 11:00:00','Menunggu'),
(16,16,'001008','2026-12-22 09:00:00','Disetujui'),
(17,17,'001001','2026-12-22 10:00:00','Menunggu'),
(18,18,'001002','2026-12-22 11:00:00','Selesai'),
(19,19,'001003','2026-12-23 09:00:00','Disetujui'),
(20,20,'001004','2026-12-23 10:00:00','Menunggu');

INSERT INTO jenis_validasi (id_jenis,nama_validasi) VALUES
(1,'Validasi Media Pembelajaran'),(2,'Validasi Soal'),(3,'Validasi Instrumen'),
(4,'Validasi Modul'),(5,'Validasi Materi');

INSERT INTO pengajuan_validasi (id_pengajuan,nim,id_jenis_validasi,tanggal_pengajuan,status) VALUES
(1,'2502231',1,'2026-12-01','Diproses'),(2,'2502232',2,'2026-12-02','Diajukan'),
(3,'2502233',3,'2026-12-03','Disetujui'),(4,'2402201',4,'2026-12-04','Diproses'),
(5,'2402202',5,'2026-12-05','Ditolak'),(6,'2402203',1,'2026-12-06','Diajukan'),
(7,'2302101',2,'2026-12-07','Diproses'),(8,'2302102',3,'2026-12-08','Disetujui'),
(9,'2302103',4,'2026-12-09','Diajukan'),(10,'2302104',5,'2026-12-10','Diproses'),
(11,'2302105',1,'2026-12-11','Disetujui'),(12,'2402204',2,'2026-12-12','Diajukan'),
(13,'2402205',3,'2026-12-13','Diproses'),(14,'2502234',4,'2026-12-14','Disetujui'),
(15,'2502235',5,'2026-12-15','Diajukan'),(16,'2502236',1,'2026-12-16','Diproses'),
(17,'2302106',2,'2026-12-17','Diajukan'),(18,'2302107',3,'2026-12-18','Disetujui'),
(19,'2402206',4,'2026-12-19','Diproses'),(20,'2402207',5,'2026-12-20','Diajukan');

INSERT INTO dokumen_validasi (id_dokumen,id_pengajuan,nama_file) VALUES
(1,1,'media_interaktif.pdf'),(2,2,'soal_pretest.pdf'),(3,3,'instrumen_penelitian.pdf'),
(4,4,'modul_ajar.pdf'),(5,5,'materi_pembelajaran.pdf'),(6,6,'media_video.pdf'),
(7,7,'soal_posttest.pdf'),(8,8,'lembar_observasi.pdf'),(9,9,'modul_digital.pdf'),
(10,10,'materi_informatika.pdf'),(11,11,'media_animasi.pdf'),(12,12,'soal_evaluasi.pdf'),
(13,13,'instrumen_angket.pdf'),(14,14,'modul_interaktif.pdf'),(15,15,'materi_data.pdf'),
(16,16,'media_web.pdf'),(17,17,'soal_diagnostik.pdf'),(18,18,'lembar_validasi.pdf'),
(19,19,'modul_proyek.pdf'),(20,20,'materi_kuliah.pdf');

INSERT INTO penugasan_validator (id_penugasan,id_pengajuan,nidn,tanggal_penugasan) VALUES
(1,1,'001001','2026-12-02'),(2,2,'001002','2026-12-03'),
(3,3,'001003','2026-12-04'),(4,4,'001004','2026-12-05'),
(5,5,'001005','2026-12-06'),(6,6,'001006','2026-12-07'),
(7,7,'001007','2026-12-08'),(8,8,'001008','2026-12-09'),
(9,9,'001001','2026-12-10'),(10,10,'001002','2026-12-11'),
(11,11,'001003','2026-12-12'),(12,12,'001004','2026-12-13'),
(13,13,'001005','2026-12-14'),(14,14,'001006','2026-12-15'),
(15,15,'001007','2026-12-16'),(16,16,'001008','2026-12-17'),
(17,17,'001001','2026-12-18'),(18,18,'001002','2026-12-19'),
(19,19,'001003','2026-12-20'),(20,20,'001004','2026-12-21');

INSERT INTO hasil_validasi (id_hasil,id_penugasan,hasil,catatan) VALUES
(1,1,'Revisi','Perlu perbaikan tampilan'),(2,2,'Layak','Soal sesuai indikator'),
(3,3,'Layak','Instrumen dapat digunakan'),(4,4,'Revisi','Lengkapi tujuan pembelajaran'),
(5,5,'Tidak Layak','Materi perlu disusun ulang'),(6,6,'Layak','Media sesuai'),
(7,7,'Revisi','Perbaiki tingkat kesulitan'),(8,8,'Layak','Lembar observasi lengkap'),
(9,9,'Revisi','Tambahkan petunjuk penggunaan'),(10,10,'Layak','Materi sesuai'),
(11,11,'Layak','Animasi dapat digunakan'),(12,12,'Revisi','Perbaiki redaksi soal'),
(13,13,'Layak','Angket sudah sesuai'),(14,14,'Layak','Modul lengkap'),
(15,15,'Revisi','Tambahkan referensi'),(16,16,'Layak','Media berfungsi'),
(17,17,'Revisi','Perjelas indikator'),(18,18,'Layak','Format validasi sesuai'),
(19,19,'Layak','Modul dapat digunakan'),(20,20,'Revisi','Perbaiki konsistensi istilah');

INSERT INTO kategori_kompetisi (id_kategori,nama_kategori) VALUES
(1,'Akademik'),(2,'Pemrograman'),(3,'Karya Tulis Ilmiah'),(4,'Desain'),(5,'Inovasi');

INSERT INTO kompetisi (id_kompetisi,id_kategori,nama_lomba,penyelenggara,tanggal_mulai) VALUES
(1,1,'Olimpiade Komputer','Universitas A','2026-10-01'),
(2,2,'Competitive Programming','Universitas B','2026-10-05'),
(3,3,'Lomba Karya Tulis','Universitas C','2026-10-10'),
(4,4,'UI/UX Design Challenge','Komunitas D','2026-10-15'),
(5,5,'Innovation Competition','Universitas E','2026-10-20'),
(6,1,'Data Science Contest','Universitas F','2026-11-01'),
(7,2,'Web Development Contest','Universitas G','2026-11-05'),
(8,3,'Essay Competition','Universitas H','2026-11-10');

INSERT INTO tim_kompetisi (id_tim,id_kompetisi,nama_tim) VALUES
(1,1,'Code Pioneer'),(2,2,'Binary Team'),(3,3,'Siprodi Research'),
(4,4,'Pixel Works'),(5,5,'Innovate UPI'),(6,6,'Data Squad'),
(7,7,'Web Crafters'),(8,8,'Think Tank');

INSERT INTO anggota_tim (id_anggota,id_tim,nim,posisi) VALUES
(1,1,'2502231','Ketua'),(2,2,'2502232','Ketua'),(3,3,'2502233','Ketua'),
(4,4,'2402201','Ketua'),(5,5,'2402202','Ketua'),(6,6,'2402203','Ketua'),
(7,7,'2302101','Ketua'),(8,8,'2302102','Ketua'),
(9,1,'2302103','Anggota'),(10,2,'2302104','Anggota'),
(11,3,'2302105','Anggota'),(12,4,'2402204','Anggota'),
(13,5,'2402205','Anggota'),(14,6,'2502234','Anggota'),
(15,7,'2502235','Anggota'),(16,8,'2502236','Anggota'),
(17,1,'2302106','Anggota'),(18,2,'2302107','Anggota'),
(19,3,'2402206','Anggota'),(20,4,'2402207','Anggota');

INSERT INTO dosen_pendamping (id_pendamping,id_tim,nidn) VALUES
(1,1,'001001'),(2,2,'001002'),(3,3,'001003'),(4,4,'001004'),
(5,5,'001005'),(6,6,'001006'),(7,7,'001007'),(8,8,'001008');

INSERT INTO hasil_kompetisi (id_hasil,id_tim,peringkat,status_menang) VALUES
(1,1,'Juara 1',1),(2,2,'Finalis',0),(3,3,'Juara 2',1),(4,4,'Harapan 1',1),
(5,5,'Peserta',0),(6,6,'Juara 3',1),(7,7,'Finalis',0),(8,8,'Juara 1',1);

INSERT INTO kategori_barang (id_kategori,nama_kategori) VALUES
(1,'Elektronik'),(2,'Perangkat Komputer'),(3,'Peralatan Presentasi'),
(4,'Perabot'),(5,'Peralatan Laboratorium');

INSERT INTO inventaris (id_barang,id_kategori,nama_barang,kode_barang,kondisi) VALUES
(1,1,'Proyektor Epson','INV-001','Baik'),(2,2,'Laptop Lenovo','INV-002','Baik'),
(3,3,'Pointer Presenter','INV-003','Baik'),(4,4,'Kursi Lipat','INV-004','Perlu Perbaikan'),
(5,5,'Multimeter Digital','INV-005','Baik'),(6,2,'Komputer Desktop','INV-006','Baik'),
(7,1,'Kamera DSLR','INV-007','Baik'),(8,3,'Layar Proyektor','INV-008','Baik'),
(9,4,'Meja Portable','INV-009','Rusak'),(10,5,'Arduino Kit','INV-010','Baik');

INSERT INTO peminjaman (id_peminjaman,nim,tanggal_pinjam,status_peminjaman) VALUES
(1,'2502231','2026-12-01','Dikembalikan'),(2,'2502232','2026-12-02','Disetujui'),
(3,'2502233','2026-12-03','Diajukan'),(4,'2402201','2026-12-04','Dikembalikan'),
(5,'2402202','2026-12-05','Disetujui'),(6,'2402203','2026-12-06','Diajukan'),
(7,'2302101','2026-12-07','Dikembalikan'),(8,'2302102','2026-12-08','Disetujui'),
(9,'2302103','2026-12-09','Diajukan'),(10,'2302104','2026-12-10','Dikembalikan'),
(11,'2302105','2026-12-11','Disetujui'),(12,'2402204','2026-12-12','Diajukan'),
(13,'2402205','2026-12-13','Dikembalikan'),(14,'2502234','2026-12-14','Disetujui'),
(15,'2502235','2026-12-15','Diajukan'),(16,'2502236','2026-12-16','Dikembalikan'),
(17,'2302106','2026-12-17','Disetujui'),(18,'2302107','2026-12-18','Diajukan'),
(19,'2402206','2026-12-19','Dikembalikan'),(20,'2402207','2026-12-20','Disetujui');

INSERT INTO detail_peminjaman (id_detail,id_peminjaman,id_barang,jumlah_pinjam) VALUES
(1,1,1,1),(2,2,2,1),(3,3,3,2),(4,4,4,5),(5,5,5,1),
(6,6,6,1),(7,7,7,1),(8,8,8,1),(9,9,9,2),(10,10,10,3),
(11,11,1,1),(12,12,2,1),(13,13,3,1),(14,14,4,2),(15,15,5,1),
(16,16,6,1),(17,17,7,1),(18,18,8,1),(19,19,9,1),(20,20,10,2);

INSERT INTO pengembalian (id_pengembalian,id_peminjaman,tanggal_kembali) VALUES
(1,1,'2026-12-03'),(2,4,'2026-12-06'),(3,7,'2026-12-09'),
(4,10,'2026-12-12'),(5,13,'2026-12-15'),(6,16,'2026-12-18'),
(7,19,'2026-12-21');

INSERT INTO laporan_kerusakan (id_laporan,id_barang,nim,deskripsi,tanggal_laporan) VALUES
(1,4,'2502231','Kaki kursi longgar','2026-12-02'),
(2,9,'2502232','Meja portable patah','2026-12-03'),
(3,1,'2502233','Kabel proyektor bermasalah','2026-12-04'),
(4,2,'2402201','Baterai laptop cepat habis','2026-12-05'),
(5,3,'2402202','Tombol pointer tidak responsif','2026-12-06'),
(6,5,'2402203','Layar multimeter redup','2026-12-07'),
(7,6,'2302101','Komputer lambat menyala','2026-12-08'),
(8,7,'2302102','Lensa kamera perlu dibersihkan','2026-12-09'),
(9,8,'2302103','Dudukan layar longgar','2026-12-10'),
(10,10,'2302104','Kabel Arduino hilang','2026-12-11'),
(11,4,'2302105','Sandaran kursi rusak','2026-12-12'),
(12,9,'2402204','Permukaan meja retak','2026-12-13'),
(13,1,'2402205','Remote proyektor tidak berfungsi','2026-12-14'),
(14,2,'2502234','Keyboard laptop rusak','2026-12-15'),
(15,3,'2502235','Pointer sulit diisi daya','2026-12-16'),
(16,5,'2502236','Probe multimeter aus','2026-12-17'),
(17,6,'2302106','Port USB bermasalah','2026-12-18'),
(18,7,'2302107','Tutup lensa hilang','2026-12-19'),
(19,8,'2402206','Kain layar sobek','2026-12-20'),
(20,10,'2402207','Board Arduino tidak terdeteksi','2026-12-21');

INSERT INTO perbaikan (id_perbaikan,id_laporan,tindakan,tanggal_perbaikan) VALUES
(1,1,'Mengencangkan baut kursi','2026-12-04'),(2,2,'Mengganti meja portable','2026-12-05'),
(3,3,'Mengganti kabel HDMI','2026-12-06'),(4,4,'Pemeriksaan baterai','2026-12-07'),
(5,5,'Membersihkan dan menguji tombol','2026-12-08'),(6,6,'Mengganti baterai','2026-12-09'),
(7,7,'Pemeriksaan sistem operasi','2026-12-10'),(8,8,'Pembersihan lensa','2026-12-11'),
(9,9,'Mengencangkan dudukan','2026-12-12'),(10,10,'Melengkapi kabel','2026-12-13'),
(11,11,'Mengganti sandaran','2026-12-14'),(12,12,'Perbaikan permukaan','2026-12-15'),
(13,13,'Mengganti remote','2026-12-16'),(14,14,'Mengganti keyboard','2026-12-17'),
(15,15,'Memeriksa konektor daya','2026-12-18'),(16,16,'Mengganti probe','2026-12-19'),
(17,17,'Pemeriksaan port','2026-12-20'),(18,18,'Pengadaan tutup lensa','2026-12-21'),
(19,19,'Mengganti kain layar','2026-12-22'),(20,20,'Memeriksa board','2026-12-23');

INSERT INTO periode_akreditasi (id_periode,id_prodi,nama_periode,tanggal_mulai,tanggal_selesai) VALUES
(1,1,'Akreditasi 2024-2029','2024-01-01','2029-12-31'),
(2,2,'Akreditasi 2023-2028','2023-01-01','2028-12-31'),
(3,3,'Akreditasi 2024-2029','2024-01-01','2029-12-31'),
(4,4,'Akreditasi 2025-2030','2025-01-01','2030-12-31'),
(5,5,'Akreditasi 2025-2030','2025-01-01','2030-12-31');

INSERT INTO kriteria_akreditasi (id_kriteria,nama_kriteria) VALUES
(1,'Visi, Misi, Tujuan dan Strategi'),(2,'Tata Pamong dan Tata Kelola'),
(3,'Mahasiswa'),(4,'Sumber Daya Manusia'),(5,'Pendidikan'),
(6,'Penelitian'),(7,'Pengabdian kepada Masyarakat'),(8,'Luaran dan Capaian Tridharma');

INSERT INTO bukti_akreditasi (id_bukti,id_periode,id_kriteria,nama_bukti) VALUES
(1,1,1,'Dokumen visi misi'),(2,1,2,'Dokumen tata kelola'),
(3,2,3,'Laporan data mahasiswa'),(4,2,4,'Data dosen dan tenaga kependidikan'),
(5,3,5,'Dokumen kurikulum'),(6,3,6,'Laporan penelitian'),
(7,4,7,'Laporan pengabdian'),(8,4,8,'Data luaran lulusan'),
(9,5,1,'Evaluasi visi misi'),(10,5,5,'Evaluasi pembelajaran');

INSERT INTO penelitian_dosen (id_penelitian,nidn,judul_penelitian,tahun) VALUES
(1,'001001','Pengembangan Sistem Informasi Akademik',2025),
(2,'001002','Analisis Pembelajaran Digital',2025),
(3,'001003','Penerapan Machine Learning Pendidikan',2024),
(4,'001004','Pengembangan Media Interaktif',2024),
(5,'001005','Evaluasi Teknologi Pembelajaran',2026),
(6,'001006','Data Mining untuk Pendidikan',2026),
(7,'001007','Sistem Rekomendasi Materi',2025),
(8,'001008','Pengembangan Modul Digital',2026);

INSERT INTO publikasi (id_publikasi,id_penelitian,nama_jurnal,tahun) VALUES
(1,1,'Jurnal Sistem Informasi',2025),(2,2,'Jurnal Pendidikan Digital',2025),
(3,3,'Jurnal Kecerdasan Buatan',2024),(4,4,'Jurnal Media Pembelajaran',2024),
(5,5,'Jurnal Teknologi Pendidikan',2026),(6,6,'Jurnal Data Science',2026),
(7,7,'Jurnal Informatika',2025),(8,8,'Jurnal Inovasi Pendidikan',2026);

INSERT INTO data_kelulusan (id_kelulusan,nim,id_periode,tanggal_lulus,lama_studi) VALUES
(1,'2302101',1,'2026-08-15',3.8),(2,'2302102',2,'2026-08-20',4.0),
(3,'2302103',3,'2026-09-01',3.9),(4,'2302104',4,'2026-09-10',4.1),
(5,'2302105',5,'2026-09-15',4.0),(6,'2302106',1,'2026-10-01',4.2),
(7,'2302107',2,'2026-10-10',4.0);

INSERT INTO kegiatan_prodi (id_kegiatan,id_prodi,nama_kegiatan,tanggal_kegiatan,deskripsi) VALUES
(1,1,'Seminar Akademik','2026-12-01','Seminar pengembangan akademik'),
(2,2,'Workshop Pemrograman','2026-12-03','Pelatihan pemrograman'),
(3,3,'Pameran Karya','2026-12-05','Pameran karya mahasiswa'),
(4,4,'Kuliah Umum','2026-12-07','Kuliah umum teknologi'),
(5,5,'Pelatihan Basis Data','2026-12-09','Pelatihan pengelolaan basis data');

INSERT INTO pengumuman (id_pengumuman,id_prodi,judul,isi,tanggal_publikasi) VALUES
(1,1,'Jadwal Seminar Proposal','Informasi jadwal seminar proposal.','2026-12-01'),
(2,2,'Pendaftaran Kompetisi','Pendaftaran kompetisi telah dibuka.','2026-12-02'),
(3,3,'Pengumpulan Karya','Batas pengumpulan karya mahasiswa.','2026-12-03'),
(4,4,'Perubahan Jadwal Kuliah','Informasi perubahan jadwal.','2026-12-04'),
(5,5,'Pemeliharaan Laboratorium','Laboratorium menjalani pemeliharaan.','2026-12-05');

-- Seed 7 tabel relasi M:N
INSERT INTO relasi_skripsi_dosen (id_skripsi,nidn,peran_pembimbing) VALUES
(1,'001001','Pembimbing 1'),(2,'001002','Pembimbing 1'),(3,'001003','Pembimbing 1'),
(4,'001004','Pembimbing 1'),(5,'001005','Pembimbing 1'),(6,'001006','Pembimbing 1'),
(7,'001007','Pembimbing 1'),(8,'001008','Pembimbing 1');

INSERT INTO relasi_pengajuan_dosen (id_pengajuan,nidn) VALUES
(1,'001001'),(2,'001002'),(3,'001003'),(4,'001004'),(5,'001005'),
(6,'001006'),(7,'001007'),(8,'001008');

INSERT INTO relasi_mahasiswa_tim (nim,id_tim,posisi) VALUES
('2502231',1,'Ketua'),('2502232',2,'Ketua'),('2502233',3,'Ketua'),
('2402201',4,'Ketua'),('2402202',5,'Ketua'),('2402203',6,'Ketua'),
('2302101',7,'Ketua'),('2302102',8,'Ketua'),('2302103',1,'Anggota'),
('2302104',2,'Anggota');

INSERT INTO relasi_tim_dosen (id_tim,nidn) VALUES
(1,'001001'),(2,'001002'),(3,'001003'),(4,'001004'),
(5,'001005'),(6,'001006'),(7,'001007'),(8,'001008');

INSERT INTO relasi_peminjaman_inventaris (id_peminjaman,id_barang,jumlah) VALUES
(1,1,1),(2,2,1),(3,3,2),(4,4,5),(5,5,1),(6,6,1),(7,7,1),
(8,8,1),(9,9,2),(10,10,3),(11,1,1),(12,2,1),(13,3,1),
(14,4,2),(15,5,1),(16,6,1),(17,7,1),(18,8,1),(19,9,1),(20,10,2);

INSERT INTO relasi_periode_kriteria (id_periode,id_kriteria) VALUES
(1,1),(1,2),(2,3),(2,4),(3,5),(3,6),(4,7),(4,8),(5,1),(5,5);

INSERT INTO relasi_pengguna_peran (id_pengguna,id_peran) VALUES
(1,1),(2,2),(3,2),(4,2),(5,3),(6,3),(7,3),(8,4);

-- =========================================================
-- TIGA CONTOH LAPORAN (jalankan terpisah bila diperlukan)
-- =========================================================

-- 1. Jumlah mahasiswa per program studi
-- SELECT p.nama_prodi, COUNT(m.nim) AS jumlah_mahasiswa
-- FROM prodi p LEFT JOIN mahasiswa m ON p.id_prodi=m.id_prodi
-- GROUP BY p.id_prodi, p.nama_prodi;

-- 2. Rekap bimbingan per skripsi
-- SELECT s.judul, m.nama AS mahasiswa, COUNT(b.id_bimbingan) AS jumlah_bimbingan
-- FROM skripsi s JOIN mahasiswa m ON s.nim=m.nim
-- LEFT JOIN bimbingan b ON s.id_skripsi=b.id_skripsi
-- GROUP BY s.id_skripsi, s.judul, m.nama;

-- 3. Rekap peminjaman barang
-- SELECT i.nama_barang, SUM(d.jumlah_pinjam) AS total_dipinjam
-- FROM inventaris i JOIN detail_peminjaman d ON i.id_barang=d.id_barang
-- GROUP BY i.id_barang, i.nama_barang;

-- Catatan: Password di atas hanya data demo plaintext. Untuk aplikasi nyata,
-- simpan password menggunakan password_hash() di PHP.
