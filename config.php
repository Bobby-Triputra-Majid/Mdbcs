<?php
// Konfigurasi koneksi database.
// Bisa ditimpa lewat file config.local.php (tidak ikut ke GitHub).
$config = [
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'db_mahasiswa',
    'user' => 'mhs_app',
    'pass' => 'Mhs@12345',
];

if (file_exists(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}

return $config;
