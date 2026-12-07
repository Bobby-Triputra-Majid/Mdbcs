<?php
require __DIR__ . '/lib/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

$stmt = db()->prepare('DELETE FROM mahasiswa WHERE id = ?');
$stmt->execute([(int) ($_POST['id'] ?? 0)]);

flash($stmt->rowCount() ? 'Data berhasil dihapus.' : 'Data tidak ditemukan.', $stmt->rowCount() ? 'success' : 'danger');
// Kembali ke halaman/filter sebelumnya (hanya path di host yang sama)
$ref = parse_url($_SERVER['HTTP_REFERER'] ?? '');
redirect(isset($ref['path']) ? $ref['path'] . (isset($ref['query']) ? '?' . $ref['query'] : '') : 'index.php');
