<?php
// API JSON untuk halaman Monitor Log (dipanggil lewat fetch() dari monitor.php).
//   GET  ?action=data      ringkasan, perbandingan ON/OFF, timeline & daftar log (bisa difilter)
//   GET  ?action=explain   EXPLAIN query dari log + versi pembandingnya (dengan / tanpa index)
//   POST action=benchmark  jalankan uji banding: tiap query dijalankan dengan & tanpa index
//   POST action=clear      kosongkan tabel query_log
require __DIR__ . '/lib/app.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function rows(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'data';

try {
    // ------------------------------------------------------------------ POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            out(['ok' => false, 'error' => 'Token CSRF tidak valid. Muat ulang halaman.'], 419);
        }

        if ($action === 'clear') {
            db()->exec('TRUNCATE TABLE query_log');
            out(['ok' => true]);
        }

        if ($action === 'benchmark') {
            $rounds = max(1, min(5, (int) ($_POST['rounds'] ?? 1)));
            $s = db()->query('SELECT nim, email, nama, prodi, angkatan FROM mahasiswa ORDER BY id LIMIT 1 OFFSET 50000')->fetch()
                ?: ['nim' => '0', 'email' => 'x', 'nama' => 'A', 'prodi' => PRODI[0], 'angkatan' => 2024];
            $tests = [
                ['Cari NIM',              'uk_nim',             'SELECT * FROM %s WHERE nim = ?',                              [$s['nim']]],
                ['Cari email',            'uk_email',           'SELECT * FROM %s WHERE email = ?',                            [$s['email']]],
                ['Awalan nama',           'idx_nama',           'SELECT COUNT(*) FROM %s WHERE nama LIKE ?',                   [substr($s['nama'], 0, 4) . '%']],
                ['Prodi + angkatan',      'idx_prodi_angkatan', 'SELECT COUNT(*) FROM %s WHERE prodi = ? AND angkatan = ?',    [$s['prodi'], $s['angkatan']]],
                ['Filter status',         'idx_status',         'SELECT COUNT(*) FROM %s WHERE status = ?',                    ['Cuti']],
                ['Top 10 IPK',            'idx_ipk',            'SELECT nim, nama, ipk FROM %s ORDER BY ipk DESC LIMIT 10',    []],
            ];
            $results = [];
            foreach ($tests as [$judul, $idx, $tpl, $params]) {
                $r = ['judul' => $judul, 'index' => $idx, 'on' => [], 'off' => []];
                for ($i = 0; $i < $rounds; $i++) {
                    foreach (['ON' => 'mahasiswa', 'OFF' => "mahasiswa IGNORE INDEX ($idx)"] as $mode => $from) {
                        $sql = sprintf($tpl, $from);
                        $t = microtime(true);
                        $st = db()->prepare($sql);
                        $st->execute($params);
                        $n = count($st->fetchAll());
                        $ms = (microtime(true) - $t) * 1000;
                        log_query($sql, $params, $ms, $n, 'benchmark', $mode);
                        $r[strtolower($mode)][] = round($ms, 2);
                    }
                }
                $r['on_ms']  = round(array_sum($r['on']) / $rounds, 2);
                $r['off_ms'] = round(array_sum($r['off']) / $rounds, 2);
                $results[] = $r;
            }
            out(['ok' => true, 'rounds' => $rounds, 'results' => $results]);
        }
        out(['ok' => false, 'error' => 'Aksi tidak dikenal'], 400);
    }

    // ------------------------------------------------------------------ GET explain
    if ($action === 'explain') {
        $log = rows('SELECT * FROM query_log WHERE id = ?', [(int) ($_GET['id'] ?? 0)])[0] ?? null;
        if (!$log) out(['ok' => false, 'error' => 'Log tidak ditemukan'], 404);

        $sql = $log['sql_text'];
        if (!preg_match('/^\s*SELECT\b/i', $sql) || str_contains($sql, ';')) {
            out(['ok' => true, 'log' => $log, 'plans' => [], 'note' => 'EXPLAIN hanya untuk query SELECT.']);
        }
        $params = json_decode($log['params'] ?: '[]', true);
        $params = is_array($params) ? array_values($params) : [];

        // Buat versi pembanding: kalau query memakai IGNORE INDEX, buang; kalau tidak, tambahkan.
        $ignore = '/\s+IGNORE INDEX\s*\([^)]*\)/i';
        if (preg_match($ignore, $sql)) {
            $variants = ['Dengan index' => preg_replace($ignore, '', $sql), 'Tanpa index (seperti di log)' => $sql];
        } else {
            $variants = ['Dengan index (seperti di log)' => $sql,
                         'Tanpa index' => preg_replace('/\bFROM\s+mahasiswa\b/i', 'FROM mahasiswa IGNORE INDEX (' . SECONDARY_INDEXES . ')', $sql, 1)];
            if ($variants['Tanpa index'] === $sql) unset($variants['Tanpa index']);
        }

        $plans = [];
        foreach ($variants as $label => $v) {
            try {
                $ex = rows("EXPLAIN $v", $params);
                $plans[] = ['label' => $label, 'sql' => $v, 'rows' => $ex];
            } catch (PDOException $e) {
                $plans[] = ['label' => $label, 'sql' => $v, 'error' => $e->getMessage()];
            }
        }
        out(['ok' => true, 'log' => $log, 'plans' => $plans]);
    }

    // ------------------------------------------------------------------ GET data
    $f     = $_GET['f'] ?? 'semua';
    $page  = $_GET['halaman'] ?? '';
    $qtext = trim($_GET['q'] ?? '');
    $limit = max(10, min(500, (int) ($_GET['limit'] ?? 100)));

    $where = [];
    $p     = [];
    if ($f === 'lambat') {
        $where[] = 'durasi_ms >= ' . SLOW_MS;
    } elseif (in_array($f, ['ON', 'OFF'], true)) {
        $where[] = 'mode_index = ?';
        $p[]     = $f;
    }
    if ($page !== '') {
        $where[] = 'halaman = ?';
        $p[]     = $page;
    }
    if ($qtext !== '') {
        $where[] = '(sql_text LIKE ? OR params LIKE ? OR ip LIKE ?)';
        array_push($p, "%$qtext%", "%$qtext%", "%$qtext%");
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sum = rows('SELECT COUNT(*) total, COALESCE(AVG(durasi_ms),0) avg_ms, COALESCE(MAX(durasi_ms),0) max_ms,
                        COALESCE(SUM(durasi_ms >= ' . SLOW_MS . '),0) lambat, COALESCE(MAX(id),0) max_id FROM query_log')[0];

    $byMode = ['ON' => null, 'OFF' => null];
    foreach (rows('SELECT mode_index, COUNT(*) n, AVG(durasi_ms) avg_ms, MAX(durasi_ms) max_ms, MIN(durasi_ms) min_ms,
                          SUM(durasi_ms >= ' . SLOW_MS . ') lambat
                   FROM query_log GROUP BY mode_index') as $r) {
        $byMode[$r['mode_index']] = $r;
    }

    $byPage = rows("SELECT halaman, COUNT(*) n,
                           SUM(mode_index = 'ON') n_on, SUM(mode_index = 'OFF') n_off,
                           AVG(CASE WHEN mode_index = 'ON'  THEN durasi_ms END) avg_on,
                           AVG(CASE WHEN mode_index = 'OFF' THEN durasi_ms END) avg_off,
                           MAX(durasi_ms) max_ms
                    FROM query_log GROUP BY halaman ORDER BY halaman");

    // Sebaran durasi per mode (histogram sederhana)
    $dist = rows('SELECT mode_index,
                    SUM(durasi_ms < 1) b0, SUM(durasi_ms >= 1 AND durasi_ms < 5) b1, SUM(durasi_ms >= 5 AND durasi_ms < 20) b2,
                    SUM(durasi_ms >= 20 AND durasi_ms < 50) b3, SUM(durasi_ms >= 50 AND durasi_ms < 100) b4,
                    SUM(durasi_ms >= 100 AND durasi_ms < 500) b5, SUM(durasi_ms >= 500) b6
                  FROM query_log GROUP BY mode_index');

    $timeline = array_reverse(rows('SELECT id, waktu, halaman, durasi_ms, mode_index FROM query_log ORDER BY id DESC LIMIT 150'));
    $logs     = rows("SELECT * FROM query_log $whereSql ORDER BY id DESC LIMIT $limit", $p);
    $matched  = (int) rows("SELECT COUNT(*) c FROM query_log $whereSql", $p)[0]['c'];

    out([
        'ok'       => true,
        'ready'    => true,
        'slow_ms'  => SLOW_MS,
        'mode'     => index_on() ? 'ON' : 'OFF',
        'now'      => db()->query("SELECT DATE_FORMAT(NOW(), '%H:%i:%s')")->fetchColumn(),
        'summary'  => $sum,
        'by_mode'  => $byMode,
        'by_page'  => $byPage,
        'dist'     => $dist,
        'timeline' => $timeline,
        'logs'     => $logs,
        'matched'  => $matched,
    ]);
} catch (PDOException $e) {
    out(['ok' => false, 'ready' => false, 'error' => 'Tabel query_log belum ada atau database tidak bisa diakses.', 'detail' => $e->getMessage()]);
}
