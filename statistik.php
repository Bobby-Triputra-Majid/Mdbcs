<?php
require __DIR__ . '/lib/app.php';

$start = microtime(true);
$t = tbl();

$total    = (int) q("SELECT COUNT(*) FROM $t")->fetchColumn();
$avgIpk   = (float) q("SELECT AVG(ipk) FROM $t")->fetchColumn();
$byStatus = q("SELECT status, COUNT(*) n FROM $t GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$byProdi  = q("SELECT prodi, COUNT(*) n FROM $t GROUP BY prodi ORDER BY n DESC, prodi")->fetchAll(PDO::FETCH_KEY_PAIR);
$byAngk   = q("SELECT angkatan, COUNT(*) n FROM $t GROUP BY angkatan ORDER BY angkatan")->fetchAll(PDO::FETCH_KEY_PAIR);
$cumlaude = (int) q("SELECT COUNT(*) FROM $t WHERE ipk >= 3.51")->fetchColumn();
$top      = q("SELECT nim, nama, prodi, ipk FROM $t ORDER BY ipk DESC, id DESC LIMIT 10")->fetchAll();

$elapsed = (microtime(true) - $start) * 1000;
$fmt = fn($n) => number_format($n, 0, ',', '.');

$title = 'Statistik';
require __DIR__ . '/partials/header.php';
?>
<div class="mb-3">
  <h3 class="page-title">Statistik <span class="grad-text">Akademik</span></h3>
  <div class="text-secondary small mt-1">7 query agregasi atas <?= $fmt($total) ?> baris ·
    <b class="<?= $elapsed >= SLOW_MS ? 'warm-text' : 'grad-text' ?>"><?= number_format($elapsed, 2) ?> ms</b></div>
</div>

<div class="row g-3 mb-3">
  <?php foreach ([
      ['Total Mahasiswa', $fmt($total), 'grad-text'],
      ['Mahasiswa Aktif', $fmt($byStatus['Aktif'] ?? 0), 'grad-text'],
      ['Rata-rata IPK', number_format($avgIpk, 2), 'grad-text'],
      ['IPK ≥ 3,51 (Cumlaude)', $fmt($cumlaude), 'warm-text'],
  ] as [$label, $val, $cls]): ?>
  <div class="col-6 col-lg-3">
    <div class="glass stat-card">
      <div class="stat-label"><?= $label ?></div>
      <div class="stat-value <?= $cls ?>"><?= $val ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-12 col-lg-7">
    <div class="glass p-3 h-100">
      <h6 class="fw-bold mb-3">Mahasiswa per Program Studi</h6>
      <?php $max = max($byProdi ?: [1]); foreach ($byProdi as $p => $n): ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between small"><span><?= e($p) ?></span><span class="mono"><?= $fmt($n) ?></span></div>
          <div class="bar"><span style="width: <?= round($n / $max * 100, 1) ?>%"></span></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-12 col-lg-5">
    <div class="glass p-3 mb-3">
      <h6 class="fw-bold mb-3">Status Mahasiswa</h6>
      <?php foreach (STATUS as $s): $n = $byStatus[$s] ?? 0; ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between small"><span class="chip chip-<?= $s ?>"><?= $s ?></span><span class="mono"><?= $fmt($n) ?> · <?= $total ? round($n / $total * 100, 1) : 0 ?>%</span></div>
          <div class="bar mt-1 <?= in_array($s, ['Cuti', 'Non-Aktif']) ? 'warm' : '' ?>"><span style="width: <?= $total ? round($n / $total * 100, 1) : 0 ?>%"></span></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="glass p-3">
      <h6 class="fw-bold mb-3">Per Angkatan</h6>
      <div class="d-flex align-items-end gap-2" style="height:120px">
        <?php $maxA = max($byAngk ?: [1]); foreach ($byAngk as $a => $n): ?>
          <div class="flex-fill text-center">
            <div class="mono small mb-1"><?= $fmt($n) ?></div>
            <div class="bar" style="height: <?= max(6, round($n / $maxA * 80)) ?>px; width:100%"><span style="height:100%; width:100%"></span></div>
            <div class="small text-secondary mt-1"><?= $a ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="glass">
  <div class="p-3 pb-0"><h6 class="fw-bold">🏆 Top 10 IPK Tertinggi</h6></div>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead><tr><th>#</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>IPK</th></tr></thead>
      <tbody>
      <?php foreach ($top as $i => $r): ?>
        <tr><td><?= $i + 1 ?></td><td><code><?= e($r['nim']) ?></code></td><td class="fw-semibold"><?= e($r['nama']) ?></td>
            <td class="text-secondary"><?= e($r['prodi']) ?></td><td class="fw-bold grad-text"><?= e($r['ipk']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
