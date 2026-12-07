-- =========================================================
-- Database  : db_mahasiswa
-- Tabel     : mahasiswa (100.000 baris diisi oleh seed.php)
-- DBMS      : MySQL 8 / MariaDB 10.4+
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_mahasiswa
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE db_mahasiswa;

DROP TABLE IF EXISTS mahasiswa;

CREATE TABLE mahasiswa (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nim            CHAR(10)     NOT NULL,
  nama           VARCHAR(100) NOT NULL,
  jenis_kelamin  ENUM('L','P') NOT NULL,
  tanggal_lahir  DATE         NOT NULL,
  prodi          VARCHAR(60)  NOT NULL,
  angkatan       SMALLINT UNSIGNED NOT NULL,
  ipk            DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  email          VARCHAR(120) NOT NULL,
  no_hp          VARCHAR(15)  NOT NULL,
  kota           VARCHAR(50)  NOT NULL,
  status         ENUM('Aktif','Cuti','Lulus','Non-Aktif') NOT NULL DEFAULT 'Aktif',
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  -- ===== INDEXING =====
  PRIMARY KEY (id),                                 -- clustered index
  UNIQUE KEY uk_nim (nim),                          -- cari / validasi NIM
  UNIQUE KEY uk_email (email),                      -- validasi email unik
  KEY idx_nama (nama),                              -- pencarian nama (LIKE 'abc%')
  KEY idx_prodi_angkatan (prodi, angkatan),         -- composite: filter prodi + angkatan
  KEY idx_status (status),                          -- filter status
  KEY idx_ipk (ipk)                                 -- urut / range IPK
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
