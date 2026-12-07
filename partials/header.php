<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$menu = [
    'index.php'     => ['Data', '▦'],
    'statistik.php' => ['Statistik', '◔'],
    'indexing.php'  => ['Uji Indexing', '⚡'],
    'monitor.php'   => ['Monitor Log', '◉'],
];
?>
<!doctype html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Data Mahasiswa') ?> · SIAKAD Mahasiswa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --bg-1: #0b1026; --bg-2: #1a1145; --bg-3: #062a3a;
      --glass: rgba(255, 255, 255, .07);
      --glass-strong: rgba(255, 255, 255, .12);
      --glass-border: rgba(255, 255, 255, .16);
      --text: #eef1ff; --muted: #a9b1d6;
      --grad: linear-gradient(135deg, #7c5cff 0%, #3ec7ff 50%, #2af5c3 100%);
      --grad-warm: linear-gradient(135deg, #ff6a88 0%, #ff9a5a 100%);
      --radius: 18px;
      --bs-body-font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      --bs-body-color: var(--text);
      --bs-secondary-color: var(--muted);
      --bs-border-color: var(--glass-border);
    }
    html, body { min-height: 100%; }
    body {
      color: var(--text);
      background: radial-gradient(1200px 700px at 10% -10%, #3a1d8f 0%, transparent 60%),
                  radial-gradient(900px 600px at 110% 10%, #0e6e8c 0%, transparent 55%),
                  radial-gradient(800px 700px at 50% 120%, #5a1a73 0%, transparent 60%),
                  linear-gradient(160deg, var(--bg-1), var(--bg-2) 50%, var(--bg-3));
      background-attachment: fixed;
    }
    /* gumpalan cahaya bergerak di latar */
    body::before, body::after {
      content: ""; position: fixed; z-index: -1; border-radius: 50%; filter: blur(80px); opacity: .45;
      animation: float 18s ease-in-out infinite alternate;
    }
    body::before { width: 420px; height: 420px; background: #7c5cff; top: 10%; left: -120px; }
    body::after  { width: 380px; height: 380px; background: #22d3ee; bottom: -80px; right: -100px; animation-delay: -9s; }
    @keyframes float { to { transform: translate(120px, -60px) scale(1.15); } }

    /* ===== kaca (glass) ===== */
    .glass {
      position: relative; overflow: hidden;
      background: linear-gradient(145deg, rgba(255,255,255,.11), rgba(255,255,255,.03));
      border: 1px solid var(--glass-border);
      border-radius: var(--radius);
      backdrop-filter: blur(18px) saturate(140%);
      -webkit-backdrop-filter: blur(18px) saturate(140%);
      box-shadow: 0 10px 40px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.18);
    }
    /* kilau mengkilat di bagian atas kartu */
    .glass::before {
      content: ""; position: absolute; inset: 0 0 auto 0; height: 55%; pointer-events: none;
      background: linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,0));
      border-radius: var(--radius) var(--radius) 0 0;
    }
    .glass > * { position: relative; }
    .card { --bs-card-bg: transparent; --bs-card-border-color: transparent; }

    /* ===== navbar ===== */
    .topbar { margin: 14px auto 22px; padding: 10px 14px; }
    .brand { font-weight: 800; letter-spacing: -.02em; text-decoration: none; color: var(--text); display: flex; align-items: center; gap: 10px; }
    .brand-logo { width: 38px; height: 38px; border-radius: 12px; background: var(--grad); display: grid; place-items: center;
                  box-shadow: 0 6px 20px rgba(62,199,255,.45), inset 0 1px 0 rgba(255,255,255,.5); font-size: 1.1rem; }
    .brand small { display: block; font-weight: 500; font-size: .72rem; color: var(--muted); letter-spacing: 0; }
    .navlink { color: var(--muted); text-decoration: none; padding: 8px 14px; border-radius: 12px; font-weight: 600; font-size: .92rem; transition: .2s; white-space: nowrap; }
    .navlink:hover { color: var(--text); background: var(--glass); }
    .navlink.active { color: #fff; background: var(--glass-strong); box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 0 0 1px var(--glass-border); }
    .navscroll { display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none; }
    .navscroll::-webkit-scrollbar { display: none; }

    /* ===== tombol gradient mengkilat ===== */
    .btn-grad, .btn-warm {
      position: relative; overflow: hidden; border: 0; color: #fff; font-weight: 700; border-radius: 12px;
      background: var(--grad); background-size: 200% 200%; transition: .3s;
      box-shadow: 0 8px 24px rgba(62,199,255,.35), inset 0 1px 0 rgba(255,255,255,.45);
    }
    .btn-warm { background: var(--grad-warm); box-shadow: 0 8px 24px rgba(255,106,136,.35), inset 0 1px 0 rgba(255,255,255,.45); }
    .btn-grad::after, .btn-warm::after {
      content: ""; position: absolute; top: 0; left: -75%; width: 50%; height: 100%;
      background: linear-gradient(120deg, transparent, rgba(255,255,255,.55), transparent); transform: skewX(-20deg);
    }
    .btn-grad:hover::after, .btn-warm:hover::after { left: 130%; transition: left .7s; }
    .btn-grad:hover, .btn-warm:hover { color: #fff; transform: translateY(-1px); filter: brightness(1.08); }
    .btn-glass { background: var(--glass); border: 1px solid var(--glass-border); color: var(--text); border-radius: 12px; font-weight: 600; backdrop-filter: blur(8px); }
    .btn-glass:hover { background: var(--glass-strong); color: #fff; border-color: rgba(255,255,255,.3); }

    /* ===== toggle mode index ===== */
    .mode-pill { border-radius: 999px; padding: 7px 14px; font-weight: 700; font-size: .8rem; border: 1px solid; display: inline-flex; align-items: center; gap: 8px; background: transparent; }
    .mode-pill .dot { width: 9px; height: 9px; border-radius: 50%; box-shadow: 0 0 12px currentColor; background: currentColor; }
    .mode-on  { color: #2af5c3; border-color: rgba(42,245,195,.45); background: rgba(42,245,195,.08); }
    .mode-off { color: #ff8a8a; border-color: rgba(255,138,138,.5); background: rgba(255,90,90,.1); animation: pulse 1.6s infinite; }
    @keyframes pulse { 50% { box-shadow: 0 0 0 6px rgba(255,90,90,.12); } }

    /* ===== form & tabel ===== */
    .form-control, .form-select {
      background-color: rgba(255,255,255,.06); border: 1px solid var(--glass-border); color: var(--text); border-radius: 12px; padding: .6rem .85rem;
    }
    .form-control:focus, .form-select:focus { background-color: rgba(255,255,255,.1); border-color: #3ec7ff; box-shadow: 0 0 0 .2rem rgba(62,199,255,.2); color: #fff; }
    .form-control::placeholder { color: rgba(169,177,214,.7); }
    .form-select option { background: #1a1145; }
    .form-label { color: var(--muted); font-size: .82rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }

    .table { --bs-table-bg: transparent; --bs-table-color: var(--text); --bs-table-hover-bg: rgba(255,255,255,.06); --bs-table-hover-color: #fff; margin: 0; }
    .table > thead th { color: var(--muted); font-size: .74rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 700; border-bottom-color: var(--glass-border); background: rgba(255,255,255,.04); padding: .8rem .75rem; }
    .table td, .table th { white-space: nowrap; vertical-align: middle; border-color: rgba(255,255,255,.07); }
    .table td { padding: .65rem .75rem; }
    code, .mono { font-family: 'JetBrains Mono', monospace; color: #8fd8ff; font-size: .85em; }
    pre.sql { font-family: 'JetBrains Mono', monospace; font-size: .78rem; color: #c9d4ff; background: rgba(0,0,0,.28); border: 1px solid rgba(255,255,255,.08); border-radius: 12px; padding: .7rem; white-space: pre-wrap; margin: 0; }

    /* ===== badge status ===== */
    .chip { padding: 4px 10px; border-radius: 999px; font-size: .74rem; font-weight: 700; border: 1px solid; }
    .chip-Aktif     { color: #2af5c3; border-color: rgba(42,245,195,.4);  background: rgba(42,245,195,.1); }
    .chip-Cuti      { color: #ffd166; border-color: rgba(255,209,102,.4); background: rgba(255,209,102,.1); }
    .chip-Lulus     { color: #8fb8ff; border-color: rgba(143,184,255,.4); background: rgba(143,184,255,.1); }
    .chip-Non-Aktif { color: #c0c4d6; border-color: rgba(192,196,214,.35); background: rgba(192,196,214,.08); }

    /* ===== kartu statistik ===== */
    .stat-card { padding: 18px; height: 100%; }
    .stat-label { color: var(--muted); font-size: .76rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
    .stat-value { font-size: 1.75rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.2; margin-top: 4px; }
    .grad-text { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .warm-text { background: var(--grad-warm); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .page-title { font-weight: 800; letter-spacing: -.03em; margin: 0; }
    .bar { height: 8px; border-radius: 99px; background: rgba(255,255,255,.08); overflow: hidden; }
    .bar > span { display: block; height: 100%; border-radius: 99px; background: var(--grad); box-shadow: 0 0 12px rgba(62,199,255,.5); }
    .bar.warm > span { background: var(--grad-warm); box-shadow: 0 0 12px rgba(255,106,136,.5); }

    .pagination { --bs-pagination-bg: var(--glass); --bs-pagination-border-color: var(--glass-border); --bs-pagination-color: var(--text);
                  --bs-pagination-active-bg: #3ec7ff; --bs-pagination-active-border-color: #3ec7ff; --bs-pagination-hover-bg: var(--glass-strong);
                  --bs-pagination-disabled-bg: transparent; --bs-pagination-hover-color: #fff; }
    .alert { border-radius: 14px; backdrop-filter: blur(12px); }
    .row-slow td { background: rgba(255,90,90,.08) !important; }
    .footer-stats { color: var(--muted); font-size: .8rem; }
    @media (min-width: 992px) { .w-lg-auto { width: auto !important; } }
  </style>
</head>
<body>
<div class="container">
  <header class="glass topbar d-flex flex-wrap align-items-center gap-2 justify-content-between">
    <a class="brand" href="index.php">
      <span class="brand-logo">🎓</span>
      <span>SIAKAD Mahasiswa<small>100K data · MySQL · Indexing</small></span>
    </a>
    <nav class="navscroll order-3 order-lg-2 w-100 w-lg-auto" style="max-width:100%">
      <?php foreach ($menu as $file => [$label, $icon]): ?>
        <a class="navlink <?= $currentPage === $file ? 'active' : '' ?>" href="<?= $file ?>"><span class="opacity-75"><?= $icon ?></span> <?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <form action="mode.php" method="post" class="order-2 order-lg-3 m-0">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <button class="mode-pill <?= index_on() ? 'mode-on' : 'mode-off' ?>" title="Klik untuk mengubah mode index">
        <span class="dot"></span> INDEX <?= index_on() ? 'ON' : 'OFF' ?>
      </button>
    </form>
  </header>
<main class="pb-4">
<?php if ($flashMsg = flash()): ?>
  <div class="alert alert-<?= e($flashMsg['type']) ?> alert-dismissible fade show glass border-0">
    <?= e($flashMsg['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
