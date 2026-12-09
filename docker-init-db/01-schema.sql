-- BinaUmmah Database Schema for Docker Development
-- Auto-generated from project analysis

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `binaummah` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `binaummah`;

-- --------------------------------------------------------
-- Table: kategori
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kategori` (`nama_kategori`) VALUES
('Zakat'), ('Infaq'), ('Sedekah'), ('Wakaf'), ('Kemanusiaan'), ('Pendidikan');

-- --------------------------------------------------------
-- Table: pengguna
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengguna` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `nomor_whatsapp` varchar(20) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','superadmin') NOT NULL DEFAULT 'admin',
  `status` enum('aktif','nonaktif','ditangguhkan') NOT NULL DEFAULT 'aktif',
  `google_2fa_secret` varchar(255) DEFAULT NULL,
  `google_2fa_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `google_2fa_recovery_codes` text DEFAULT NULL,
  `google_2fa_setup_at` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT CURRENT_TIMESTAMP,
  `last_logout` datetime DEFAULT NULL,
  `tanggal_dibuat` datetime DEFAULT CURRENT_TIMESTAMP,
  `tanggal_diperbarui` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `tanggal_dinonaktifkan` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Local development admin only: email=admin@example.com, password=password (bcrypt)
INSERT INTO `pengguna` (`nama_lengkap`, `email`, `password`, `role`, `status`, `google_2fa_enabled`) VALUES
('Admin Dev', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', 'aktif', 0);

-- --------------------------------------------------------
-- Table: program_donasi
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `program_donasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `target_nominal` bigint(20) DEFAULT 0,
  `kategori_id` int(11) DEFAULT NULL,
  `tanggal_dibuat` datetime DEFAULT CURRENT_TIMESTAMP,
  `tanggal_berakhir` datetime DEFAULT NULL,
  `tampil_beranda` tinyint(1) DEFAULT 0,
  `status` enum('aktif','nonaktif','selesai') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `kategori_id` (`kategori_id`),
  CONSTRAINT `fk_program_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: gambar_program
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gambar_program` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `program_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `urutan` tinyint(3) UNSIGNED DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `fk_gambar_program` FOREIGN KEY (`program_id`) REFERENCES `program_donasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: rekening_bank
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rekening_bank` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_bank` varchar(100) NOT NULL,
  `nama_rekening` varchar(100) NOT NULL,
  `nomor_rekening` varchar(100) NOT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `terakhir_dinyalakan` datetime DEFAULT NULL,
  `terakhir_dimatikan` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: qris_dinamis
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `qris_dinamis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `merchant_id` varchar(100) DEFAULT NULL,
  `client_key` varchar(100) DEFAULT NULL,
  `server_key` varchar(255) DEFAULT NULL,
  `terminal_id` varchar(100) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'nonaktif',
  `terakhir_dinyalakan` datetime DEFAULT NULL,
  `terakhir_dimatikan` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: qris_statis
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `qris_statis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `gambar_qris` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'nonaktif',
  `terakhir_dinyalakan` datetime DEFAULT NULL,
  `terakhir_dimatikan` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: metode_pembayaran
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `metode_pembayaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_metode` varchar(50) NOT NULL,
  `kode` enum('qris_dinamis','qris_statis','bank_muamalat','bank_syariah_indonesia') NOT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `type_table` enum('qris_dinamis','qris_statis','rekening_bank') DEFAULT NULL,
  `type_id` int(11) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `ref_format` varchar(10) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: donasi
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `donasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nomor_referensi` varchar(50) DEFAULT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `nomor_whatsapp` varchar(20) DEFAULT NULL,
  `nominal_donasi` bigint(20) NOT NULL DEFAULT 0,
  `metode_pembayaran_id` int(11) DEFAULT NULL,
  `bukti_donasi` varchar(255) DEFAULT NULL,
  `program_donasi_id` int(11) DEFAULT NULL,
  `pesan_doa` text DEFAULT NULL,
  `status_donasi` enum('menunggu','berhasil','gagal') NOT NULL DEFAULT 'menunggu',
  `anonim` tinyint(1) DEFAULT 0,
  `tanggal_dibuat` datetime DEFAULT CURRENT_TIMESTAMP,
  `tanggal_verifikasi` datetime DEFAULT NULL,
  `tanggal_gagal` datetime DEFAULT NULL,
  `alasan_gagal` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `metode_pembayaran_id` (`metode_pembayaran_id`),
  KEY `program_donasi_id` (`program_donasi_id`),
  CONSTRAINT `fk_donasi_metode` FOREIGN KEY (`metode_pembayaran_id`) REFERENCES `metode_pembayaran` (`id`),
  CONSTRAINT `fk_donasi_program` FOREIGN KEY (`program_donasi_id`) REFERENCES `program_donasi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: dokumentasi
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `dokumentasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) NOT NULL,
  `slug` varchar(150) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `kategori_id` int(11) DEFAULT NULL,
  `program_donasi_id` int(11) DEFAULT NULL,
  `lokasi_kegiatan` varchar(255) DEFAULT NULL,
  `tanggal_kegiatan` date DEFAULT NULL,
  `tipe` enum('penyaluran','umum') NOT NULL DEFAULT 'umum',
  `status_publikasi` enum('draft','aktif','nonaktif') NOT NULL DEFAULT 'draft',
  `tampil_beranda` tinyint(1) DEFAULT 0,
  `tanggal_dibuat` datetime DEFAULT CURRENT_TIMESTAMP,
  `tanggal_diperbarui` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `donasi_disalurkan` bigint(20) DEFAULT 0,
  `penerima_donasi` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `kategori_id` (`kategori_id`),
  KEY `program_donasi_id` (`program_donasi_id`),
  CONSTRAINT `fk_dok_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`),
  CONSTRAINT `fk_dok_program` FOREIGN KEY (`program_donasi_id`) REFERENCES `program_donasi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: media_dokumentasi
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `media_dokumentasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dokumentasi_id` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `tipe` enum('gambar','video') NOT NULL DEFAULT 'gambar',
  PRIMARY KEY (`id`),
  KEY `dokumentasi_id` (`dokumentasi_id`),
  CONSTRAINT `fk_media_dok` FOREIGN KEY (`dokumentasi_id`) REFERENCES `dokumentasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: qris_log
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `qris_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_transaksi` varchar(100) DEFAULT NULL,
  `waktu` datetime DEFAULT NULL,
  `program_donasi_id` int(11) DEFAULT NULL,
  `nominal` bigint(20) DEFAULT 0,
  `fee` bigint(20) DEFAULT 0,
  `status` enum('pending','berhasil','gagal') NOT NULL DEFAULT 'pending',
  `last_status` varchar(50) DEFAULT NULL,
  `tanggal_dibuat` datetime DEFAULT CURRENT_TIMESTAMP,
  `raw_response` mediumtext DEFAULT NULL,
  `notification_payload` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `program_donasi_id` (`program_donasi_id`),
  CONSTRAINT `fk_qris_log_program` FOREIGN KEY (`program_donasi_id`) REFERENCES `program_donasi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: pengaturan_website
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengaturan_website` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `logo_utama` varchar(255) DEFAULT NULL,
  `logo_partner` varchar(255) DEFAULT NULL,
  `url_youtube` varchar(255) DEFAULT NULL,
  `url_instagram` varchar(255) DEFAULT NULL,
  `url_facebook` varchar(255) DEFAULT NULL,
  `url_google_maps` varchar(255) DEFAULT NULL,
  `nomor_whatsapp` varchar(20) DEFAULT NULL,
  `alamat_lengkap` text DEFAULT NULL,
  `hero_1` varchar(255) DEFAULT NULL,
  `hero_2` varchar(255) DEFAULT NULL,
  `hero_3` varchar(255) DEFAULT NULL,
  `terakhir_diubah` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pengaturan_website` (`id`, `nomor_whatsapp`, `alamat_lengkap`) VALUES
(1, '6281234567890', 'Alamat BMT Bina Ummah');

-- --------------------------------------------------------
-- Table: refresh_tokens
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `refresh_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `token_hash` (`token_hash`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
