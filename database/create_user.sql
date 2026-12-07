-- User khusus aplikasi (jalankan sebagai root setelah schema.sql)
CREATE USER IF NOT EXISTS 'mhs_app'@'localhost' IDENTIFIED BY 'Mhs@12345';
GRANT SELECT, INSERT, UPDATE, DELETE, DROP ON db_mahasiswa.* TO 'mhs_app'@'localhost';
FLUSH PRIVILEGES;
