<?php
require __DIR__ . '/lib/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    db()->exec('TRUNCATE TABLE query_log');
    flash('Log query dikosongkan.');
    redirect('monitor.php');
}

$filter  = $_GET['f'] ?? 'semua';
$halaman = $_GET['halaman'] ?? '';

try {
    $where  = [];
    $params = [];
    if ($filter === 'lambat') {
        $where[] = 'durasi_ms >= ' . SLOW_MS;
    } elseif (in_array($filter, ['ON', 'OFF'], true)) {
        $where[]  = 'mode_index = ?';
        $params[] = $filter;
    }
    if ($halaman !== '') {
        $where[]  = 'halaman = ?';
        $params[] = $halaman;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sum = q('SELECT COUNT(*) total, COALESCE(AVG(durasi_ms),0) avg_ms, COALESCE(MAX(durasi_ms),0) max_ms,
                     SUM(durasi_ms >= ' . SLOW_MS . ') lambat FROM query_log')->fetch();
    $byMode = q('SELECT mode_index, COUNT(*) n, AVG(durasi_ms) avg_ms, MAX(durasi_ms) max_ms
                 FROM query_log GROUP BY mode_index')->fetchAll(PDO::FETCH_UNIQUE);
    $byPage = q('SELECT halaman, COUNT(*) n,
                        AVG(CASE WHEN mode_index = \'ON\'  THEN durasi_ms END) avg_on,
                        AVG(CASE WHEN mode_index = \'OFF\' THEN durasi_ms END) avg_off,
                        MAX(durasi_ms) max_ms
                 FROM query_log GROUP BY halaman ORDER BY max_ms DESC')->fetchAll();
    $logs = q("SELECT * FROM query_log $whereSql ORDER BY id DESC LIMIT 100", $params)->fetchAll();
    $ready = true;
} catch (PDOException $e) {
    $ready = false;
}

$ms  = fn($v) => $v === null ? '–' : number_format((float) $v, 2) . ' ms';
$url = fn(array $p) => '?' . http_build_query(array_merge(['f' => $filter, 'halaman' => $halaman], $p));

$title = 'Monitor Log';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
  <div>
    <h3 class="page-title">Monitor <span class="grad-text">Log Query</span></h3>
    <div class="text-secondary small mt-1">Setiap query website dicatat: halaman, SQL, durasi, jumlah baris, mode index, dan IP pengunjung.</div>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <label class="btn btn-glass mb-0"><input type="checkbox" id="auto" class="form-check-input me-1"> Auto refresh 5 dtk</label>
    <form method="post" class="m-0" onsubmit="return confirm('Kosongkan semua log?')">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <button class="btn btn-warm">Kosongkan Log</button>
    </form>
  </div>
</div>

<?php if (!$ready): ?>
  <div class="glass p-4">Tabel <code>query_log</code> belum ada. Jalankan <code>database/migrations/001_query_log.sql</code> (di VM: <code>sudo bash deploy/update.sh</code>).</div>
<?php else: ?>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="glass stat-card"><div class="stat-label">Total Query</div><div class="stat-value grad-text"><?= number_format((int) $sum['total'], 0, ',', '.') ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="glass stat-card"><div class="stat-label">Rata-rata</div><div class="stat-value grad-text"><?= $ms($sum['avg_ms']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="glass stat-card"><div class="stat-label">Paling Lambat</div><div class="stat-value warm-text"><?= $ms($sum['max_ms']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="glass stat-card"><div class="stat-label">Query Lambat (≥ <?= SLOW_MS ?> ms)</div><div class="stat-value warm-text"><?= number_format((int) $sum['lambat'], 0, ',', '.') ?></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-12 col-lg-5">
    <div class="glass p-3 h-100">
      <h6 class="fw-bold mb-3">Perbandingan Mode Index</h6>
      <?php
      $on  = $byMode['ON']['avg_ms'] ?? null;
      $off = $byMode['OFF']['avg_ms'] ?? null;
      $mx  = max((float) $on, (float) $off, 0.01);
      foreach (['ON' => $on, 'OFF' => $off] as $m => $v): ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between small">
            <span>Index <b><?= $m ?></b> · <?= (int) ($byMode[$m]['n'] ?? 0) ?> query</span>
            <span class="mono">rata-rata <?= $ms($v) ?></span>
          </div>
          <div class="bar mt-1 <?= $m === 'OFF' ? 'warm' : '' ?>"><span style="width: <?= round((float) $v / $mx * 100, 1) ?>%"></span></div>
        </div>
      <?php endforeach; ?>
      <?php if ($on && $off): ?>
        <div class="mt-2">Dengan index rata-rata <b class="grad-text fs-5"><?= number_format($off / $on, 1) ?>×</b> lebih cepat.</div>
      <?php else: ?>
        <div class="text-secondary small">Buka beberapa halaman dengan mode <b>INDEX ON</b> lalu <b>INDEX OFF</b> untuk melihat perbandingan.</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-12 col-lg-7">
    <div class="glass h-100">
      <div class="p-3 pb-0"><h6 class="fw-bold">Rata-rata per Halaman</h6></div>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Halaman</th><th>Query</th><th>Index ON</th><th>Index OFF</th><th>Maks</th></tr></thead>
          <tbody>
          <?php foreach ($byPage as $p): ?>
            <tr>
              <td><a href="<?= e($url(['halaman' => $p['halaman']])) ?>" class="link-info"><?= e($p['halaman']) ?></a></td>
              <td><?= (int) $p['n'] ?></td>
              <td class="grad-text fw-bold"><?= $ms($p['avg_on']) ?></td>
              <td class="warm-text fw-bold"><?= $ms($p['avg_off']) ?></td>
              <td class="mono"><?= $ms($p['max_ms']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="glass">
  <div class="p-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
    <h6 class="fw-bold m-0">100 Query Terakhir <?= $halaman ? '· ' . e($halaman) : '' ?></h6>
    <div class="d-flex flex-wrap gap-1">
      <?php foreach (['semua' => 'Semua', 'lambat' => '🐢 Lambat', 'ON' => 'Index ON', 'OFF' => 'Index OFF'] as $k => $l): ?>
        <a href="<?= e($url(['f' => $k])) ?>" class="btn btn-sm <?= $filter === $k ? 'btn-grad' : 'btn-glass' ?>"><?= $l ?></a>
      <?php endforeach; ?>
      <?php if ($halaman): ?><a href="<?= e($url(['halaman' => ''])) ?>" class="btn btn-sm btn-glass">✕ <?= e($halaman) ?></a><?php endif; ?>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-sm table-hover">
      <thead><tr><th>Waktu</th><th>Halaman</th><th>Durasi</th><th>Baris</th><th>Index</th><th>IP</th><th>SQL</th></tr></thead>
      <tbody>
      <?php if (!$logs): ?><tr><td colspan="7" class="text-center text-secondary py-4">Belum ada log.</td></tr><?php endif; ?>
      <?php foreach ($logs as $l): $slow = $l['durasi_ms'] >= SLOW_MS; ?>
        <tr class="<?= $slow ? 'row-slow' : '' ?>">
          <td class="mono small"><?= e(substr($l['waktu'], 11)) ?></td>
          <td><?= e($l['halaman']) ?></td>
          <td class="fw-bold <?= $slow ? 'warm-text' : 'grad-text' ?>"><?= $ms($l['durasi_ms']) ?></td>
          <td class="mono"><?= number_format((int) $l['jumlah_baris'], 0, ',', '.') ?></td>
          <td><span class="chip <?= $l['mode_index'] === 'ON' ? 'chip-Aktif' : 'chip-Cuti' ?>"><?= $l['mode_index'] ?></span></td>
          <td class="mono small text-secondary"><?= e($l['ip']) ?></td>
          <td style="white-space:normal; min-width:320px"><pre class="sql"><?= e($l['sql_text']) ?><?= $l['params'] !== '[]' ? "\n-- " . e($l['params']) : '' ?></pre></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>
  const box = document.getElementById('auto');
  let on = false;
  try { on = localStorage.getItem('autoRefresh') === '1'; } catch (e) {}
  if (box) {
    box.checked = on;
    box.addEventListener('change', () => { try { localStorage.setItem('autoRefresh', box.checked ? '1' : '0'); } catch (e) {} if (box.checked) location.reload(); });
    if (on) setTimeout(() => location.reload(), 5000);
  }
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
