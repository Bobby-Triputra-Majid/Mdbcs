<?php
require __DIR__ . '/lib/app.php';

$q        = trim($_GET['q'] ?? '');
$prodi    = $_GET['prodi'] ?? '';
$angkatan = $_GET['angkatan'] ?? '';
$status   = $_GET['status'] ?? '';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 20;

// Bangun WHERE. Pencarian memakai prefix (LIKE 'abc%') agar index uk_nim / idx_nama terpakai.
$where  = [];
$params = [];
if ($q !== '') {
    if (ctype_digit($q)) {
        $where[]  = 'nim LIKE ?';
    } else {
        $where[]  = 'nama LIKE ?';
    }
    $params[] = $q . '%';
}
if (in_array($prodi, PRODI, true)) {
    $where[]  = 'prodi = ?';
    $params[] = $prodi;
}
if (ctype_digit($angkatan)) {
    $where[]  = 'angkatan = ?';
    $params[] = (int) $angkatan;
}
if (in_array($status, STATUS, true)) {
    $where[]  = 'status = ?';
    $params[] = $status;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$start = microtime(true);

$stmt = db()->prepare("SELECT COUNT(*) FROM mahasiswa $whereSql");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$pages  = max(1, (int) ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT id, nim, nama, jenis_kelamin, prodi, angkatan, ipk, kota, status
                       FROM mahasiswa $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$elapsed = (microtime(true) - $start) * 1000;

$angkatanList = db()->query('SELECT DISTINCT angkatan FROM mahasiswa ORDER BY angkatan DESC')->fetchAll(PDO::FETCH_COLUMN);

function pageUrl(int $p): string
{
    return '?' . http_build_query(array_merge($_GET, ['page' => $p]));
}

$badge = ['Aktif' => 'success', 'Cuti' => 'warning', 'Lulus' => 'primary', 'Non-Aktif' => 'secondary'];

$title = 'Data Mahasiswa';
require __DIR__ . '/partials/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0">Data Mahasiswa</h4>
    <small class="text-muted"><?= number_format($total, 0, ',', '.') ?> data ditemukan · query <?= number_format($elapsed, 2) ?> ms</small>
  </div>
  <a href="form.php" class="btn btn-primary">+ Tambah Mahasiswa</a>
</div>

<form class="card card-body mb-3" method="get">
  <div class="row g-2">
    <div class="col-12 col-md-4">
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari NIM / awal nama…">
    </div>
    <div class="col-12 col-md-3">
      <select name="prodi" class="form-select">
        <option value="">Semua Prodi</option>
        <?php foreach (PRODI as $p): ?>
          <option <?= $p === $prodi ? 'selected' : '' ?>><?= e($p) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="angkatan" class="form-select">
        <option value="">Angkatan</option>
        <?php foreach ($angkatanList as $a): ?>
          <option <?= (string) $a === $angkatan ? 'selected' : '' ?>><?= e($a) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="status" class="form-select">
        <option value="">Status</option>
        <?php foreach (STATUS as $s): ?>
          <option <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-1 d-grid">
      <button class="btn btn-dark">Cari</button>
    </div>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover table-sm mb-0">
      <thead class="table-light">
        <tr>
          <th>NIM</th><th>Nama</th><th>L/P</th><th>Prodi</th><th>Angkatan</th><th>IPK</th><th>Kota</th><th>Status</th><th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="9" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><code><?= e($r['nim']) ?></code></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['jenis_kelamin']) ?></td>
          <td><?= e($r['prodi']) ?></td>
          <td><?= e($r['angkatan']) ?></td>
          <td><?= e($r['ipk']) ?></td>
          <td><?= e($r['kota']) ?></td>
          <td><span class="badge text-bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
          <td class="text-end">
            <a href="form.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
            <form action="delete.php" method="post" class="d-inline" onsubmit="return confirm('Hapus <?= e($r['nama']) ?>?')">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<nav class="d-flex justify-content-between align-items-center mt-3">
  <small class="text-muted">Hal. <?= $page ?> / <?= number_format($pages, 0, ',', '.') ?></small>
  <ul class="pagination pagination-sm mb-0">
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl(1)) ?>">«</a></li>
    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl($page - 1)) ?>">‹</a></li>
    <li class="page-item active"><span class="page-link"><?= $page ?></span></li>
    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl($page + 1)) ?>">›</a></li>
    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl($pages)) ?>">»</a></li>
  </ul>
</nav>
<?php require __DIR__ . '/partials/footer.php'; ?>
