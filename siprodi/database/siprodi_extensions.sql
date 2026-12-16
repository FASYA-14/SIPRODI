-- ============================================================================
-- SIPRODI: Tabel Pendukung Autentikasi Email Umum, Pengajuan Layanan,
-- Riwayat Proses, Notifikasi Real-Time, dan Log Aktivitas
-- (Ditambahkan tanpa mengubah 38 entitas & 7 relasi M:N utama)
-- ============================================================================

USE `siprodi`;

CREATE TABLE IF NOT EXISTS `akun_auth` (
  `id_auth` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `nama_tampilan` VARCHAR(120) DEFAULT NULL,
  `email_verified_at` DATETIME DEFAULT NULL,
  `verification_token` VARCHAR(100) DEFAULT NULL,
  `reset_token_hash` VARCHAR(100) DEFAULT NULL,
  `reset_expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_auth`),
  UNIQUE KEY `uq_akun_pengguna` (`id_pengguna`),
  UNIQUE KEY `uq_akun_email` (`email`),
  CONSTRAINT `fk_akun_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permintaan_layanan` (
  `id_permintaan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT NOT NULL,
  `nama_pemohon` VARCHAR(120) NOT NULL,
  `email_pemohon` VARCHAR(150) NOT NULL,
  `jenis_layanan` VARCHAR(100) NOT NULL,
  `judul_permintaan` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `lampiran_nama` VARCHAR(255) DEFAULT NULL,
  `lampiran_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Menunggu Persetujuan','Sedang Ditinjau','Memerlukan Perbaikan','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Menunggu Persetujuan',
  `catatan_admin` TEXT DEFAULT NULL,
  `diproses_oleh` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_permintaan`),
  KEY `idx_permintaan_user` (`id_pengguna`),
  KEY `idx_permintaan_status` (`status`),
  CONSTRAINT `fk_permintaan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `riwayat_permintaan` (
  `id_riwayat` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_permintaan` INT UNSIGNED NOT NULL,
  `id_aktor` INT DEFAULT NULL,
  `nama_aktor` VARCHAR(120) NOT NULL,
  `aksi` VARCHAR(100) NOT NULL,
  `status_sebelum` VARCHAR(60) DEFAULT NULL,
  `status_sesudah` VARCHAR(60) NOT NULL,
  `catatan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_riwayat`),
  KEY `idx_riwayat_permintaan` (`id_permintaan`),
  CONSTRAINT `fk_riwayat_permintaan` FOREIGN KEY (`id_permintaan`) REFERENCES `permintaan_layanan` (`id_permintaan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifikasi_sistem` (
  `id_notifikasi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna_tujuan` INT DEFAULT NULL,
  `target_role` VARCHAR(50) DEFAULT NULL,
  `judul` VARCHAR(160) NOT NULL,
  `pesan` VARCHAR(255) NOT NULL,
  `tautan` VARCHAR(255) NOT NULL,
  `tone` ENUM('info','warning','success','danger') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `idx_notif_tujuan` (`id_pengguna_tujuan`, `is_read`),
  KEY `idx_notif_role` (`target_role`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `log_aktivitas` (
  `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT DEFAULT NULL,
  `nama_aktor` VARCHAR(120) NOT NULL,
  `peran_aktor` VARCHAR(60) NOT NULL,
  `aktivitas` VARCHAR(150) NOT NULL,
  `detail` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_log_waktu` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
