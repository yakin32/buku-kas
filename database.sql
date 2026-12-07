-- Database schema for BukuKas (MySQL / XAMPP)
CREATE DATABASE IF NOT EXISTS `buku_kas`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `buku_kas`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `nama_usaha` VARCHAR(120) NOT NULL DEFAULT 'BukuKas Bu Novi',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pemasukan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tanggal_pemasukan` DATE NOT NULL,
  `sumber` VARCHAR(200) NOT NULL DEFAULT 'Pemasukan',
  `keterangan` TEXT NULL,
  `nominal` DECIMAL(15,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pemasukan_tanggal` (`tanggal_pemasukan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengeluaran` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tanggal_pengeluaran` DATE NOT NULL,
  `keterangan` TEXT NOT NULL,
  `nominal` DECIMAL(15,2) NOT NULL,
  `kategori` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pengeluaran_tanggal` (`tanggal_pengeluaran`),
  KEY `idx_pengeluaran_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
