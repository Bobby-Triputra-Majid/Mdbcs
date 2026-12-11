<?php
session_start();

const PRODI = [
    'Teknologi Rekayasa Perangkat Lunak',
    'Manajemen Informatika',
    'Teknik Komputer',
    'Teknik Elektro',
    'Teknik Telekomunikasi',
    'Teknik Sipil',
    'Teknik Mesin',
    'Akuntansi',
    'Administrasi Bisnis',
    'Manajemen Bisnis',
];
const STATUS = ['Aktif', 'Cuti', 'Lulus', 'Non-Aktif'];

// Semua index sekunder tabel mahasiswa (PRIMARY tidak ikut dimatikan)
const SECONDARY_INDEXES = 'uk_nim, uk_email, idx_nama, idx_prodi_angkatan, idx_status, idx_ipk';
const SLOW_MS = 100; // query >= 100 ms dianggap lambat di Monitor Log

$QUERY_STATS = ['count' => 0, 'ms' => 0.0];

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ---------- Mode index ON / OFF ----------

function index_on(): bool
{
    return ($_SESSION['index_mode'] ?? 'ON') === 'ON';
}

// Nama tabel untuk FROM: saat mode OFF, semua index sekunder diabaikan -> full table scan
function tbl(): string
{
    return index_on() ? 'mahasiswa' : 'mahasiswa IGNORE INDEX (' . SECONDARY_INDEXES . ')';
}

// ---------- Query + logging ----------

// Jalankan query, ukur durasinya, lalu catat ke tabel query_log
function q(string $sql, array $params = []): PDOStatement
{
    $start = microtime(true);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $ms = (microtime(true) - $start) * 1000;

    log_query($sql, $params, $ms, $stmt->rowCount());
    return $stmt;
}

// $asPage / $asMode dipakai uji banding di Monitor Log agar hasilnya tercatat
// dengan nama halaman 'benchmark' dan mode ON/OFF sesuai cara query dijalankan.
function log_query(string $sql, array $params, float $ms, int $rows, ?string $asPage = null, ?string $asMode = null): void
{
    global $QUERY_STATS;
    $QUERY_STATS['count']++;
    $QUERY_STATS['ms'] += $ms;

    $page = $asPage ?? basename($_SERVER['SCRIPT_NAME'] ?? 'cli');
    if (PHP_SAPI === 'cli' || in_array($page, ['monitor.php', 'monitor_api.php'], true)) {
        return; // query milik halaman monitor sendiri tidak dicatat
    }
    try {
        db()->prepare('INSERT INTO query_log (halaman, sql_text, params, durasi_ms, jumlah_baris, mode_index, ip)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $page,
                trim(preg_replace('/\s+/', ' ', $sql)),
                substr(json_encode($params, JSON_UNESCAPED_UNICODE), 0, 255),
                round($ms, 2),
                $rows,
                $asMode ?? (index_on() ? 'ON' : 'OFF'),
                client_ip(),
            ]);
        if (mt_rand(1, 200) === 1) { // sesekali buang log lama, simpan 5.000 terakhir
            $max = (int) db()->query('SELECT MAX(id) FROM query_log')->fetchColumn();
            db()->exec('DELETE FROM query_log WHERE id < ' . ($max - 5000));
        }
    } catch (PDOException $e) {
        // tabel query_log belum ada -> aplikasi tetap jalan tanpa log
    }
}

function client_ip(): string
{
    // Lewat ngrok, IP asli pengunjung ada di header X-Forwarded-For
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '-';
    return substr(trim(explode(',', $ip)[0]), 0, 45);
}

// ---------- Helper umum ----------

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Token CSRF tidak valid. Muat ulang halaman.');
    }
}

function flash(?string $msg = null, string $type = 'success'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

// Kembali ke halaman sebelumnya (hanya path di host yang sama)
function redirect_back(string $fallback = 'index.php'): void
{
    $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '');
    redirect(isset($ref['path']) ? $ref['path'] . (isset($ref['query']) ? '?' . $ref['query'] : '') : $fallback);
}

// ---------- Filter daftar mahasiswa (dipakai index.php & export.php) ----------

function mahasiswa_filter(array $in): array
{
    $where  = [];
    $params = [];
    $q      = trim($in['q'] ?? '');
    $cara   = ($in['cara'] ?? 'awalan') === 'mengandung' ? 'mengandung' : 'awalan';

    if ($q !== '') {
        // 'awalan'     -> LIKE 'abc%'  : bisa memakai index
        // 'mengandung' -> LIKE '%abc%' : TIDAK bisa memakai index (selalu full scan)
        $where[]  = (ctype_digit($q) ? 'nim' : 'nama') . ' LIKE ?';
        $params[] = ($cara === 'mengandung' ? '%' : '') . $q . '%';
    }
    if (in_array($in['prodi'] ?? '', PRODI, true)) {
        $where[]  = 'prodi = ?';
        $params[] = $in['prodi'];
    }
    if (ctype_digit((string) ($in['angkatan'] ?? ''))) {
        $where[]  = 'angkatan = ?';
        $params[] = (int) $in['angkatan'];
    }
    if (in_array($in['status'] ?? '', STATUS, true)) {
        $where[]  = 'status = ?';
        $params[] = $in['status'];
    }

    $orders = ['baru' => 'id DESC', 'nama' => 'nama ASC', 'ipk' => 'ipk DESC'];
    $sort   = array_key_exists($in['sort'] ?? '', $orders) ? $in['sort'] : 'baru';

    return [
        'where'  => $where ? 'WHERE ' . implode(' AND ', $where) : '',
        'params' => $params,
        'order'  => $orders[$sort],
        'sort'   => $sort,
        'cara'   => $cara,
        'q'      => $q,
    ];
}
