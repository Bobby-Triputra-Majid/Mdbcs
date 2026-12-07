<?php
require __DIR__ . '/lib/app.php';

// Ambil contoh nilai nyata dari data supaya query uji pasti menemukan baris.
$sample = db()->query('SELECT nim, nama, prodi, angkatan FROM mahasiswa ORDER BY id LIMIT 1 OFFSET 50000')->fetch()
    ?: ['nim' => '0000000000', 'nama' => 'A', 'prodi' => PRODI[0], 'angkatan' => 2024];
$namaPrefix = mb_substr($sample['nama'], 0, 4);

// Tiap uji: query dengan index vs. query yang dipaksa TANPA index (IGNORE INDEX).
$tests = [
    [
        'judul'  => 'Cari berdasarkan NIM (UNIQUE uk_nim)',
        'pakai'  => 'SELECT * FROM mahasiswa WHERE nim = ?',
        'tanpa'  => 'SELECT * FROM mahasiswa IGNORE INDEX (uk_nim) WHERE nim = ?',
        'params' => [$sample['nim']],
    ],
    [
        'judul'  => 'Cari awalan nama (idx_nama)',
        'pakai'  => 'SELECT COUNT(*) FROM mahasiswa WHERE nama LIKE ?',
        'tanpa'  => 'SELECT COUNT(*) FROM mahasiswa IGNORE INDEX (idx_nama) WHERE nama LIKE ?',
        'params' => [$namaPrefix . '%'],
    ],
    [
        'judul'  => 'Filter prodi + angkatan (composite idx_prodi_angkatan)',
        'pakai'  => 'SELECT COUNT(*) FROM mahasiswa WHERE prodi = ? AND angkatan = ?',
        'tanpa'  => 'SELECT COUNT(*) FROM mahasiswa IGNORE INDEX (idx_prodi_angkatan) WHERE prodi = ? AND angkatan = ?',
        'params' => [$sample['prodi'], $sample['angkatan']],
    ],
    [
        'judul'  => 'Top 10 IPK tertinggi (idx_ipk)',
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
    $explain = db()->prepare("EXPLAIN $sql");
    $explain->execute($params);
    $ex = $explain->fetch();
    return ['ms' => $best, 'type' => $ex['type'], 'key' => $ex['key'] ?? '-', 'rows' => $ex['rows']];
}

$total   = (int) db()->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();
$indexes = db()->query('SHOW INDEX FROM mahasiswa')->fetchAll();

$title = 'Indexing';
require __DIR__ . '/partials/header.php';
?>
<h4>Uji Indexing</h4>
<p class="text-muted">Tabel <code>mahasiswa</code> berisi <b><?= number_format($total, 0, ',', '.') ?></b> baris.
  Setiap query dijalankan <b>dengan index</b> dan <b>tanpa index</b> (<code>IGNORE INDEX</code>), lalu dibandingkan.</p>

<?php foreach ($tests as $t):
    $a = run($t['pakai'], $t['params']);
    $b = run($t['tanpa'], $t['params']);
    $faster = $a['ms'] > 0 ? $b['ms'] / $a['ms'] : 0;
?>
<div class="card mb-3">
  <div class="card-header fw-semibold"><?= e($t['judul']) ?></div>
  <div class="card-body">
    <?php if ($t['params']): ?><small class="text-muted">Parameter: <code><?= e(implode(', ', $t['params'])) ?></code></small><?php endif; ?>
    <div class="row g-2 mt-1">
      <?php foreach ([['Dengan index', $a, 'success', $t['pakai']], ['Tanpa index', $b, 'danger', $t['tanpa']]] as [$label, $r, $color, $sql]): ?>
      <div class="col-12 col-md-6">
        <div class="border border-<?= $color ?> rounded p-2 h-100">
          <div class="text-<?= $color ?> fw-semibold"><?= $label ?></div>
          <div class="stat"><?= number_format($r['ms'], 2) ?> ms</div>
          <small>type: <code><?= e($r['type']) ?></code> · key: <code><?= e($r['key'] ?? '-') ?></code> · rows diperiksa: <code><?= number_format((int) $r['rows'], 0, ',', '.') ?></code></small>
          <pre class="small bg-light p-2 mt-2 mb-0" style="white-space:pre-wrap"><?= e($sql) ?></pre>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="mt-2">➡️ Dengan index <b><?= number_format($faster, 1) ?>× lebih cepat</b>.</div>
  </div>
</div>
<?php endforeach; ?>

<h5 class="mt-4">Daftar Index (<code>SHOW INDEX FROM mahasiswa</code>)</h5>
<div class="card"><div class="table-responsive">
  <table class="table table-sm mb-0">
    <thead class="table-light"><tr><th>Nama Index</th><th>Kolom</th><th>Urutan</th><th>Unik</th><th>Kardinalitas</th></tr></thead>
    <tbody>
    <?php foreach ($indexes as $i): ?>
      <tr>
        <td><code><?= e($i['Key_name']) ?></code></td>
        <td><?= e($i['Column_name']) ?></td>
        <td><?= e($i['Seq_in_index']) ?></td>
        <td><?= $i['Non_unique'] ? 'Tidak' : 'Ya' ?></td>
        <td><?= number_format((int) $i['Cardinality'], 0, ',', '.') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
