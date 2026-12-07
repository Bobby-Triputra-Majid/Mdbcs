<?php
// Mengisi tabel mahasiswa dengan data dummy.
// Jalankan dari terminal:  php database/seed.php [jumlah]   (default 100000)
if (PHP_SAPI !== 'cli') {
    exit('Jalankan lewat terminal: php database/seed.php');
}

require __DIR__ . '/../lib/app.php';

$total = (int) ($argv[1] ?? 100000);
$batch = 1000;
mt_srand(2405181083); // seed tetap -> data yang dihasilkan selalu sama

$kodeProdi = [
    'Teknologi Rekayasa Perangkat Lunak' => '0518',
    'Manajemen Informatika'              => '0517',
    'Teknik Komputer'                    => '0516',
    'Teknik Elektro'                     => '0412',
    'Teknik Telekomunikasi'              => '0414',
    'Teknik Sipil'                       => '0211',
    'Teknik Mesin'                       => '0110',
    'Akuntansi'                          => '0301',
    'Administrasi Bisnis'                => '0602',
    'Manajemen Bisnis'                   => '0603',
];
$angkatanList = [2020, 2021, 2022, 2023, 2024, 2025];

$depanL = ['Andi', 'Budi', 'Rizky', 'Fajar', 'Dimas', 'Agus', 'Bayu', 'Hendra', 'Ilham', 'Joko', 'Kevin', 'Yoga',
           'Muhammad', 'Rahmat', 'Fauzan', 'Arif', 'Bobby', 'Daniel', 'Eko', 'Gilang', 'Hafiz', 'Irfan', 'Reza', 'Taufik',
           'Wahyu', 'Yusuf', 'Zulkifli', 'Aditya', 'Bagas', 'Chandra', 'Dedi', 'Farhan', 'Rudi', 'Samuel', 'Teguh', 'Rafi'];
$depanP = ['Siti', 'Putri', 'Dewi', 'Ayu', 'Rina', 'Sari', 'Indah', 'Nurul', 'Fitri', 'Lestari', 'Maya', 'Nadia',
           'Anisa', 'Bella', 'Citra', 'Dinda', 'Elisa', 'Fani', 'Gita', 'Hana', 'Intan', 'Julia', 'Kartika', 'Lina',
           'Mutiara', 'Novi', 'Olivia', 'Rahma', 'Suci', 'Tasya', 'Utami', 'Vina', 'Wulan', 'Yuni', 'Zahra', 'Aulia'];
$tengah = ['', '', '', 'Putra', 'Dwi', 'Tri', 'Nur', 'Eka', 'Sri', 'Ade', 'Indra', 'Maulana'];
$marga  = ['Siregar', 'Nasution', 'Lubis', 'Harahap', 'Simanjuntak', 'Sitompul', 'Tarigan', 'Ginting', 'Sembiring',
           'Pane', 'Hasibuan', 'Damanik', 'Saragih', 'Purba', 'Manurung', 'Panjaitan', 'Pratama', 'Saputra',
           'Wijaya', 'Kurniawan', 'Hidayat', 'Santoso', 'Setiawan', 'Gunawan', 'Ramadhan', 'Lestari', 'Wulandari',
           'Permata', 'Majid', 'Syahputra', 'Batubara', 'Rangkuti', 'Pohan', 'Matondang', 'Sinaga', 'Hutapea'];
$kota   = ['Medan', 'Binjai', 'Deli Serdang', 'Tebing Tinggi', 'Pematangsiantar', 'Kisaran', 'Rantauprapat',
           'Padangsidimpuan', 'Sibolga', 'Tanjungbalai', 'Kabanjahe', 'Stabat', 'Lubuk Pakam', 'Banda Aceh',
           'Pekanbaru', 'Padang', 'Batam', 'Jakarta', 'Bandung', 'Palembang'];

$pick = fn(array $a) => $a[mt_rand(0, count($a) - 1)];

$pdo = db();
echo "Mengosongkan tabel mahasiswa...\n";
$pdo->exec('TRUNCATE TABLE mahasiswa');

$cols = '(nim, nama, jenis_kelamin, tanggal_lahir, prodi, angkatan, ipk, email, no_hp, kota, status)';
$prodiNames = array_keys($kodeProdi);
$groups = count($prodiNames) * count($angkatanList);   // 60 kombinasi prodi x angkatan
$start = microtime(true);

for ($done = 0; $done < $total; $done += $batch) {
    $n = min($batch, $total - $done);
    $values = [];
    $params = [];

    for ($j = 0; $j < $n; $j++) {
        $i        = $done + $j;
        $g        = $i % $groups;
        $prodi    = $prodiNames[$g % count($prodiNames)];
        $angkatan = $angkatanList[intdiv($g, count($prodiNames))];
        $urut     = intdiv($i, $groups) + 1;
        $nim      = substr((string) $angkatan, 2) . $kodeProdi[$prodi] . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);

        $jk    = mt_rand(0, 1) ? 'L' : 'P';
        $depan = $pick($jk === 'L' ? $depanL : $depanP);
        $nama  = trim(preg_replace('/\s+/', ' ', $depan . ' ' . $pick($tengah) . ' ' . $pick($marga)));

        $lahir = sprintf('%d-%02d-%02d', $angkatan - mt_rand(17, 20), mt_rand(1, 12), mt_rand(1, 28));

        $r = mt_rand(1, 100);
        if ($angkatan <= 2021) {
            $status = $r <= 80 ? 'Lulus' : ($r <= 90 ? 'Non-Aktif' : 'Aktif');
        } else {
            $status = $r <= 88 ? 'Aktif' : ($r <= 95 ? 'Cuti' : 'Non-Aktif');
        }
        $ipk = number_format(min(4, max(1.5, 3.1 + (mt_rand(-140, 90) / 100))), 2, '.', '');

        $email = strtolower($depan) . '.' . $nim . '@mhs.kampus.ac.id';
        $hp    = '08' . mt_rand(11, 99) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);

        $values[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        array_push($params, $nim, $nama, $jk, $lahir, $prodi, $angkatan, $ipk, $email, $hp, $pick($kota), $status);
    }

    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO mahasiswa $cols VALUES " . implode(',', $values))->execute($params);
    $pdo->commit();

    printf("\r  %s / %s baris", number_format($done + $n), number_format($total));
}

$pdo->exec('ANALYZE TABLE mahasiswa'); // perbarui statistik index
printf("\nSelesai: %s baris dalam %.1f detik.\n", number_format($total), microtime(true) - $start);
