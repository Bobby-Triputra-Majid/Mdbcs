<?php
// Export hasil filter ke CSV (semua baris, di-stream supaya hemat memori)
require __DIR__ . '/lib/app.php';

$f   = mahasiswa_filter($_GET);
$sql = 'SELECT nim, nama, jenis_kelamin, tanggal_lahir, prodi, angkatan, ipk, email, no_hp, kota, status FROM ' . tbl() .
       " {$f['where']} ORDER BY {$f['order']}";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="mahasiswa_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
fputcsv($out, ['NIM', 'Nama', 'L/P', 'Tanggal Lahir', 'Prodi', 'Angkatan', 'IPK', 'Email', 'No HP', 'Kota', 'Status']);

$start = microtime(true);
db()->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
$stmt = db()->prepare($sql);
$stmt->execute($f['params']);
$n = 0;
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($out, $row);
    $n++;
}
$stmt->closeCursor();
db()->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);

log_query($sql, $f['params'], (microtime(true) - $start) * 1000, $n);
fclose($out);
