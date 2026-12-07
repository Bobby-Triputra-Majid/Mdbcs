<?php
// Tombol Index ON/OFF di navbar
require __DIR__ . '/lib/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['index_mode'] = index_on() ? 'OFF' : 'ON';
    flash(index_on()
        ? 'Mode INDEX ON: query memakai index (cepat).'
        : 'Mode INDEX OFF: semua index sekunder diabaikan (IGNORE INDEX) — web sengaja dibuat lambat. Lihat bedanya di Monitor Log.',
        index_on() ? 'success' : 'warning');
}
redirect_back();
