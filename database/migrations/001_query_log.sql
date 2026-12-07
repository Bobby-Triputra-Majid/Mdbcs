-- Tabel log query untuk halaman Monitor Log (aman dijalankan berulang)
USE db_mahasiswa;

CREATE TABLE IF NOT EXISTS query_log (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  waktu         DATETIME(3)  NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  halaman       VARCHAR(60)  NOT NULL,
  sql_text      TEXT         NOT NULL,
  params        VARCHAR(255) NOT NULL DEFAULT '',
  durasi_ms     DECIMAL(10,2) NOT NULL,
  jumlah_baris  INT          NOT NULL DEFAULT 0,
  mode_index    ENUM('ON','OFF') NOT NULL DEFAULT 'ON',
  ip            VARCHAR(45)  NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_waktu (waktu),
  KEY idx_durasi (durasi_ms)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
