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
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#5b21b6">
  <title><?= e($title ?? 'Data Mahasiswa') ?> · SIAKAD Mahasiswa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      /* Palet: putih bersih + ungu elegan, aksen amber lembut untuk "tanpa index" */
      --ink: #1e1b2e; --muted: #6b6880; --line: rgba(91, 33, 182, .10);
      --purple-900: #2e1065; --purple-800: #4c1d95; --purple-700: #5b21b6; --purple-600: #6d28d9; --purple-500: #7c3aed;
      --purple-100: #ede9fe; --purple-50: #f5f3ff;
      --on: #6d28d9; --on-soft: rgba(109, 40, 217, .10);
      --off: #d97706; --off-ink: #b45309; --off-soft: rgba(217, 119, 6, .10);
      --glass: rgba(255, 255, 255, .72);
      --glass-border: rgba(255, 255, 255, .9);
      --shadow: 0 1px 2px rgba(46, 16, 101, .04), 0 10px 30px rgba(46, 16, 101, .07);
      --radius: 18px;
      --bs-body-font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      --bs-body-color: var(--ink);
      --bs-body-bg: #ffffff;
      --bs-secondary-color: var(--muted);
      --bs-border-color: var(--line);
      --bs-link-color-rgb: 109, 40, 217;
    }
    html, body { min-height: 100%; }
    body { color: var(--ink); background: #ffffff; position: relative; }
    /* rona ungu sangat tipis agar efek kaca terasa, latar tetap putih bersih */
    body::before {
      content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
      background: radial-gradient(700px 420px at 100% 30%, rgba(124, 58, 237, .06), transparent 70%),
                  radial-gradient(600px 400px at 0% 90%, rgba(124, 58, 237, .05), transparent 70%);
    }

    /* ===== banner / header ungu ===== */
    .hero {
      position: relative; overflow: hidden; color: #fff; padding: 14px 0; margin-bottom: 24px;
      background: linear-gradient(120deg, var(--purple-900) 0%, var(--purple-700) 45%, var(--purple-500) 100%);
    }
    .hero::before, .hero::after { content: ""; position: absolute; border-radius: 50%; pointer-events: none; }
    .hero::before { width: 420px; height: 420px; right: -120px; top: -220px; background: radial-gradient(circle, rgba(255,255,255,.18), transparent 70%); }
    .hero::after  { width: 300px; height: 300px; left: 18%; bottom: -200px; background: radial-gradient(circle, rgba(196,181,253,.25), transparent 70%); }
    .topbar {
      position: relative; z-index: 2; padding: 10px 14px; border-radius: var(--radius);
      background: rgba(255, 255, 255, .10); border: 1px solid rgba(255, 255, 255, .18);
      backdrop-filter: blur(14px) saturate(140%); -webkit-backdrop-filter: blur(14px) saturate(140%);
      box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 10px 30px rgba(20, 6, 60, .18);
    }
    .brand { font-weight: 800; letter-spacing: -.02em; text-decoration: none; color: #fff; display: flex; align-items: center; gap: 10px; }
    .brand:hover { color: #fff; }
    .brand-logo { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; font-size: 1.1rem;
                  background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.3); }
    .brand small { display: block; font-weight: 500; font-size: .72rem; color: rgba(255,255,255,.7); letter-spacing: 0; }
    .navlink { color: rgba(255,255,255,.75); text-decoration: none; padding: 8px 14px; border-radius: 12px; font-weight: 600; font-size: .9rem; transition: .2s; white-space: nowrap; }
    .navlink:hover { color: #fff; background: rgba(255,255,255,.1); }
    .navlink.active { color: var(--purple-700); background: #fff; box-shadow: 0 4px 14px rgba(20, 6, 60, .2); }
    .navscroll { display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none; }
    .navscroll::-webkit-scrollbar { display: none; }

    /* ===== kartu kaca ===== */
    .glass {
      position: relative; overflow: hidden;
      background: var(--glass);
      border: 1px solid var(--glass-border);
      outline: 1px solid var(--line); outline-offset: -1px;
      border-radius: var(--radius);
      backdrop-filter: blur(16px) saturate(160%); -webkit-backdrop-filter: blur(16px) saturate(160%);
      box-shadow: var(--shadow);
    }
    .glass > * { position: relative; }
    .card { --bs-card-bg: transparent; --bs-card-border-color: transparent; }
    main { position: relative; z-index: 3; }

    /* ===== tombol ===== */
    .btn-grad, .btn-warm { border: 0; color: #fff; font-weight: 700; border-radius: 12px; transition: .2s; }
    .btn-grad { background: linear-gradient(135deg, var(--purple-600), var(--purple-500)); box-shadow: 0 6px 18px rgba(109, 40, 217, .25); }
    .btn-warm { background: linear-gradient(135deg, #e08a1e, var(--off)); box-shadow: 0 6px 18px rgba(217, 119, 6, .22); }
    .btn-grad:hover, .btn-warm:hover { color: #fff; transform: translateY(-1px); filter: brightness(1.06); }
    .btn-grad:disabled { opacity: .65; transform: none; }
    .btn-glass { background: #fff; border: 1px solid var(--line); color: var(--ink); border-radius: 12px; font-weight: 600; }
    .btn-glass:hover, .btn-glass.active { background: var(--purple-50); color: var(--purple-700); border-color: rgba(109, 40, 217, .25); }

    /* ===== toggle mode index ===== */
    .mode-pill { border-radius: 999px; padding: 7px 14px; font-weight: 700; font-size: .8rem; border: 1px solid; display: inline-flex; align-items: center; gap: 8px; }
    .mode-pill .dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .mode-on  { color: #fff; border-color: rgba(255,255,255,.4); background: rgba(255,255,255,.14); }
    .mode-on .dot { background: #86efac; box-shadow: 0 0 10px #86efac; }
    .mode-off { color: #fff; border-color: rgba(253, 186, 116, .7); background: rgba(217, 119, 6, .35); animation: pulse 1.8s infinite; }
    .mode-off .dot { background: #fdba74; box-shadow: 0 0 10px #fdba74; }
    @keyframes pulse { 50% { box-shadow: 0 0 0 6px rgba(253, 186, 116, .18); } }

    /* ===== form & tabel ===== */
    .form-control, .form-select { background-color: #fff; border: 1px solid rgba(30, 27, 46, .12); color: var(--ink); border-radius: 12px; padding: .6rem .85rem; }
    .form-control:focus, .form-select:focus { border-color: var(--purple-500); box-shadow: 0 0 0 .2rem rgba(124, 58, 237, .14); }
    .form-control::placeholder { color: #a5a2b8; }
    .form-label { color: var(--muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }

    .table { --bs-table-bg: transparent; --bs-table-color: var(--ink); --bs-table-hover-bg: var(--purple-50); --bs-table-hover-color: var(--ink); margin: 0; }
    .table > thead th { color: var(--muted); font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 700; border-bottom-color: var(--line); background: rgba(245, 243, 255, .7); padding: .75rem; }
    .table td, .table th { white-space: nowrap; vertical-align: middle; border-color: rgba(30, 27, 46, .06); }
    .table td { padding: .6rem .75rem; }
    code, .mono { font-family: 'JetBrains Mono', monospace; color: var(--purple-600); font-size: .85em; }
    pre.sql { font-family: 'JetBrains Mono', monospace; font-size: .78rem; color: #3b3553; background: #faf9ff; border: 1px solid var(--line); border-radius: 12px; padding: .7rem; white-space: pre-wrap; margin: 0; }

    /* ===== badge status ===== */
    .chip { padding: 3px 10px; border-radius: 999px; font-size: .72rem; font-weight: 700; border: 1px solid; display: inline-block; }
    .chip-Aktif     { color: #047857; border-color: rgba(4,120,87,.2);   background: rgba(16,185,129,.08); }
    .chip-Cuti      { color: var(--off-ink); border-color: rgba(217,119,6,.25); background: var(--off-soft); }
    .chip-Lulus     { color: var(--purple-600); border-color: rgba(109,40,217,.2); background: var(--on-soft); }
    .chip-Non-Aktif { color: #6b7280; border-color: rgba(107,114,128,.25); background: rgba(107,114,128,.08); }
    .chip-ON  { color: var(--on); border-color: rgba(109,40,217,.2); background: var(--on-soft); }
    .chip-OFF { color: var(--off-ink); border-color: rgba(217,119,6,.25); background: var(--off-soft); }

    /* ===== kartu statistik ===== */
    .stat-card { padding: 18px; height: 100%; }
    .stat-label { color: var(--muted); font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
    .stat-value { font-size: 1.7rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.2; margin-top: 4px; color: var(--ink); }
    .grad-text { color: var(--on) !important; }
    .warm-text { color: var(--off-ink) !important; }
    .text-white { color: var(--ink) !important; }
    .page-title { font-weight: 800; letter-spacing: -.03em; margin: 0; color: var(--ink); }
    .page-head { color: #fff; }
    .bar { height: 8px; border-radius: 99px; background: rgba(30, 27, 46, .06); overflow: hidden; }
    .bar > span { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--purple-600), var(--purple-500)); transition: width .6s ease; }
    .bar.warm > span { background: linear-gradient(90deg, #f0a43a, var(--off)); }

    .pagination { --bs-pagination-bg: #fff; --bs-pagination-border-color: var(--line); --bs-pagination-color: var(--ink);
                  --bs-pagination-active-bg: var(--purple-600); --bs-pagination-active-border-color: var(--purple-600); --bs-pagination-hover-bg: var(--purple-50);
                  --bs-pagination-hover-color: var(--purple-700); --bs-pagination-focus-box-shadow: 0 0 0 .2rem rgba(124,58,237,.15); }
    .alert { border-radius: 14px; }
    .row-slow td { background: rgba(217, 119, 6, .05) !important; }
    .footer-stats { color: var(--muted); font-size: .8rem; }
    .link-info { color: var(--purple-600) !important; text-decoration: none; font-weight: 600; }
    @media (min-width: 992px) { .w-lg-auto { width: auto !important; } }
  </style>
</head>
<body>
<div class="hero">
  <div class="container">
    <header class="topbar d-flex flex-wrap align-items-center gap-2 justify-content-between">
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
  </div>
</div>
<div class="container">
<main class="pb-4">
<?php if ($flashMsg = flash()): ?>
  <div class="alert alert-<?= e($flashMsg['type']) ?> alert-dismissible fade show shadow-sm border-0">
    <?= e($flashMsg['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
