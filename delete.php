<?php
require __DIR__ . '/lib/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

$deleted = q('DELETE FROM mahasiswa WHERE id = ?', [(int) ($_POST['id'] ?? 0)])->rowCount();

flash($deleted ? 'Data berhasil dihapus.' : 'Data tidak ditemukan.', $deleted ? 'success' : 'danger');
redirect_back();
