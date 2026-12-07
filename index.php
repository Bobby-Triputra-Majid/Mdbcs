<?php
require __DIR__ . '/lib/app.php';

$f       = mahasiswa_filter($_GET);
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$start   = microtime(true);

$total  = (int) q('SELECT COUNT(*) FROM ' . tbl() . " {$f['where']}", $f['params'])->fetchColumn();
$pages  = max(1, (int) ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$rows = q('SELECT id, nim, nama, jenis_kelamin, prodi, angkatan, ipk, kota, status FROM ' . tbl() .
          " {$f['where']} ORDER BY {$f['order']} LIMIT $perPage OFFSET $offset", $f['params'])->fetchAll();

$elapsed = (microtime(true) - $start) * 1000;
$angkatanList = range(2025, 2020);

function pageUrl(int $p): string
{
    return '?' . http_build_query(array_merge($_GET, ['page' => $p]));
}

$title = 'Data Mahasiswa';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
  <div>
    <h3 class="page-title">Data <span class="grad-text">Mahasiswa</span></h3>
    <div class="text-secondary small mt-1">
      <b class="text-white"><?= number_format($total, 0, ',', '.') ?></b> data ditemukan · waktu query
      <b class="<?= $elapsed >= SLOW_MS ? 'warm-text' : 'grad-text' ?>"><?= number_format($elapsed, 2) ?> ms</b>
    </div>
  </div>
  <div class="d-flex gap-2">
    <a href="export.php?<?= e(http_build_query($_GET)) ?>" class="btn btn-glass">⤓ Export CSV</a>
    <a href="form.php" class="btn btn-grad">+ Tambah Mahasiswa</a>
  </div>
</div>

<form class="glass p-3 mb-3" method="get">
  <div class="row g-2">
    <div class="col-12 col-lg-3">
      <input type="text" name="q" value="<?= e($f['q']) ?>" class="form-control" placeholder="🔍 Cari NIM atau nama…">
    </div>
    <div class="col-6 col-lg-2">
      <select name="cara" class="form-select" title="Cara pencarian">
        <option value="awalan" <?= $f['cara'] === 'awalan' ? 'selected' : '' ?>>Awalan (pakai index)</option>
        <option value="mengandung" <?= $f['cara'] === 'mengandung' ? 'selected' : '' ?>>Mengandung (lambat)</option>
      </select>
    </div>
    <div class="col-6 col-lg-2">
      <select name="prodi" class="form-select">
        <option value="">Semua Prodi</option>
        <?php foreach (PRODI as $p): ?>
          <option <?= $p === ($_GET['prodi'] ?? '') ? 'selected' : '' ?>><?= e($p) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-4 col-lg-1">
      <select name="angkatan" class="form-select">
        <option value="">Angkatan</option>
        <?php foreach ($angkatanList as $a): ?>
          <option <?= (string) $a === ($_GET['angkatan'] ?? '') ? 'selected' : '' ?>><?= $a ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-4 col-lg-1">
      <select name="status" class="form-select">
        <option value="">Status</option>
        <?php foreach (STATUS as $s): ?>
          <option <?= $s === ($_GET['status'] ?? '') ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-4 col-lg-2">
      <select name="sort" class="form-select">
        <?php foreach (['baru' => 'Terbaru', 'nama' => 'Nama A–Z', 'ipk' => 'IPK tertinggi'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= $f['sort'] === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-lg-1 d-grid">
      <button class="btn btn-grad">Cari</button>
    </div>
  </div>
</form>

<div class="glass">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr><th>NIM</th><th>Nama</th><th>L/P</th><th>Prodi</th><th>Angkatan</th><th>IPK</th><th>Kota</th><th>Status</th><th class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="9" class="text-center text-secondary py-5">Data tidak ditemukan.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><code><?= e($r['nim']) ?></code></td>
          <td class="fw-semibold"><?= e($r['nama']) ?></td>
          <td><?= e($r['jenis_kelamin']) ?></td>
          <td class="text-secondary"><?= e($r['prodi']) ?></td>
          <td><?= e($r['angkatan']) ?></td>
          <td class="fw-bold <?= $r['ipk'] >= 3.5 ? 'grad-text' : '' ?>"><?= e($r['ipk']) ?></td>
          <td class="text-secondary"><?= e($r['kota']) ?></td>
          <td><span class="chip chip-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
          <td class="text-end">
            <a href="form.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-glass">Edit</a>
            <form action="delete.php" method="post" class="d-inline" onsubmit="return confirm('Hapus <?= e($r['nama']) ?>?')">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-glass text-danger-emphasis">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<nav class="d-flex justify-content-between align-items-center mt-3 mb-3">
  <small class="text-secondary">Hal. <?= $page ?> / <?= number_format($pages, 0, ',', '.') ?></small>
  <ul class="pagination pagination-sm mb-0">
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl(1)) ?>">«</a></li>
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl($page - 1)) ?>">‹</a></li>
    <li class="page-item active"><span class="page-link"><?= $page ?></span></li>
    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl($page + 1)) ?>">›</a></li>
    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl($pages)) ?>">»</a></li>
  </ul>
</nav>
<?php require __DIR__ . '/partials/footer.php'; ?>
