<?php
require __DIR__ . '/lib/app.php';

// Ambil contoh nilai nyata dari data supaya query uji pasti menemukan baris.
$sample = db()->query('SELECT nim, nama, prodi, angkatan FROM mahasiswa ORDER BY id LIMIT 1 OFFSET 50000')->fetch()
    ?: ['nim' => '0000000000', 'nama' => 'A', 'prodi' => PRODI[0], 'angkatan' => 2024];
$namaPrefix = substr($sample['nama'], 0, 4);

// Tiap uji: query dengan index vs. query yang dipaksa TANPA index (IGNORE INDEX).
$tests = [
    [
        'judul'  => 'Cari berdasarkan NIM',
        'index'  => 'uk_nim (UNIQUE)',
        'pakai'  => 'SELECT * FROM mahasiswa WHERE nim = ?',
        'tanpa'  => 'SELECT * FROM mahasiswa IGNORE INDEX (uk_nim) WHERE nim = ?',
        'params' => [$sample['nim']],
    ],
    [
        'judul'  => 'Cari awalan nama',
        'index'  => 'idx_nama',
        'pakai'  => 'SELECT COUNT(*) FROM mahasiswa WHERE nama LIKE ?',
        'tanpa'  => 'SELECT COUNT(*) FROM mahasiswa IGNORE INDEX (idx_nama) WHERE nama LIKE ?',
        'params' => [$namaPrefix . '%'],
    ],
    [
        'judul'  => 'Filter prodi + angkatan',
        'index'  => 'idx_prodi_angkatan (composite)',
        'pakai'  => 'SELECT COUNT(*) FROM mahasiswa WHERE prodi = ? AND angkatan = ?',
        'tanpa'  => 'SELECT COUNT(*) FROM mahasiswa IGNORE INDEX (idx_prodi_angkatan) WHERE prodi = ? AND angkatan = ?',
        'params' => [$sample['prodi'], $sample['angkatan']],
    ],
    [
        'judul'  => 'Top 10 IPK tertinggi',
        'index'  => 'idx_ipk',
        'pakai'  => 'SELECT nim, nama, ipk FROM mahasiswa ORDER BY ipk DESC LIMIT 10',
        'tanpa'  => 'SELECT nim, nama, ipk FROM mahasiswa IGNORE INDEX (idx_ipk) ORDER BY ipk DESC LIMIT 10',
        'params' => [],
    ],
];

function run(string $sql, array $params): array
{
    $best = INF;
    for ($i = 0; $i < 3; $i++) {             // ambil waktu tercepat dari 3 kali percobaan
        $t = microtime(true);
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $stmt->fetchAll();
        $best = min($best, (microtime(true) - $t) * 1000);
    }
    log_query($sql, $params, $best, 0);
    $explain = db()->prepare("EXPLAIN $sql");
    $explain->execute($params);
    $ex = $explain->fetch();
    return ['ms' => $best, 'type' => $ex['type'], 'key' => $ex['key'] ?? '-', 'rows' => $ex['rows']];
}

$total   = (int) db()->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();
$indexes = db()->query('SHOW INDEX FROM mahasiswa')->fetchAll();

$title = 'Uji Indexing';
require __DIR__ . '/partials/header.php';
?>
<div class="mb-3">
  <h3 class="page-title">Uji <span class="grad-text">Indexing</span></h3>
  <div class="text-secondary small mt-1">Tabel <code>mahasiswa</code> berisi <b class="text-white"><?= number_format($total, 0, ',', '.') ?></b> baris.
    Setiap query dijalankan <b class="grad-text">dengan index</b> dan <b class="warm-text">tanpa index</b> (<code>IGNORE INDEX</code>), lalu dibandingkan.</div>
</div>

<div class="row g-3">
<?php foreach ($tests as $t):
    $a = run($t['pakai'], $t['params']);
    $b = run($t['tanpa'], $t['params']);
    $faster = $a['ms'] > 0 ? $b['ms'] / $a['ms'] : 0;
?>
  <div class="col-12 col-xl-6">
    <div class="glass p-3 h-100">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div>
          <h6 class="fw-bold mb-0"><?= e($t['judul']) ?></h6>
          <small class="text-secondary">Index: <code><?= e($t['index']) ?></code><?= $t['params'] ? ' · param: <code>' . e(implode(', ', $t['params'])) . '</code>' : '' ?></small>
        </div>
        <div class="text-end"><div class="stat-value grad-text" style="font-size:1.5rem"><?= number_format($faster, 1) ?>×</div><small class="text-secondary">lebih cepat</small></div>
      </div>
      <?php $mx = max($a['ms'], $b['ms'], 0.01); foreach ([['Dengan index', $a, ''], ['Tanpa index', $b, 'warm']] as [$label, $r, $cls]): ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between small">
            <span><?= $label ?> · <span class="text-secondary">type <code><?= e($r['type']) ?></code>, key <code><?= e($r['key'] ?? '-') ?></code>, rows <code><?= number_format((int) $r['rows'], 0, ',', '.') ?></code></span>
            <b class="<?= $cls ? 'warm-text' : 'grad-text' ?>"><?= number_format($r['ms'], 2) ?> ms</b>
          </div>
          <div class="bar mt-1 <?= $cls ?>"><span style="width: <?= max(1, round($r['ms'] / $mx * 100, 1)) ?>%"></span></div>
        </div>
      <?php endforeach; ?>
      <pre class="sql mt-2"><?= e($t['pakai']) ?></pre>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="glass mt-3 mb-3">
  <div class="p-3 pb-0"><h6 class="fw-bold">Daftar Index · <code>SHOW INDEX FROM mahasiswa</code></h6></div>
  <div class="table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Nama Index</th><th>Kolom</th><th>Urutan</th><th>Unik</th><th>Kardinalitas</th></tr></thead>
      <tbody>
      <?php foreach ($indexes as $i): ?>
        <tr>
          <td><code><?= e($i['Key_name']) ?></code></td>
          <td><?= e($i['Column_name']) ?></td>
          <td><?= e($i['Seq_in_index']) ?></td>
          <td><?= $i['Non_unique'] ? 'Tidak' : '<span class="grad-text fw-bold">Ya</span>' ?></td>
          <td class="mono"><?= number_format((int) $i['Cardinality'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
